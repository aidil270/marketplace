<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Notifications\OrderShippedNotification;
use App\Notifications\SellerDeliveryArrivedNotification;
use App\Notifications\SellerDeliveryStartedNotification;
use App\Notifications\ServiceOrderStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    /**
     * Tampilkan daftar pesanan toko penjual dengan tab filter status.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        // Hitung total kuantitas per status untuk badge tab
        $counts = [
            'all' => $store->orders()->count(),
            'processing' => $store->orders()->where('status', 'processing')->count(),
            'shipped' => $store->orders()->where('status', 'shipped')->count(),
            'completed' => $store->orders()->where('status', 'completed')->count(),
            'cancelled' => $store->orders()->where('status', 'cancelled')->count(),
            'pending' => $store->orders()->where('status', 'pending')->count(),
        ];

        $query = $store->orders()
            ->with(['user', 'items.product.primaryImage', 'items.variant', 'payment', 'shipment']);

        // Filter status tab
        $activeStatus = $request->query('status', 'all');
        if (in_array($activeStatus, ['processing', 'shipped', 'completed', 'cancelled', 'pending'])) {
            $query->where('status', $activeStatus);
        }

        // Pencarian invoice atau nama pembeli
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', '%'.$search.'%');
                    });
            });
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('seller.orders.index', compact('orders', 'counts', 'activeStatus'));
    }

    /**
     * Tampilkan detail pesanan toko berdasarkan nomor invoice.
     */
    public function show(string $orderNumber): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $order = $store->orders()
            ->where('invoice_number', $orderNumber)
            ->with(['user', 'items.product.primaryImage', 'items.variant', 'payments', 'shipment', 'voucher'])
            ->firstOrFail();

        return view('seller.orders.show', compact('order'));
    }

    /**
     * Penjual memproses pesanan dan menginput nomor resi pengiriman kurir.
     */
    public function ship(Request $request, string $orderNumber): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $order = $store->orders()
            ->where('invoice_number', $orderNumber)
            ->firstOrFail();

        if ($order->isServiceOrder()) {
            return redirect()->back()
                ->with('error', 'Pesanan jasa tidak menggunakan pengiriman kurir atau nomor resi.');
        }

        if ($order->isSellerDelivery()) {
            return redirect()->back()
                ->with('error', 'Pesanan ini menggunakan pengantaran langsung oleh penjual dan tidak memerlukan nomor resi ekspedisi.');
        }

        // Hanya pesanan berstatus processing yang bisa dikirim
        if ($order->status !== 'processing') {
            return redirect()->back()
                ->with('error', 'Hanya pesanan dengan status "Perlu Diproses" yang dapat dikirim.');
        }

        $validated = $request->validate([
            'courier_name' => ['required', 'string', 'max:50'],
            'tracking_number' => ['required', 'string', 'max:100'],
        ], [
            'courier_name.required' => 'Nama kurir wajib dipilih atau diisi.',
            'tracking_number.required' => 'Nomor resi pengiriman wajib diisi.',
        ]);

        DB::transaction(function () use ($order, $validated) {
            // Update / create record pengiriman
            $order->shipment()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'courier_name' => $validated['courier_name'],
                    'tracking_number' => $validated['tracking_number'],
                    'shipment_status' => 'shipped',
                    'shipped_at' => now(),
                    'recipient_address' => $order->shipping_address ?? 'Alamat Pengiriman',
                ]
            );

            // Perbarui status pesanan menjadi shipped
            $order->update(['status' => 'shipped']);
        });

        try {
            $order->user?->notify(new OrderShippedNotification($order, $validated['courier_name'], $validated['tracking_number']));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi pesanan dikirim: ' . $e->getMessage());
        }

        return redirect()->route('seller.orders.show', $order->invoice_number)
            ->with('success', 'Pesanan berhasil dikirim! Nomor resi telah tersimpan.');
    }

    /**
     * Penjual memulai pengantaran langsung ke alamat pembeli.
     */
    public function startDelivery(string $orderNumber): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $result = DB::transaction(function () use ($store, $orderNumber) {
            $order = $store->orders()
                ->where('invoice_number', $orderNumber)
                ->with(['payment', 'user', 'store'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $order->isSellerDelivery()) {
                return ['ok' => false, 'message' => 'Pesanan ini menggunakan jasa ekspedisi reguler.'];
            }

            if ($order->status !== 'processing') {
                return ['ok' => false, 'message' => 'Hanya pesanan yang sudah dibayar dan berstatus "Sedang Diproses" yang dapat mulai diantar.'];
            }

            if ($order->payment && $order->payment->status !== 'paid') {
                return ['ok' => false, 'message' => 'Pembayaran pesanan belum lunas sehingga pengantaran belum dapat dimulai.'];
            }

            $alreadyStarted = $order->delivery_started_at !== null;
            $now = now();

            $order->update([
                'status' => 'shipped',
                'delivery_started_at' => $order->delivery_started_at ?? $now,
            ]);

            $order->shipment()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'courier_name' => 'Diantar Penjual',
                    'service_type' => 'SELLER_DELIVERY',
                    'tracking_number' => null,
                    'shipment_status' => 'shipped',
                    'shipped_at' => $order->shipment?->shipped_at ?? $now,
                    'recipient_address' => $order->shipping_address ?? 'Alamat Pengiriman',
                ]
            );

            return ['ok' => true, 'order' => $order, 'notify' => ! $alreadyStarted];
        });

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        if ($result['notify']) {
            try {
                $result['order']->user?->notify(new SellerDeliveryStartedNotification($result['order']));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim notifikasi mulai pengantaran penjual: ' . $e->getMessage());
            }
        }

        return redirect()->route('seller.orders.show', $orderNumber)
            ->with('success', 'Status pesanan diperbarui: Sedang Diantar oleh Penjual.');
    }

    /**
     * Penjual menandai pesanan telah diantar dan menunggu konfirmasi pembeli.
     */
    public function markDelivered(string $orderNumber): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $result = DB::transaction(function () use ($store, $orderNumber) {
            $order = $store->orders()
                ->where('invoice_number', $orderNumber)
                ->with(['user', 'store'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $order->isSellerDelivery()) {
                return ['ok' => false, 'message' => 'Pesanan ini menggunakan jasa ekspedisi reguler.'];
            }

            if ($order->status !== 'shipped' || $order->delivery_started_at === null) {
                return ['ok' => false, 'message' => 'Pesanan harus berstatus "Sedang Diantar" terlebih dahulu.'];
            }

            if ($order->seller_delivered_at !== null) {
                return ['ok' => false, 'message' => 'Pesanan sudah ditandai telah diantar dan sedang menunggu konfirmasi pembeli.'];
            }

            $now = now();
            $order->update([
                'seller_delivered_at' => $now,
            ]);

            if ($order->shipment) {
                $order->shipment->update([
                    'delivered_at' => $now,
                ]);
            }

            return ['ok' => true, 'order' => $order];
        });

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        try {
            $result['order']->user?->notify(new SellerDeliveryArrivedNotification($result['order']));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi pesanan sudah diantar: ' . $e->getMessage());
        }

        return redirect()->route('seller.orders.show', $orderNumber)
            ->with('success', 'Pesanan ditandai sudah diantar. Menunggu konfirmasi penerimaan dari pembeli.');
    }

    /**
     * Buka atau buat percakapan chat dengan pembeli terkait pesanan ini.
     */
    public function contactBuyer(string $orderNumber): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $order = $store->orders()
            ->where('invoice_number', $orderNumber)
            ->firstOrFail();

        $conversation = Conversation::firstOrCreate(
            ['buyer_id' => $order->user_id, 'store_id' => $store->id],
            ['last_message_at' => now()]
        );

        return redirect()->route('seller.chat.index', ['conversation_id' => $conversation->id]);
    }

    /**
     * Penyedia jasa memulai pengerjaan pesanan jasa (processing -> shipped / sedang dikerjakan).
     */
    public function startService(string $orderNumber): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $result = DB::transaction(function () use ($store, $orderNumber) {
            $order = $store->orders()
                ->where('invoice_number', $orderNumber)
                ->with(['payment', 'user', 'store'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $order->isServiceOrder()) {
                return ['ok' => false, 'message' => 'Pesanan ini bukan pesanan jasa.'];
            }

            if ($order->status !== 'processing') {
                return ['ok' => false, 'message' => 'Hanya pesanan jasa yang sudah dibayar dan berstatus "Jasa Sedang Diproses" yang dapat dimulai.'];
            }

            if ($order->payment && $order->payment->status !== 'paid') {
                return ['ok' => false, 'message' => 'Pembayaran pesanan jasa belum lunas.'];
            }

            $alreadyStarted = $order->service_started_at !== null;
            $now = now();

            $order->update([
                'status' => 'shipped',
                'service_started_at' => $order->service_started_at ?? $now,
            ]);

            return ['ok' => true, 'order' => $order, 'notify' => ! $alreadyStarted];
        });

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        if ($result['notify']) {
            try {
                $result['order']->user?->notify(new ServiceOrderStatusNotification($result['order'], 'started'));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim notifikasi mulai pengerjaan jasa: ' . $e->getMessage());
            }
        }

        return redirect()->route('seller.orders.show', $orderNumber)
            ->with('success', 'Status diperbarui: Jasa Sedang Dikerjakan.');
    }

    /**
     * Penyedia jasa menandai pekerjaan jasa selesai dan menunggu konfirmasi pelanggan.
     */
    public function completeService(string $orderNumber): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        $result = DB::transaction(function () use ($store, $orderNumber) {
            $order = $store->orders()
                ->where('invoice_number', $orderNumber)
                ->with(['user', 'store'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $order->isServiceOrder()) {
                return ['ok' => false, 'message' => 'Pesanan ini bukan pesanan jasa.'];
            }

            if ($order->status !== 'shipped' || $order->service_started_at === null) {
                return ['ok' => false, 'message' => 'Pekerjaan jasa harus berstatus "Jasa Sedang Dikerjakan" terlebih dahulu.'];
            }

            if ($order->service_completed_at !== null) {
                return ['ok' => false, 'message' => 'Pekerjaan sudah ditandai selesai dan menunggu konfirmasi pelanggan.'];
            }

            $order->update([
                'service_completed_at' => now(),
            ]);

            return ['ok' => true, 'order' => $order];
        });

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        try {
            $result['order']->user?->notify(new ServiceOrderStatusNotification($result['order'], 'completed'));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi pekerjaan jasa selesai: ' . $e->getMessage());
        }

        return redirect()->route('seller.orders.show', $orderNumber)
            ->with('success', 'Pekerjaan jasa ditandai selesai. Menunggu konfirmasi dari pelanggan.');
    }
}
