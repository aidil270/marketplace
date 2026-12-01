<x-app-layout>
    @php
        $defaultCourierCode = config('shipping.default_courier', 'jnt');
        $courierCosts = collect($couriers)->mapWithKeys(fn ($c, $k) => [$k => (float) ($c['cost'] ?? 0)])->all();
        $storeShippingConfig = $checkoutGroups
            ->filter(fn ($groupItems, $key) => \Illuminate\Support\Str::endsWith((string) $key, ':physical'))
            ->mapWithKeys(function ($storeItems, $groupKey) use ($defaultCourierCode) {
                $st = $storeItems->first()->product->store;
                $storeId = $st->id;
                return [
                    (string) $storeId => [
                        'defaultMethod' => $defaultCourierCode,
                        'sellerDeliveryEnabled' => $st ? $st->supportsSellerDelivery() : false,
                        'sellerDeliveryFee' => $st ? (float) ($st->seller_delivery_fee ?? 0) : 0,
                        'sellerDeliveryAreas' => $st ? array_map(fn ($a) => mb_strtolower(trim((string) $a)), $st->seller_delivery_areas ?? []) : [],
                    ],
                ];
            })->all();
    @endphp
    <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 sm:pb-6 space-y-6"
        x-data="checkoutPage({
            subtotal: {{ (float) $subtotal }},
            discount: {{ (float) $discountAmount }},
            selectedCity: {{ Js::from(mb_strtolower(trim((string) ($selectedAddress->city ?? '')))) }},
            courierCosts: {{ Js::from($courierCosts) }},
            defaultCourier: {{ Js::from($defaultCourierCode) }},
            stores: {{ Js::from($storeShippingConfig) }}
        })"
    >
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-slate-200 pb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-2.5 h-6 bg-primary rounded-full"></div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight font-heading">Checkout Pesanan</h1>
            </div>
            <a href="{{ route('cart.index') }}" class="text-xs font-semibold text-secondary hover:text-primary transition flex items-center gap-1">
                &larr; Kembali ke Keranjang
            </a>
        </div>

        <form action="{{ route('checkout.process') }}" method="POST" id="checkoutForm" @submit="submitting = true" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            @csrf

            <!-- Left 2 Cols: Alamat / Lokasi Pelayanan, Produk & Jasa per Toko -->
            <div class="lg:col-span-2 space-y-6">
                @if ($hasPhysicalItems)
                <!-- 1. Alamat Pengiriman (Hanya untuk Produk Fisik) -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2 font-heading">
                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                            Alamat Pengiriman
                        </h2>
                        @if ($addresses->isNotEmpty())
                            <button
                                type="button"
                                @click="addNewAddress = !addNewAddress"
                                class="text-xs font-semibold text-secondary hover:text-primary transition min-h-[38px] px-2 flex items-center"
                                x-text="addNewAddress ? 'Gunakan Alamat Tersimpan' : '+ Tambah Alamat Baru'"
                            ></button>
                        @endif
                    </div>

                    @if ($addresses->isNotEmpty())
                        <div x-show="!addNewAddress" x-transition class="space-y-3">
                            @foreach ($addresses as $addr)
                                <label class="block p-4 rounded-xl border cursor-pointer transition-all duration-150 {{ $selectedAddress && $selectedAddress->id === $addr->id ? 'border-primary bg-blue-50/40 ring-2 ring-primary/20 shadow-sm' : 'border-slate-200 hover:border-slate-300 bg-white' }}">
                                    <div class="flex items-start gap-3">
                                        <input
                                            type="radio"
                                            name="address_id"
                                            value="{{ $addr->id }}"
                                            @change="setCity({{ Js::from(mb_strtolower(trim((string) $addr->city))) }})"
                                            {{ $selectedAddress && $selectedAddress->id === $addr->id ? 'checked' : '' }}
                                            class="mt-1 text-primary focus:ring-secondary border-slate-300 h-4 w-4"
                                        >
                                        <div class="text-xs space-y-1">
                                            <div class="flex items-center gap-2 font-bold text-slate-900">
                                                <span>{{ $addr->recipient_name }}</span>
                                                <span class="text-slate-300">&bull;</span>
                                                <span class="text-slate-600 font-medium">{{ $addr->phone_number }}</span>
                                                @if ($addr->is_primary)
                                                    <span class="bg-primary text-white text-xs font-bold px-2 py-0.5 rounded shadow-xs">Utama</span>
                                                @endif
                                            </div>
                                            <p class="text-slate-700">{{ $addr->full_address }}</p>
                                            <p class="text-slate-400 text-xs">{{ $addr->district ? $addr->district . ', ' : '' }}{{ $addr->city }}, {{ $addr->province }} {{ $addr->postal_code }}</p>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <!-- Form Tambah Alamat Cepat jika belum ada atau tombol tambah ditekan -->
                    <div x-show="addNewAddress || {{ $addresses->isEmpty() ? 'true' : 'false' }}" x-transition class="space-y-3 pt-2">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Nama Penerima</label>
                                <input type="text" name="recipient_name" placeholder="Nama Lengkap" value="{{ old('recipient_name') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Nomor Telepon</label>
                                <input type="text" name="phone_number" placeholder="08xxxxxxxxxx" value="{{ old('phone_number') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="font-bold text-slate-700 block mb-1">Alamat Lengkap</label>
                                <textarea name="full_address" rows="2" placeholder="Nama jalan, gedung, nomor rumah, RT/RW" class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">{{ old('full_address') }}</textarea>
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Provinsi</label>
                                <input type="text" name="province" placeholder="Contoh: DKI Jakarta" value="{{ old('province') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Kota / Kabupaten</label>
                                <input type="text" name="city" placeholder="Contoh: Jakarta Selatan" value="{{ old('city') }}"
                                    @input="if (addNewAddress || {{ $addresses->isEmpty() ? 'true' : 'false' }}) setCity($event.target.value.toLowerCase().trim())"
                                    class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Kode Pos</label>
                                <input type="text" name="postal_code" placeholder="12345" value="{{ old('postal_code') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @if ($hasOnsiteCustomerService)
                <!-- Lokasi Pelayanan untuk Jasa Datang ke Lokasi Pelanggan -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-200 shadow-sm space-y-3">
                    <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2 font-heading">
                        <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                        Alamat Lokasi Pelayanan Jasa
                    </h2>
                    <p class="text-xs text-slate-500">Masukkan alamat lengkap tempat penyedia jasa akan datang melayani Anda (bukan alamat pengiriman paket).</p>
                    <textarea name="service_location" rows="2" required
                        placeholder="Contoh: Jl. Kemang Raya No. 12, Jakarta Selatan (patokan depan minimarket)"
                        class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2.5 px-3">{{ old('service_location', $selectedAddress ? "{$selectedAddress->full_address}, {$selectedAddress->city}, {$selectedAddress->province}" : '') }}</textarea>
                </div>
                @endif

                <!-- 2. Rincian Produk & Jasa Dipesan -->
                <div class="space-y-4">
                    @foreach ($checkoutGroups as $groupKey => $storeItems)
                        @php
                            $firstProduct = $storeItems->first()->product;
                            $store = $firstProduct->store;
                            $storeId = $store->id;
                            $isServiceGroup = \Illuminate\Support\Str::endsWith((string) $groupKey, ':service');
                            $storeSubtotal = $storeItems->sum(fn ($i) => \App\Services\CartService::getItemUnitPrice($i) * $i->quantity);
                        @endphp
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                            <!-- Store Header -->
                            <div class="bg-slate-50 px-5 py-3 border-b border-slate-200 flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    @if ($isServiceGroup)
                                        <span class="bg-sky-100 text-secondary text-xs font-bold px-2 py-0.5 rounded-md border border-sky-200">Jasa / Layanan</span>
                                    @else
                                        <span class="bg-primary/10 text-primary text-xs font-bold px-2 py-0.5 rounded-md border border-primary/20">Produk Fisik</span>
                                    @endif
                                    <span class="font-bold text-slate-900">{{ $store->name ?? 'Toko' }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-slate-500">{{ $store->city ?? 'Indonesia' }}</span>
                                </div>
                            </div>

                            <!-- Items in Store -->
                            <div class="divide-y divide-slate-100 p-4 space-y-3">
                                @foreach ($storeItems as $item)
                                    @php
                                        $unitPrice = \App\Services\CartService::getItemUnitPrice($item);
                                        $itemTotal = $unitPrice * $item->quantity;
                                    @endphp
                                    <div class="flex items-center justify-between gap-4 pt-3 first:pt-0">
                                        <div class="flex items-center gap-3">
                                            <div class="w-14 h-14 rounded-xl bg-slate-50 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                                @if ($item->product->primaryImage)
                                                    <img src="{{ $item->product->primaryImage->image_path }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <svg class="w-6 h-6 text-slate-300 stroke-current" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                                @endif
                                            </div>
                                            <div class="text-xs space-y-0.5">
                                                <h4 class="font-bold text-slate-900 line-clamp-1">{{ $item->product->name }}</h4>
                                                @if ($item->variant)
                                                    <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded font-medium inline-block">
                                                        {{ $item->variant->name }}: {{ $item->variant->value }}
                                                    </span>
                                                @endif
                                                <div class="text-xs text-slate-400 tabular-price">
                                                    {{ $item->quantity }} x Rp {{ number_format($unitPrice, 0, ',', '.') }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-xs font-black text-slate-900 tabular-price">
                                            Rp {{ number_format($itemTotal, 0, ',', '.') }}
                                        </div>
                                    </div>
                                @endforeach

                                @if ($isServiceGroup)
                                    <!-- Informasi Layanan Jasa (Tanpa Ongkos Kirim Barang) -->
                                    <div class="bg-sky-50/70 rounded-xl p-4 border border-sky-200 mt-3 space-y-3 text-xs">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <span class="font-bold text-slate-800">Metode Pelayanan: {{ $firstProduct->service_mode_label ?? 'Online / Digital' }}</span>
                                            <span class="text-xs font-extrabold text-emerald-700">Tanpa Ongkos Kirim (Rp0)</span>
                                        </div>
                                        @if ($firstProduct->service_estimate_label)
                                            <p class="text-slate-600">Estimasi pengerjaan: <strong class="text-slate-900">{{ $firstProduct->service_estimate_label }}</strong></p>
                                        @endif
                                        @if ($firstProduct->service_mode === 'at_provider')
                                            <p class="text-slate-600">
                                                Lokasi penyedia jasa: <strong class="text-slate-900">{{ $store->address ? $store->address . ', ' : '' }}{{ $store->city ?? 'Indonesia' }}</strong>
                                                @if ($firstProduct->service_area) ({{ $firstProduct->service_area }}) @endif
                                            </p>
                                        @elseif ($firstProduct->service_mode === 'onsite_customer' && $firstProduct->service_area)
                                            <p class="text-slate-600">Wilayah layanan: <strong class="text-slate-900">{{ $firstProduct->service_area }}</strong></p>
                                        @endif
                                        <div>
                                            <label class="font-bold text-slate-700 block mb-1">Catatan Kebutuhan Pelanggan (Opsional):</label>
                                            <textarea name="service_notes[{{ $groupKey }}]" rows="2"
                                                placeholder="Jelaskan kebutuhan, brief, atau jadwal yang diinginkan untuk penyedia jasa..."
                                                class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">{{ old("service_notes.{$groupKey}") }}</textarea>
                                        </div>
                                    </div>
                                @else
                                <!-- Pilihan Metode Pengiriman Toko Ini -->
                                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 mt-3 space-y-3 text-xs">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <span class="font-bold text-slate-800">Pilih Metode Pengiriman Toko Ini:</span>
                                        <span class="text-xs font-extrabold text-primary tabular-price">
                                            Ongkir: <span x-text="formatRupiah(getStoreShippingCost('{{ $storeId }}'))"></span>
                                        </span>
                                    </div>

                                    <!-- Kurir Ekspedisi Reguler -->
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        @foreach ($couriers as $key => $c)
                                            <label
                                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition bg-white"
                                                :class="selectedMethods['{{ $storeId }}'] === '{{ $key }}' ? 'border-primary ring-2 ring-primary/15 bg-blue-50/30' : 'border-slate-200 hover:border-slate-300'"
                                            >
                                                <input
                                                    type="radio"
                                                    name="shipping_options[{{ $storeId }}]"
                                                    value="{{ $key }}"
                                                    x-model="selectedMethods['{{ $storeId }}']"
                                                    class="mt-0.5 text-primary focus:ring-primary border-slate-300"
                                                >
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-bold text-slate-900">{{ $c['name'] }}</div>
                                                    <div class="text-[11px] text-slate-500">{{ $c['service'] }} &bull; {{ $c['etd'] }}</div>
                                                    <div class="font-extrabold text-primary mt-1 tabular-price">Rp {{ number_format($c['cost'], 0, ',', '.') }}</div>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>

                                    <!-- Diantar Langsung oleh Penjual (Hanya jika toko mengaktifkan dan aktif/terverifikasi) -->
                                    @if ($store && $store->supportsSellerDelivery())
                                        <div class="pt-1">
                                            <label
                                                class="block p-3.5 rounded-xl border transition"
                                                :class="isSellerDeliveryEligible('{{ $storeId }}')
                                                    ? (selectedMethods['{{ $storeId }}'] === 'seller_delivery' ? 'border-emerald-600 bg-emerald-50/40 ring-2 ring-emerald-500/20 cursor-pointer' : 'border-slate-200 bg-white hover:border-emerald-300 cursor-pointer')
                                                    : 'border-slate-200 bg-slate-100/80 opacity-75 cursor-not-allowed'"
                                            >
                                                <div class="flex items-start gap-3">
                                                    <input
                                                        type="radio"
                                                        name="shipping_options[{{ $storeId }}]"
                                                        value="seller_delivery"
                                                        x-model="selectedMethods['{{ $storeId }}']"
                                                        :disabled="!isSellerDeliveryEligible('{{ $storeId }}')"
                                                        class="mt-1 text-emerald-600 focus:ring-emerald-500 border-slate-300 disabled:opacity-50"
                                                    >
                                                    <div class="flex-1 min-w-0 space-y-1">
                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                            <div class="flex items-center gap-2">
                                                                <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0M3 13l2-5h8l2 5m-12 0h14m-2 0l2-3h3l1 3" />
                                                                    </svg>
                                                                </span>
                                                                <span class="font-extrabold text-slate-900">Diantar Langsung oleh Penjual</span>
                                                            </div>
                                                            <span class="font-extrabold text-emerald-700 tabular-price">
                                                                {{ (float) $store->seller_delivery_fee <= 0 ? 'Gratis (Rp 0)' : 'Rp ' . number_format((float) $store->seller_delivery_fee, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                        <p class="text-[11px] text-slate-600 leading-relaxed">
                                                            Pesanan Anda akan diantar langsung oleh penjual ke alamat pengiriman tanpa menggunakan jasa ekspedisi.
                                                        </p>
                                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                                            @if ($store->seller_delivery_estimate_label)
                                                                <span>Estimasi: <strong class="text-slate-700">{{ $store->seller_delivery_estimate_label }}</strong></span>
                                                            @endif
                                                            @if ($store->seller_delivery_note)
                                                                <span>Catatan penjual: <strong class="text-slate-700">{{ $store->seller_delivery_note }}</strong></span>
                                                            @endif
                                                        </div>
                                                        <p
                                                            x-show="!isSellerDeliveryEligible('{{ $storeId }}')"
                                                            x-cloak
                                                            class="text-[11px] font-bold text-rose-600 pt-0.5"
                                                        >
                                                            Alamat Anda berada di luar wilayah pengantaran langsung toko ini.
                                                        </p>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Catatan Pembeli -->
                <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                    <label class="text-xs font-bold text-slate-800 uppercase tracking-wide block mb-2">Catatan Pesanan (Opsional):</label>
                    <input type="text" name="notes" placeholder="Contoh: Titipkan di satpam, permintaan khusus, dll." class="w-full text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3">
                </div>
            </div>

            <!-- Right 1 Col: Voucher, Ringkasan Biaya, dan Tombol Bayar -->
            <div class="space-y-6">
                <!-- Voucher Box -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2 font-heading">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        Voucher TokoKu
                    </h3>

                    @if ($voucher)
                        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-bold text-amber-950 block">{{ $voucher->name }}</span>
                                <span class="text-xs text-amber-700 font-mono font-bold">{{ $voucher->code }} (-Rp {{ number_format($discountAmount, 0, ',', '.') }})</span>
                            </div>
                            <!-- Form Batal Voucher -->
                            <button
                                type="button"
                                onclick="document.getElementById('removeVoucherForm').submit()"
                                class="text-xs text-rose-600 font-bold hover:underline"
                            >
                                Hapus
                            </button>
                        </div>
                    @else
                        <!-- Form Apply Voucher -->
                        <div class="space-y-2">
                            <div class="flex gap-2">
                                <input
                                    type="text"
                                    id="voucherInput"
                                    placeholder="Masukkan kode voucher"
                                    class="w-full uppercase text-xs rounded-xl border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 py-2 px-3"
                                >
                                <button
                                    type="button"
                                    onclick="applyVoucherAction()"
                                    class="min-h-[44px] px-4 py-2 bg-secondary hover:bg-secondary-hover text-white font-bold text-xs rounded-xl shadow-sm hover:shadow transition"
                                >
                                    Pakai
                                </button>
                            </div>
                            <span class="text-xs text-slate-400 block">Contoh kode promo: DISKONHEMAT, GAJIANSERU, atau GRATISONGKIR</span>
                        </div>
                    @endif
                </div>

                <!-- Metode Pembayaran: DOKU Sandbox Info -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2 font-heading">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        Metode Pembayaran
                    </h3>

                    <div class="p-3.5 bg-sky-50 border border-sky-200 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-sky-950 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                                DOKU Payment Gateway
                            </span>
                            <span class="bg-secondary text-white text-xs font-bold px-1.5 py-0.5 rounded">SANDBOX</span>
                        </div>
                        <p class="text-xs text-sky-800 leading-relaxed">
                            Mendukung QRIS, Virtual Account (BCA, Mandiri, BRI, BNI), E-Wallet, dan Kartu Kredit/Debit.
                        </p>
                    </div>
                </div>

                <!-- Ringkasan Biaya & Tombol Submit -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wide font-heading">
                        Ringkasan Pembayaran
                    </h3>

                    <div class="space-y-2.5 text-xs text-slate-600 border-b border-slate-100 pb-4">
                        <div class="flex justify-between">
                            <span>Subtotal Produk ({{ $selectedItems->sum('quantity') }} item)</span>
                            <span class="font-semibold text-slate-900 tabular-price">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Ongkos Kirim ({{ $itemsByStore->count() }} toko)</span>
                            <span class="font-semibold text-slate-900 tabular-price" x-text="formatRupiah(totalShippingCost())">Rp {{ number_format($totalShippingCost, 0, ',', '.') }}</span>
                        </div>
                        @if ($discountAmount > 0)
                            <div class="flex justify-between text-secondary font-bold">
                                <span>Diskon Voucher</span>
                                <span class="tabular-price">-Rp {{ number_format($discountAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-baseline justify-between pt-1">
                        <span class="text-xs font-bold text-slate-800">Total Pembayaran:</span>
                        <span class="text-xl font-extrabold text-primary font-heading tabular-price" x-text="formatRupiah(grandTotal())">
                            Rp {{ number_format($finalAmount, 0, ',', '.') }}
                        </span>
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full min-h-[44px] py-3.5 bg-primary hover:bg-[#172554] text-white font-extrabold text-xs uppercase tracking-wider rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 transition flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <template x-if="submitting">
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                <span>Memproses Pesanan...</span>
                            </span>
                        </template>
                        <template x-if="!submitting">
                            <span>Buat Pesanan Sekarang</span>
                        </template>
                    </button>

                    <p class="text-xs text-slate-400 text-center leading-relaxed">
                        Dengan menekan tombol di atas, Anda menyetujui Syarat & Ketentuan transaksi di TokoKu.
                    </p>
                </div>
            </div>
        </form>

        <!-- Form Tersembunyi untuk Voucher Apply & Remove -->
        <form id="applyVoucherForm" action="{{ route('checkout.voucher') }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="code" id="hiddenVoucherCode">
        </form>

        <form id="removeVoucherForm" action="{{ route('checkout.remove-voucher') }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <script>
            function checkoutPage(config) {
                const initialMethods = {};
                Object.keys(config.stores || {}).forEach((storeId) => {
                    initialMethods[storeId] = config.stores[storeId].defaultMethod || config.defaultCourier;
                });

                return {
                    submitting: false,
                    addNewAddress: false,
                    selectedCity: config.selectedCity || '',
                    selectedMethods: initialMethods,
                    stores: config.stores || {},
                    courierCosts: config.courierCosts || {},
                    defaultCourier: config.defaultCourier,
                    subtotal: Number(config.subtotal || 0),
                    discount: Number(config.discount || 0),

                    setCity(city) {
                        this.selectedCity = (city || '').toLowerCase().trim();
                        Object.keys(this.stores).forEach((storeId) => {
                            if (this.selectedMethods[storeId] === 'seller_delivery' && !this.isSellerDeliveryEligible(storeId)) {
                                this.selectedMethods[storeId] = this.defaultCourier;
                            }
                        });
                    },

                    isSellerDeliveryEligible(storeId) {
                        const st = this.stores[storeId];
                        if (!st || !st.sellerDeliveryEnabled || !this.selectedCity) {
                            return false;
                        }
                        return (st.sellerDeliveryAreas || []).includes(this.selectedCity);
                    },

                    getStoreShippingCost(storeId) {
                        const method = this.selectedMethods[storeId] || this.defaultCourier;
                        if (method === 'seller_delivery') {
                            const st = this.stores[storeId];
                            return st ? Number(st.sellerDeliveryFee || 0) : 0;
                        }
                        return Number(this.courierCosts[method] ?? this.courierCosts[this.defaultCourier] ?? 0);
                    },

                    totalShippingCost() {
                        return Object.keys(this.stores).reduce((sum, storeId) => sum + this.getStoreShippingCost(storeId), 0);
                    },

                    grandTotal() {
                        return Math.max(0, this.subtotal + this.totalShippingCost() - this.discount);
                    },

                    formatRupiah(amount) {
                        return 'Rp ' + Math.round(Number(amount || 0)).toLocaleString('id-ID');
                    }
                };
            }

            function applyVoucherAction() {
                const val = document.getElementById('voucherInput').value.trim();
                if (!val) {
                    alert('Silakan masukkan kode voucher terlebih dahulu.');
                    return;
                }
                document.getElementById('hiddenVoucherCode').value = val;
                document.getElementById('applyVoucherForm').submit();
            }
        </script>
    </div>
</x-app-layout>
