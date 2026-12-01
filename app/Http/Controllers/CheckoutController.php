<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGroup;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\DokuService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService
    ) {}

    /**
     * Halaman checkout belanja.
     */
    public function index(): View|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $cart = $this->cartService->getOrCreateCart($user);

        // Ambil hanya item yang dipilih
        $selectedItems = $cart->items()
            ->where('is_selected', true)
            ->with(['product.store', 'product.primaryImage', 'variant'])
            ->get();

        if ($selectedItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Silakan pilih minimal satu produk untuk melanjutkan checkout.');
        }

        // Kelompokkan per toko & jenis penawaran (fisik vs jasa diproses sebagai grup order independen)
        $itemsByStore = $selectedItems->groupBy(fn ($item) => $item->product->store->id);
        $checkoutGroups = $selectedItems->groupBy(function ($item) {
            $type = $item->product->isService() ? Product::LISTING_SERVICE : Product::LISTING_PHYSICAL;
            return $item->product->store->id . ':' . $type;
        });

        $hasPhysicalItems = $selectedItems->contains(fn ($item) => ! $item->product->isService());
        $hasServiceItems = $selectedItems->contains(fn ($item) => $item->product->isService());
        $hasOnsiteCustomerService = $selectedItems->contains(
            fn ($item) => $item->product->isService() && $item->product->service_mode === 'onsite_customer'
        );

        // Alamat pembeli
        $addresses = $user->addresses()->orderByDesc('is_primary')->latest()->get();
        $selectedAddress = $addresses->firstWhere('is_primary', true) ?: $addresses->first();

        // Daftar ekspedisi pengiriman dari konfigurasi
        $couriers = config('shipping.couriers', []);
        $defaultCourierKey = config('shipping.default_courier', 'jnt');
        $selectedCourier = $couriers[$defaultCourierKey] ?? reset($couriers);

        // Hitung Subtotal barang & jasa
        $subtotal = $selectedItems->sum(fn ($item) => CartService::getItemUnitPrice($item) * $item->quantity);

        // Hitung Ongkir Total (HANYA untuk grup produk fisik, jasa Rp0)
        $shippingCostPerStore = $selectedCourier['cost'] ?? 14000;
        $physicalGroupCount = $checkoutGroups->filter(
            fn ($groupItems, $key) => Str::endsWith((string) $key, ':' . Product::LISTING_PHYSICAL)
        )->count();
        $totalShippingCost = $shippingCostPerStore * $physicalGroupCount;

        // Validasi Voucher dari Session
        $voucherCode = session('checkout_voucher');
        $voucher = null;
        $discountAmount = 0;

        if ($voucherCode) {
            $voucher = Voucher::where('code', $voucherCode)->first();
            if ($voucher && $voucher->isValidFor($subtotal)) {
                $discountAmount = $voucher->calculateDiscount($subtotal);
            } else {
                session()->forget('checkout_voucher');
                $voucher = null;
            }
        }

        $finalAmount = max(0, $subtotal + $totalShippingCost - $discountAmount);

        return view('checkout.index', compact(
            'selectedItems',
            'itemsByStore',
            'checkoutGroups',
            'hasPhysicalItems',
            'hasServiceItems',
            'hasOnsiteCustomerService',
            'addresses',
            'selectedAddress',
            'couriers',
            'selectedCourier',
            'subtotal',
            'totalShippingCost',
            'shippingCostPerStore',
            'voucher',
            'discountAmount',
            'finalAmount'
        ));
    }

    /**
     * Terapkan kode voucher diskon di sesi checkout.
     */
    public function applyVoucher(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $code = strtoupper(trim($request->input('code')));
        $voucher = Voucher::where('code', $code)->first();

        if (! $voucher) {
            return redirect()->back()->with('error', "Kode voucher '{$code}' tidak ditemukan.");
        }

        if (! $voucher->is_active) {
            return redirect()->back()->with('error', "Voucher '{$code}' sedang tidak aktif.");
        }

        if (now()->lt($voucher->start_date) || now()->gt($voucher->end_date)) {
            return redirect()->back()->with('error', "Voucher '{$code}' telah kedaluwarsa.");
        }

        if ($voucher->quota > 0 && $voucher->used_count >= $voucher->quota) {
            return redirect()->back()->with('error', "Kuota penggunaan voucher '{$code}' sudah habis.");
        }

        // Cek subtotal saat ini
        $user = auth()->user();
        $cart = $this->cartService->getOrCreateCart($user);
        $subtotal = $this->cartService->getSelectedSubtotal($cart);

        if ($subtotal < (float) $voucher->min_spend) {
            $minFormatted = 'Rp ' . number_format($voucher->min_spend, 0, ',', '.');
            return redirect()->back()->with('error', "Minimal belanja untuk voucher ini adalah {$minFormatted}.");
        }

        session(['checkout_voucher' => $code]);

        return redirect()->back()->with('success', "Voucher '{$voucher->name}' berhasil diterapkan!");
    }

    /**
     * Hapus voucher dari sesi checkout.
     */
    public function removeVoucher(): RedirectResponse
    {
        session()->forget('checkout_voucher');
        return redirect()->back()->with('success', 'Voucher berhasil dibatalkan.');
    }

    /**
     * Proses pembuatan Order dalam Database Transaction.
     */
    public function process(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 1. Ambil Item Terpilih di Keranjang lebih dulu untuk menentukan kebutuhan alamat/lokasi
        $cart = $this->cartService->getOrCreateCart($user);
        $selectedItems = $cart->items()
            ->where('is_selected', true)
            ->with(['product.store.user', 'variant'])
            ->get();

        if ($selectedItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja kosong atau belum ada produk yang dipilih.');
        }

        $hasPhysicalItems = $selectedItems->contains(fn ($item) => ! $item->product->isService());
        $hasOnsiteCustomerService = $selectedItems->contains(
            fn ($item) => $item->product->isService() && $item->product->service_mode === 'onsite_customer'
        );

        // 2. Validasi Alamat (wajib hanya jika ada produk fisik atau jasa datang ke lokasi pelanggan)
        $address = null;
        $addressId = $request->input('address_id');
        if ($addressId) {
            $address = Address::where('user_id', $user->id)->findOrFail($addressId);
        } elseif ($hasPhysicalItems) {
            $validatedAddress = $request->validate([
                'recipient_name' => ['required', 'string', 'max:255'],
                'phone_number' => ['required', 'string', 'max:20'],
                'full_address' => ['required', 'string'],
                'province' => ['required', 'string'],
                'city' => ['required', 'string'],
                'postal_code' => ['required', 'string', 'max:10'],
            ]);

            $address = Address::create(array_merge($validatedAddress, [
                'user_id' => $user->id,
                'is_primary' => ! $user->addresses()->exists(),
            ]));
        }

        // Validasi lokasi pelayanan jika ada jasa onsite_customer
        $serviceLocationInput = trim((string) $request->input('service_location', ''));
        if ($hasOnsiteCustomerService && $serviceLocationInput === '' && ! $address) {
            $request->validate([
                'service_location' => ['required', 'string', 'max:500'],
            ], [
                'service_location.required' => 'Alamat lokasi pelayanan wajib diisi untuk jasa yang datang ke lokasi pelanggan.',
            ]);
        }

        $resolvedServiceLocation = $serviceLocationInput !== ''
            ? $serviceLocationInput
            : ($address ? "{$address->full_address}, {$address->city}, {$address->province}" : null);

        // 3. Konfigurasi Ekspedisi Kurir
        $defaultCourierKey = $request->input('courier', config('shipping.default_courier', 'jnt'));
        $shippingOptions = $request->input('shipping_options', []);
        $couriers = config('shipping.couriers', []);
        $defaultCourier = $couriers[$defaultCourierKey] ?? reset($couriers);

        // 4. Validasi Toko, Ketersediaan Jasa & Stok Terkini Tepat Sebelum Transaksi
        foreach ($selectedItems as $item) {
            $product = $item->product;
            $variant = $item->variant;

            if (
                ! $product->is_active
                || ! $product->store
                || ! $product->store->is_active
                || $product->store->verification_status !== 'approved'
                || ! $product->store->user
                || $product->store->user->trashed()
                || ! $product->store->user->is_active
            ) {
                return redirect()->route('cart.index')->with(
                    'error',
                    "Penawaran {$product->name} tidak dapat diproses karena toko belum diverifikasi atau sedang dinonaktifkan."
                );
            }

            if ($product->isService()) {
                if (($product->service_availability ?? 'available') !== 'available') {
                    return redirect()->route('cart.index')->with(
                        'error',
                        "Layanan {$product->name} saat ini sedang tidak tersedia."
                    );
                }

                if ($product->service_mode === 'onsite_customer' && $product->service_area && $resolvedServiceLocation) {
                    $areaTokens = array_filter(array_map('trim', explode(',', mb_strtolower($product->service_area))));
                    $targetLoc = mb_strtolower($resolvedServiceLocation . ' ' . ($address->city ?? ''));
                    $areaMatched = empty($areaTokens) || collect($areaTokens)->contains(fn ($area) => $area !== '' && str_contains($targetLoc, $area));
                    if (! $areaMatched) {
                        return redirect()->back()->withInput()->with(
                            'error',
                            "Lokasi pelayanan berada di luar wilayah layanan {$product->name} ({$product->service_area})."
                        );
                    }
                }
            } else {
                $availableStock = $variant ? $variant->stock : $product->stock;
                if ($item->quantity > $availableStock) {
                    return redirect()->route('cart.index')->with(
                        'error',
                        "Stok untuk {$product->name} tidak mencukupi (tersisa {$availableStock}). Silakan sesuaikan jumlah pembelian."
                    );
                }
            }
        }

        // 5. Kelompokkan per Toko & Jenis Penawaran (Fisik vs Jasa)
        $checkoutGroups = $selectedItems->groupBy(function ($item) {
            $type = $item->product->isService() ? Product::LISTING_SERVICE : Product::LISTING_PHYSICAL;
            return $item->product->store->id . ':' . $type;
        });
        $totalSubtotal = $selectedItems->sum(fn ($item) => CartService::getItemUnitPrice($item) * $item->quantity);

        // 6. Voucher
        $voucherCode = session('checkout_voucher');
        $voucher = null;
        $totalDiscount = 0;
        if ($voucherCode) {
            $v = Voucher::where('code', $voucherCode)->first();
            if ($v && $v->isValidFor($totalSubtotal)) {
                $voucher = $v;
                $totalDiscount = $voucher->calculateDiscount($totalSubtotal);
            }
        }

        // 7. Jalankan Pembuatan Order dalam DB Transaction
        $createdOrders = [];
        try {
            $paymentGroup = DB::transaction(function () use (
                $user,
                $checkoutGroups,
                $address,
                $resolvedServiceLocation,
                $couriers,
                $defaultCourier,
                $defaultCourierKey,
                $shippingOptions,
                $voucher,
                $totalSubtotal,
                $totalDiscount,
                $request,
                &$createdOrders
            ) {
                $groupCount = $checkoutGroups->count();
                $discountDistributed = 0;
                $currentIndex = 0;

                foreach ($checkoutGroups as $groupKey => $storeItems) {
                    $currentIndex++;
                    [$storeIdStr, $groupType] = explode(':', (string) $groupKey);
                    $storeId = (int) $storeIdStr;
                    $isServiceOrder = ($groupType === Product::LISTING_SERVICE);

                    // Lock toko untuk mencegah race condition penghapusan/penonaktifan toko saat checkout
                    $storeModel = Store::whereKey($storeId)
                        ->whereNull('deleted_at')
                        ->where('is_active', true)
                        ->where('verification_status', 'approved')
                        ->lockForUpdate()
                        ->first();

                    if (! $storeModel) {
                        throw new \RuntimeException('Toko tidak tersedia, telah dihapus, atau sedang dinonaktifkan.');
                    }

                    $recipientAddressText = $address
                        ? "{$address->recipient_name} ({$address->phone_number})\n{$address->full_address}, {$address->city}, {$address->province} {$address->postal_code}"
                        : null;

                    $orderServiceMode = null;
                    $orderServiceLocation = null;

                    if ($isServiceOrder) {
                        $primaryService = $storeItems->first()->product;
                        $orderServiceMode = $primaryService->service_mode ?? 'online';
                        $orderServiceLocation = match ($orderServiceMode) {
                            'onsite_customer' => $resolvedServiceLocation,
                            'at_provider' => trim(($storeModel->address ? $storeModel->address . ', ' : '') . ($storeModel->city ?? '') . ($primaryService->service_area ? " ({$primaryService->service_area})" : '')),
                            default => 'Layanan Online / Digital',
                        };
                        $storeShippingCost = 0;
                        $shippingMethod = 'service';
                        $shippingEstimate = $primaryService->service_estimate_label ?? 'Sesuai kesepakatan';
                        $shippingSnapshot = [
                            'method' => 'service',
                            'service_mode' => $orderServiceMode,
                            'service_mode_label' => $primaryService->service_mode_label,
                            'service_location' => $orderServiceLocation,
                            'fee' => 0,
                            'estimate' => $shippingEstimate,
                        ];
                    } else {
                        // Tentukan metode pengiriman per toko (validasi penuh di server)
                        $chosenOption = is_array($shippingOptions) && array_key_exists($storeId, $shippingOptions)
                            ? (string) $shippingOptions[$storeId]
                            : (string) $defaultCourierKey;

                        if ($chosenOption === 'seller_delivery') {
                            if (! $address || ! $storeModel->supportsSellerDeliveryForCity($address->city)) {
                                throw new \RuntimeException("Pengantaran langsung tidak tersedia untuk alamat Anda pada toko {$storeModel->name}.");
                            }

                            $storeShippingCost = max(0, (float) $storeModel->seller_delivery_fee);
                            $shippingMethod = 'seller_delivery';
                            $shippingEstimate = $storeModel->seller_delivery_estimate_label ?? '1-3 jam';
                            $shippingSnapshot = [
                                'method' => 'seller_delivery',
                                'fee' => $storeShippingCost,
                                'estimate' => $shippingEstimate,
                                'areas' => $storeModel->seller_delivery_areas ?? [],
                                'note' => $storeModel->seller_delivery_note,
                            ];
                            $shipmentCourierName = 'Diantar Penjual';
                            $shipmentServiceType = 'SELLER_DELIVERY';
                        } else {
                            $selectedCourier = $couriers[$chosenOption] ?? $defaultCourier;
                            $storeShippingCost = (float) ($selectedCourier['cost'] ?? 14000);
                            $shippingMethod = 'courier';
                            $shippingEstimate = $selectedCourier['etd'] ?? '1-3 hari';
                            $shippingSnapshot = [
                                'method' => 'courier',
                                'code' => $selectedCourier['code'] ?? $chosenOption,
                                'name' => $selectedCourier['name'] ?? 'Kurir Reguler',
                                'service' => $selectedCourier['service'] ?? 'REG',
                                'fee' => $storeShippingCost,
                                'estimate' => $shippingEstimate,
                            ];
                            $shipmentCourierName = $selectedCourier['name'] ?? 'Kurir Reguler';
                            $shipmentServiceType = $selectedCourier['service'] ?? 'REG';
                        }
                    }

                    // Subtotal grup order ini
                    $storeSubtotal = $storeItems->sum(fn ($item) => CartService::getItemUnitPrice($item) * $item->quantity);

                    // Alokasikan diskon voucher secara proporsional ke tiap grup order
                    if ($voucher && $totalSubtotal > 0) {
                        if ($currentIndex === $groupCount) {
                            $storeDiscount = $totalDiscount - $discountDistributed;
                        } else {
                            $storeDiscount = round(($storeSubtotal / $totalSubtotal) * $totalDiscount, 2);
                            $discountDistributed += $storeDiscount;
                        }
                    } else {
                        $storeDiscount = 0;
                    }

                    $storeFinal = max(0, $storeSubtotal + $storeShippingCost - $storeDiscount);

                    // Hitung Snapshot Komisi Marketplace
                    $commissionPercent = $storeModel->effective_commission_percent;
                    $commissionAmount = round($storeSubtotal * ($commissionPercent / 100), 2);
                    $sellerNet = round($storeSubtotal - $commissionAmount, 2);

                    $invoiceNumber = 'INV/' . date('Ymd') . '/' . strtoupper(Str::random(6));
                    $groupNotes = $request->input("service_notes.{$groupKey}") ?? $request->input('notes');

                    // Buat Record Order dengan Snapshot Komisi, Pengiriman, & Layanan
                    $order = Order::create([
                        'invoice_number' => $invoiceNumber,
                        'order_type' => $isServiceOrder ? 'service' : 'physical',
                        'user_id' => $user->id,
                        'store_id' => $storeId,
                        'voucher_id' => $voucher?->id,
                        'total_amount' => $storeSubtotal,
                        'shipping_cost' => $storeShippingCost,
                        'shipping_method' => $shippingMethod,
                        'shipping_estimate' => $shippingEstimate,
                        'shipping_snapshot' => $shippingSnapshot,
                        'service_mode' => $orderServiceMode,
                        'service_location' => $orderServiceLocation,
                        'discount_amount' => $storeDiscount,
                        'final_amount' => $storeFinal,
                        'commission_percent' => $commissionPercent,
                        'commission_amount' => $commissionAmount,
                        'seller_net' => $sellerNet,
                        'status' => 'pending',
                        'shipping_address' => $isServiceOrder ? ($orderServiceLocation ?? 'Layanan Online') : $recipientAddressText,
                        'notes' => $groupNotes,
                    ]);

                    // Simpan Order Items dengan snapshot detail produk/jasa
                    foreach ($storeItems as $item) {
                        $unitPrice = CartService::getItemUnitPrice($item);
                        $variantName = $item->variant ? " ({$item->variant->name}: {$item->variant->value})" : '';
                        $p = $item->product;

                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $item->product_id,
                            'product_variant_id' => $item->product_variant_id,
                            'listing_type' => $p->listing_type ?: Product::LISTING_PHYSICAL,
                            'product_name' => $p->name . $variantName,
                            'product_price' => $unitPrice,
                            'quantity' => $item->quantity,
                            'subtotal' => $unitPrice * $item->quantity,
                            'item_snapshot' => $p->isService() ? [
                                'listing_type' => 'service',
                                'pricing_unit' => $p->pricing_unit,
                                'pricing_unit_label' => $p->pricing_unit_label,
                                'pricing_unit_short' => $p->pricing_unit_short_label,
                                'service_mode' => $p->service_mode,
                                'service_mode_label' => $p->service_mode_label,
                                'service_estimate' => $p->service_estimate_label,
                                'service_area' => $p->service_area,
                                'service_scope' => $p->service_scope,
                                'service_terms' => $p->service_terms,
                            ] : null,
                        ]);
                    }

                    // Buat Record Payment (status: pending, gateway: doku)
                    Payment::create([
                        'order_id' => $order->id,
                        'gateway' => 'doku',
                        'payment_method' => null,
                        'reference_number' => null,
                        'payment_url' => null,
                        'amount' => $storeFinal,
                        'status' => 'pending',
                        'paid_at' => null,
                        'expired_at' => now()->addDay(),
                        'gateway_response' => null,
                    ]);

                    // Buat Record Shipment hanya untuk pesanan produk fisik
                    if (! $isServiceOrder) {
                        Shipment::create([
                            'order_id' => $order->id,
                            'courier_name' => $shipmentCourierName,
                            'service_type' => $shipmentServiceType,
                            'tracking_number' => null,
                            'shipment_status' => 'pending',
                            'recipient_address' => $recipientAddressText,
                        ]);
                    }

                    $createdOrders[] = $order;
                }

                // Buat SATU payment_group untuk menaungi seluruh order checkout ini
                $grandTotal = array_sum(array_map(fn ($o) => (float) $o->final_amount, $createdOrders));
                $paymentGroup = PaymentGroup::create([
                    'user_id' => $user->id,
                    'invoice_number' => 'PAY/' . date('Ymd') . '/' . strtoupper(Str::random(6)),
                    'total_amount' => $grandTotal,
                    'status' => 'pending',
                    'expired_at' => now()->addMinutes(1440),
                ]);

                foreach ($createdOrders as $createdOrder) {
                    $createdOrder->update(['payment_group_id' => $paymentGroup->id]);
                }

                // Tambahkan penggunaan voucher jika voucher valid digunakan
                if ($voucher) {
                    $voucher->increment('used_count');
                }

                // Hapus item-item yang sudah dipesan dari keranjang
                $cart = $this->cartService->getOrCreateCart($user);
                $cart->items()->where('is_selected', true)->delete();

                // Bersihkan session voucher
                session()->forget('checkout_voucher');

                return $paymentGroup;
            });

            // Buat sesi pembayaran DOKU Checkout Hosted Page
            $dokuService = app(DokuService::class);
            $dokuResult = $dokuService->createCheckout($paymentGroup);

            return redirect()->route('payment-groups.show', $paymentGroup->id)
                ->with('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Gagal memproses pesanan: ' . $e->getMessage());
        }
    }
}
