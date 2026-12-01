<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderCompletedSellerNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Tampilkan riwayat pesanan pembeli dengan tab filter status.
     */
    public function index(Request $request): View
    {
        $status = $request->input('status', 'all');

        $query = Order::where('user_id', Auth::id())
            ->with([
                'store',
                'items.product.primaryImage',
                'payment',
                'shipment',
            ])
            ->latest();

        if ($status !== 'all' && in_array($status, ['pending', 'processing', 'shipped', 'completed', 'cancelled'])) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(8)->withQueryString();

        // Hitung badge kuantitas per status
        $counts = [
            'all' => Order::where('user_id', auth()->id())->count(),
            'pending' => Order::where('user_id', auth()->id())->where('status', 'pending')->count(),
            'processing' => Order::where('user_id', auth()->id())->where('status', 'processing')->count(),
            'shipped' => Order::where('user_id', auth()->id())->where('status', 'shipped')->count(),
            'completed' => Order::where('user_id', auth()->id())->where('status', 'completed')->count(),
            'cancelled' => Order::where('user_id', auth()->id())->where('status', 'cancelled')->count(),
        ];

        return view('orders.index', compact('orders', 'status', 'counts'));
    }

    /**
     * Tampilkan detail pesanan pembeli.
     */
    public function show(Order $order): View
    {
        // Otorisasi melalui Policy
        Gate::authorize('view', $order);

        $order->load([
            'store',
            'voucher',
            'items.product.primaryImage',
            'items.variant',
            'payment',
            'shipment',
            'user',
        ]);

        return view('orders.show', compact('order'));
    }

    /**
     * Batalkan pesanan (hanya jika berstatus pending).
     */
    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        if ($order->status !== 'pending') {
            return redirect()->back()->with('error', 'Pesanan ini tidak dapat dibatalkan karena sudah diproses atau selesai.');
        }

        // Kembalikan kuota voucher jika ada
        if ($order->voucher_id && $order->voucher) {
            $order->voucher->decrement('used_count');
        }

        $order->update(['status' => 'cancelled']);

        if ($order->payment) {
            $order->payment->update(['status' => 'failed']);
        }

        // Jika semua order dalam grup dibatalkan, tandai grup pembayaran sebagai failed
        if ($order->payment_group_id && $order->paymentGroup) {
            $hasActiveOrders = Order::where('payment_group_id', $order->payment_group_id)
                ->where('status', '!=', 'cancelled')
                ->exists();

            if (! $hasActiveOrders) {
                $order->paymentGroup->update(['status' => 'failed']);
            }
        }

        try {
            $order->user?->notify(new OrderCancelledNotification($order, 'Pesanan dibatalkan oleh pembeli.'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengirim notifikasi pembatalan order: ' . $e->getMessage());
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', 'Pesanan #' . $order->invoice_number . ' telah berhasil dibatalkan.');
    }

    /**
     * Pembeli menandai pesanan telah diterima (hanya jika berstatus shipped).
     */
    public function complete(Order $order): RedirectResponse
    {
        Gate::authorize('complete', $order);

        $completed = \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'shipped') {
                return null;
            }

            if ($locked->isServiceOrder() && $locked->service_completed_at === null) {
                return 'service_not_ready';
            }

            $now = now();
            $locked->update([
                'status' => 'completed',
                'completed_at' => $now,
            ]);

            if ($locked->shipment) {
                $locked->shipment->update([
                    'shipment_status' => 'delivered',
                    'delivered_at' => $locked->shipment->delivered_at ?? $now,
                ]);
            }

            return $locked;
        });

        if ($completed === 'service_not_ready') {
            return redirect()->back()->with('error', 'Penyedia jasa belum menandai pekerjaan selesai.');
        }

        if (! $completed) {
            return redirect()->back()->with('error', 'Pesanan hanya dapat diselesaikan jika barang telah berstatus dikirim.');
        }

        try {
            $sellerUser = $completed->store?->user;
            if ($sellerUser) {
                $sellerUser->notify(new OrderCompletedSellerNotification($completed));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengirim notifikasi pesanan selesai: ' . $e->getMessage());
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', 'Terima kasih! Pesanan telah selesai. Kamu sekarang dapat memberikan ulasan untuk produk ini.');
    }
}
