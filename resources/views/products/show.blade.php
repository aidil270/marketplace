<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6 pb-24 md:pb-8" x-data="{
        basePrice: {{ (float) $product->price }},
        baseStock: {{ $product->isService() ? 99 : (int) $product->stock }},
        selectedVariant: null,
        currentPrice: {{ (float) $product->price }},
        currentStock: {{ $product->isService() ? 99 : (int) $product->stock }},
        quantity: 1,
        activeTab: 'deskripsi',
        activeImage: '{{ $product->primaryImage?->image_path ?: ($product->images->first()?->image_path ?: '') }}',
        variants: {{ Js::from($product->variants) }},
        selectVariant(v) {
            if (this.selectedVariant && this.selectedVariant.id === v.id) {
                this.selectedVariant = null;
                this.currentPrice = this.basePrice;
                this.currentStock = this.baseStock;
            } else {
                this.selectedVariant = v;
                this.currentPrice = this.basePrice + parseFloat(v.additional_price || 0);
                this.currentStock = parseInt(v.stock || 0);
            }
            if (this.quantity > this.currentStock && this.currentStock > 0) {
                this.quantity = this.currentStock;
            }
        },
        incrementQty() {
            if (this.quantity < this.currentStock) {
                this.quantity++;
            }
        },
        decrementQty() {
            if (this.quantity > 1) {
                this.quantity--;
            }
        },
        formatRupiah(num) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
        }
    }">
        <!-- Breadcrumbs -->
        <nav class="flex items-center space-x-2 text-xs text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-primary transition font-medium">Beranda</a>
            <span>/</span>
            <a href="{{ route('products.category', $product->category->slug) }}" class="hover:text-primary transition font-medium">{{ $product->category->name }}</a>
            <span>/</span>
            <span class="text-slate-900 font-semibold truncate max-w-md">{{ $product->name }}</span>
        </nav>

        <!-- Main Product Card (Gallery + Info + Buy Box) -->
        <div class="bg-white rounded-2xl p-5 sm:p-8 border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-12 items-start">
            <!-- 1. Left: Product Photo Gallery -->
            <div class="space-y-4">
                <!-- Large Active Image Preview -->
                <div class="w-full aspect-square bg-slate-50 rounded-2xl overflow-hidden border border-slate-200 flex items-center justify-center relative shadow-inner">
                    <template x-if="activeImage">
                        <img :src="activeImage" alt="{{ $product->name }}" class="w-full h-full object-cover transition-opacity duration-300">
                    </template>
                    <template x-if="!activeImage">
                        <div class="w-24 h-24 rounded-2xl bg-blue-50 text-primary flex items-center justify-center">
                            <svg class="w-12 h-12 stroke-current" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </div>
                    </template>
                    <span class="absolute top-3 left-3 bg-primary/90 backdrop-blur-sm text-white text-[11px] font-semibold px-2.5 py-1 rounded-md shadow-sm">
                        Official Store
                    </span>
                </div>

                <!-- Thumbnails Strip -->
                @if ($product->images->isNotEmpty())
                    <div class="flex items-center gap-3 overflow-x-auto pb-2">
                        @foreach ($product->images as $img)
                            <button
                                type="button"
                                @click="activeImage = '{{ $img->image_path }}'"
                                :class="activeImage === '{{ $img->image_path }}' ? 'border-primary ring-2 ring-primary/20' : 'border-slate-200 hover:border-slate-400'"
                                class="w-16 h-16 rounded-xl overflow-hidden border-2 shrink-0 transition-all duration-200 focus:outline-none"
                            >
                                <img src="{{ $img->image_path }}" alt="Thumbnail" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 2. Right: Product Details & Purchase Form -->
            <div class="space-y-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug font-heading">
                        {{ $product->name }}
                    </h1>

                    <!-- Rating & Sold Summary Bar -->
                    <div class="flex items-center gap-4 mt-3 text-xs divide-x divide-slate-200">
                        <div class="flex items-center gap-1.5">
                            <span class="text-primary font-black underline">{{ $product->average_rating }}</span>
                            <div class="flex items-center text-amber-500">
                                @for ($i = 1; $i <= 5; $i++)
                                    <svg class="w-3.5 h-3.5 {{ $i <= round($product->average_rating) ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endfor
                            </div>
                        </div>
                        <div class="pl-4 text-slate-600">
                            <span class="font-bold text-slate-900">{{ $product->reviews_count }}</span> Penilaian
                        </div>
                        <div class="pl-4 text-slate-600">
                            @if ($product->isService())
                                <span class="px-2 py-0.5 rounded-full bg-sky-100 text-secondary text-xs font-bold">{{ $product->service_availability_label }}</span>
                            @else
                                <span class="font-bold text-slate-900">{{ $product->stock }}</span> Tersedia
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Price Box -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 sm:p-5 flex flex-wrap items-baseline gap-3">
                    <span class="text-2xl sm:text-3xl font-extrabold text-primary font-heading tabular-price" x-text="formatRupiah(currentPrice)">
                        Rp {{ number_format($product->price, 0, ',', '.') }}
                    </span>
                    @if ($product->isService() && $product->pricing_unit_short_label)
                        <span class="text-sm font-bold text-slate-600">/ {{ $product->pricing_unit_short_label }}</span>
                        <span class="bg-sky-100 text-secondary text-xs font-bold px-2.5 py-0.5 rounded-full">JASA / LAYANAN</span>
                    @else
                        <span class="text-xs text-slate-400 line-through">
                            Rp {{ number_format($product->price * 1.25, 0, ',', '.') }}
                        </span>
                        <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded-full shadow-sm">
                            DISKON 20%
                        </span>
                    @endif
                </div>

                @if ($product->isService())
                    <!-- Ringkasan Informasi Layanan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-sky-50/60 border border-sky-100 rounded-2xl p-4 text-xs">
                        <div>
                            <span class="text-slate-500 block">Jenis Pelayanan</span>
                            <span class="font-bold text-slate-900">{{ $product->service_mode_label ?? 'Online / Digital' }}</span>
                        </div>
                        @if ($product->service_estimate_label)
                            <div>
                                <span class="text-slate-500 block">Estimasi Pengerjaan</span>
                                <span class="font-bold text-slate-900">{{ $product->service_estimate_label }}</span>
                            </div>
                        @endif
                        @if ($product->service_area)
                            <div class="sm:col-span-2">
                                <span class="text-slate-500 block">Wilayah Pelayanan</span>
                                <span class="font-bold text-slate-900">{{ $product->service_area }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Product Variants (Hanya untuk Produk Fisik) -->
                @if (! $product->isService() && $product->variants->isNotEmpty())
                    <div class="space-y-3">
                        <label class="text-xs font-bold text-slate-800 uppercase tracking-wide block">
                            Pilihan Variasi / Model:
                        </label>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach ($product->variants as $variant)
                                <button
                                    type="button"
                                    @click="selectVariant({{ Js::from($variant) }})"
                                    :class="selectedVariant && selectedVariant.id === {{ $variant->id }}
                                        ? 'border-primary bg-blue-50 text-primary font-bold ring-2 ring-primary/20 shadow-sm'
                                        : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400 font-medium'"
                                    class="px-4 py-2.5 rounded-xl text-xs border transition-all duration-150 flex items-center gap-1.5 min-h-[44px]"
                                >
                                    <span>{{ $variant->name }}: {{ $variant->value }}</span>
                                    @if ($variant->additional_price > 0)
                                        <span class="text-xs text-primary font-semibold">(+Rp {{ number_format($variant->additional_price, 0, ',', '.') }})</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        <p x-show="selectedVariant" class="text-xs text-secondary font-medium">
                            Dipilih: <span x-text="selectedVariant ? (selectedVariant.name + ' - ' + selectedVariant.value) : ''" class="font-bold"></span>
                            (Stok Varian: <span x-text="selectedVariant ? selectedVariant.stock : ''" class="font-bold"></span>)
                        </p>
                    </div>
                @endif

                <!-- Quantity & Stock Selection (Fisik) atau Jumlah Layanan -->
                @if (! $product->isService())
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-800 uppercase tracking-wide block">
                        Jumlah Pembelian:
                    </label>
                    <div class="flex items-center gap-4">
                        <div class="inline-flex items-center border border-slate-300 rounded-xl overflow-hidden bg-white shadow-sm min-h-[44px]">
                            <button
                                type="button"
                                @click="decrementQty()"
                                :disabled="quantity <= 1"
                                class="w-11 h-11 flex items-center justify-center text-slate-600 hover:bg-slate-100 disabled:opacity-40 transition font-bold text-base"
                                aria-label="Kurangi Kuantitas"
                            >-</button>
                            <input
                                type="number"
                                x-model.number="quantity"
                                min="1"
                                :max="currentStock"
                                class="w-14 py-2 text-center text-xs font-bold border-0 focus:ring-0 text-slate-800"
                            >
                            <button
                                type="button"
                                @click="incrementQty()"
                                :disabled="quantity >= currentStock"
                                class="w-11 h-11 flex items-center justify-center text-slate-600 hover:bg-slate-100 disabled:opacity-40 transition font-bold text-base"
                                aria-label="Tambah Kuantitas"
                            >+</button>
                        </div>
                        <span class="text-xs text-slate-500 font-medium">
                            Tersisa <span class="font-bold text-slate-900" x-text="currentStock"></span> buah
                        </span>
                    </div>
                </div>
                @endif

                <!-- Desktop Action Buttons: Keranjang, Beli Sekarang, Wishlist -->
                <div class="pt-2 hidden md:flex flex-wrap lg:flex-nowrap items-center gap-2.5 lg:gap-3">
                    <!-- Form Chat Penjual -->
                    <form action="{{ route('chat.start') }}" method="POST" class="shrink-0">
                        @csrf
                        <input type="hidden" name="store_id" value="{{ $product->store_id }}">
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <button type="submit"
                                class="min-h-[44px] py-2.5 px-4 rounded-xl border border-emerald-600 text-emerald-700 hover:bg-emerald-50 font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-1.5 shadow-sm"
                                title="Chat Penjual untuk produk ini">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <span>{{ $product->isService() ? 'Chat Penyedia Jasa' : 'Chat' }}</span>
                        </button>
                    </form>

                    <!-- Form Tambah ke Keranjang -->
                    <form action="{{ route('cart.store') }}" method="POST" class="flex-1">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" :value="selectedVariant ? selectedVariant.id : ''">
                        <input type="hidden" name="quantity" :value="quantity">
                        <button
                            type="submit"
                            class="w-full min-h-[44px] py-2.5 px-5 rounded-xl border border-primary text-primary hover:bg-primary/5 font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            {{ $product->isService() ? 'Tambah ke Keranjang' : 'Masukkan Keranjang' }}
                        </button>
                    </form>

                    <!-- Form Beli Sekarang / Pesan Jasa -->
                    <form action="{{ route('cart.store') }}" method="POST" class="flex-1">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" :value="selectedVariant ? selectedVariant.id : ''">
                        <input type="hidden" name="quantity" :value="quantity">
                        <input type="hidden" name="is_buy_now" value="1">
                        <button
                            type="submit"
                            class="w-full min-h-[44px] py-2.5 px-5 rounded-xl bg-primary hover:bg-[#172554] text-white font-bold text-xs uppercase tracking-wider transition shadow-sm hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center"
                        >
                            {{ $product->isService() ? 'Pesan Jasa' : 'Beli Sekarang' }}
                        </button>
                    </form>

                    <!-- Tombol Favorit / Wishlist -->
                    <x-wishlist-button 
                        :productId="$product->id" 
                        :inWishlist="$inWishlist" 
                        buttonClass="w-11 h-11 rounded-xl border border-slate-300 text-slate-500 hover:text-rose-500 hover:border-rose-200 hover:bg-rose-50 transition flex items-center justify-center shrink-0" 
                        svgClass="w-5 h-5" />
                </div>

                <!-- Jaminan TokoKu badge -->
                <div class="bg-slate-50 rounded-xl p-3.5 flex items-center gap-3 text-xs text-slate-600 border border-slate-200">
                    <svg class="w-6 h-6 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <div>
                        <span class="font-bold text-slate-900">Garansi TokoKu</span>
                        <p class="text-xs text-slate-500">Dapatkan barang pesananmu atau uang kembali 100%.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Store Info Banner -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-tr from-primary to-secondary text-white flex items-center justify-center font-black text-xl shadow-md shrink-0 overflow-hidden">
                    @if ($product->store->logo_url)
                        <img src="{{ $product->store->logo_url }}" alt="{{ $product->store->name }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($product->store->name, 0, 1)) }}
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-slate-900 text-base font-heading">{{ $product->store->name }}</h3>
                        <span class="bg-sky-50 text-secondary border border-sky-100 text-xs font-bold px-2.5 py-0.5 rounded-full">Official Seller</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        {{ $product->store->city ?? 'Indonesia' }} &bull; Mitra Resmi TokoKu
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <form action="{{ route('chat.start') }}" method="POST">
                    @csrf
                    <input type="hidden" name="store_id" value="{{ $product->store_id }}">
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-xl border border-emerald-600 text-emerald-700 hover:bg-emerald-50 font-bold text-xs transition shadow-sm flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <span>Chat Penjual</span>
                    </button>
                </form>
                <a href="{{ route('stores.show', $product->store->slug) }}" class="min-h-[44px] px-5 py-2.5 rounded-xl border border-primary text-primary hover:bg-primary/5 font-bold text-xs transition shadow-sm flex items-center justify-center">
                    Kunjungi Toko
                </a>
            </div>
        </div>

        <!-- 4. Interactive Tabs: Deskripsi, Spesifikasi & Ulasan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Tab Headers -->
            <div class="flex border-b border-slate-200 bg-slate-50/50 px-4 sm:px-6">
                <button 
                    type="button" 
                    @click="activeTab = 'deskripsi'"
                    :class="activeTab === 'deskripsi' ? 'border-primary text-primary font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium'"
                    class="py-4 px-4 sm:px-6 border-b-2 text-xs sm:text-sm transition-colors focus:outline-none min-h-[44px]"
                >
                    Deskripsi Lengkap
                </button>
                <button 
                    type="button" 
                    @click="activeTab = 'spesifikasi'"
                    :class="activeTab === 'spesifikasi' ? 'border-primary text-primary font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium'"
                    class="py-4 px-4 sm:px-6 border-b-2 text-xs sm:text-sm transition-colors focus:outline-none min-h-[44px]"
                >
                    Spesifikasi Produk
                </button>
                <button 
                    type="button" 
                    @click="activeTab = 'ulasan'"
                    :class="activeTab === 'ulasan' ? 'border-primary text-primary font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium'"
                    class="py-4 px-4 sm:px-6 border-b-2 text-xs sm:text-sm transition-colors focus:outline-none min-h-[44px] flex items-center gap-1.5"
                >
                    <span>Penilaian Pembeli</span>
                    <span class="bg-slate-200 text-slate-700 text-xs px-2 py-0.5 rounded-full font-bold">{{ $product->reviews_count }}</span>
                </button>
            </div>

            <!-- Tab 1: Deskripsi -->
            <div x-show="activeTab === 'deskripsi'" x-transition class="p-6 sm:p-8 text-xs sm:text-sm text-slate-700 leading-relaxed space-y-4 whitespace-pre-line">
                {{ $product->description }}
            </div>

            <!-- Tab 2: Spesifikasi / Detail Layanan -->
            <div x-show="activeTab === 'spesifikasi'" x-transition class="p-6 sm:p-8">
                <div class="rounded-xl border border-slate-200 overflow-hidden divide-y divide-slate-200 text-xs sm:text-sm">
                    <div class="flex items-center px-4 py-3 bg-white">
                        <span class="w-48 text-slate-600 font-normal">Kategori</span>
                        <a href="{{ route('products.category', $product->category->slug) }}" class="text-secondary font-semibold hover:underline">
                            {{ $product->category->name }}
                        </a>
                    </div>
                    @if ($product->isService())
                        <div class="flex items-center px-4 py-3 bg-slate-50">
                            <span class="w-48 text-slate-600 font-normal">Jenis Pelayanan</span>
                            <span class="text-slate-900 font-semibold">{{ $product->service_mode_label ?? 'Online / Digital' }}</span>
                        </div>
                        <div class="flex items-center px-4 py-3 bg-white">
                            <span class="w-48 text-slate-600 font-normal">Satuan Harga</span>
                            <span class="text-slate-900 font-semibold">{{ $product->pricing_unit_label ?? 'Per pekerjaan' }}</span>
                        </div>
                        @if ($product->service_estimate_label)
                            <div class="flex items-center px-4 py-3 bg-slate-50">
                                <span class="w-48 text-slate-600 font-normal">Estimasi Pengerjaan</span>
                                <span class="text-slate-900 font-semibold">{{ $product->service_estimate_label }}</span>
                            </div>
                        @endif
                        @if ($product->service_area)
                            <div class="flex items-center px-4 py-3 bg-white">
                                <span class="w-48 text-slate-600 font-normal">Wilayah Pelayanan</span>
                                <span class="text-slate-900 font-semibold">{{ $product->service_area }}</span>
                            </div>
                        @endif
                        @if ($product->service_scope)
                            <div class="flex items-start px-4 py-3 bg-slate-50">
                                <span class="w-48 text-slate-600 font-normal shrink-0">Cakupan Layanan</span>
                                <span class="text-slate-900 whitespace-pre-line">{{ $product->service_scope }}</span>
                            </div>
                        @endif
                        @if ($product->service_terms)
                            <div class="flex items-start px-4 py-3 bg-white">
                                <span class="w-48 text-slate-600 font-normal shrink-0">Ketentuan Layanan</span>
                                <span class="text-slate-900 whitespace-pre-line">{{ $product->service_terms }}</span>
                            </div>
                        @endif
                    @else
                        <div class="flex items-center px-4 py-3 bg-slate-50">
                            <span class="w-48 text-slate-600 font-normal">Stok Utama</span>
                            <span class="text-slate-900 font-semibold">{{ $product->stock }} buah</span>
                        </div>
                        <div class="flex items-center px-4 py-3 bg-white">
                            <span class="w-48 text-slate-600 font-normal">Berat Pengiriman</span>
                            <span class="text-slate-900 font-semibold">{{ $product->weight }} gram</span>
                        </div>
                        <div class="flex items-center px-4 py-3 bg-slate-50">
                            <span class="w-48 text-slate-600 font-normal">Dikirim Dari</span>
                            <span class="text-slate-900 font-semibold">{{ $product->store->city ?? 'Indonesia' }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tab 3: Ulasan & Penilaian -->
            <div x-show="activeTab === 'ulasan'" x-transition class="p-6 sm:p-8 space-y-6" id="ulasan">
                <!-- Rating Summary Box -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="text-center md:text-left space-y-1">
                        <div class="flex items-baseline justify-center md:justify-start gap-1">
                            <span class="text-4xl font-extrabold text-primary font-heading">{{ $product->average_rating }}</span>
                            <span class="text-sm font-bold text-slate-400">/ 5</span>
                        </div>
                        <div class="flex items-center justify-center md:justify-start text-amber-500">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg class="w-5 h-5 {{ $i <= round($product->average_rating) ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            @endfor
                        </div>
                        <p class="text-xs text-slate-500 font-medium">Berdasarkan {{ $product->reviews_count }} ulasan pembeli</p>
                    </div>

                    <!-- Star Distribution Progress Bars -->
                    <div class="flex-1 max-w-md space-y-1.5 text-xs">
                        @foreach ([5, 4, 3, 2, 1] as $star)
                            @php
                                $count = $ratingBreakdown[$star] ?? 0;
                                $percentage = $product->reviews_count > 0 ? round(($count / $product->reviews_count) * 100) : 0;
                            @endphp
                            <div class="flex items-center gap-2">
                                <span class="w-12 text-slate-600 font-bold flex items-center gap-0.5 justify-end">
                                    {{ $star }} <span class="text-amber-500">★</span>
                                </span>
                                <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden">
                                    <div class="bg-primary h-2 rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                                <span class="w-8 text-right text-slate-500 text-xs font-semibold">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Reviews List -->
                <div class="space-y-5 divide-y divide-slate-100" x-data="{ enlargedImage: null }">
                    @forelse ($reviews as $rev)
                        <div class="pt-5 first:pt-0 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-primary font-black text-xs flex items-center justify-center">
                                        {{ strtoupper(substr($rev->user->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-slate-900">{{ $rev->masked_author }}</h4>
                                        <div class="flex items-center text-amber-500">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <svg class="w-3 h-3 {{ $i <= $rev->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                </svg>
                                            @endfor
                                        </div>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-400 font-medium">{{ $rev->created_at->format('d M Y, H:i') }}</span>
                            </div>

                            @if ($rev->comment)
                                <p class="text-xs text-slate-700 pl-10 leading-relaxed">{{ $rev->comment }}</p>
                            @endif

                            @if ($rev->images->isNotEmpty())
                                <div class="flex items-center gap-2 pl-10 pt-1">
                                    @foreach ($rev->images as $img)
                                        <button type="button" @click="enlargedImage = '{{ $img->image_path }}'" class="w-14 h-14 rounded-lg overflow-hidden border border-slate-200 bg-slate-50 hover:opacity-90 transition">
                                            <img src="{{ $img->image_path }}" class="w-full h-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400 text-xs">
                            Belum ada ulasan untuk produk ini. Jadilah yang pertama memberikan ulasan setelah menyelesaikan pesanan!
                        </div>
                    @endforelse

                    <!-- Modal Lightbox -->
                    <div x-show="enlargedImage" x-cloak 
                         @click="enlargedImage = null"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
                        <div class="relative max-w-xl max-h-[80vh] bg-white rounded-2xl overflow-hidden shadow-2xl p-2" @click.stop>
                            <button type="button" @click="enlargedImage = null" class="absolute top-4 right-4 bg-slate-900/60 hover:bg-slate-900 text-white rounded-full p-1.5 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                            <img :src="enlargedImage" class="max-w-full max-h-[75vh] object-contain rounded-xl mx-auto">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200">
                    {{ $reviews->fragment('ulasan')->links() }}
                </div>
            </div>
        </div>

        <!-- 5. Related Products (Produk Serupa) -->
        @if ($relatedProducts->isNotEmpty())
            <div class="space-y-4 pt-4">
                <div class="flex items-center space-x-2">
                    <div class="w-1.5 h-6 bg-primary rounded-full"></div>
                    <h3 class="text-base font-bold text-slate-900 uppercase tracking-wide font-heading">
                        Produk Serupa di Kategori Ini
                    </h3>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 sm:gap-4">
                    @foreach ($relatedProducts as $rel)
                        <a href="{{ route('products.show', $rel->slug) }}" class="group bg-white rounded-2xl border border-slate-200 hover:border-secondary hover:-translate-y-0.5 hover:shadow-lg transition-all duration-200 flex flex-col p-3.5">
                            <div class="w-full aspect-square bg-slate-50 rounded-xl flex items-center justify-center mb-2 overflow-hidden border border-slate-100">
                                @if ($rel->primaryImage)
                                    <img src="{{ $rel->primaryImage->image_path }}" alt="{{ $rel->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary flex items-center justify-center">
                                        <svg class="w-6 h-6 stroke-current" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                @endif
                            </div>
                            <h4 class="text-xs font-semibold text-slate-800 line-clamp-2 h-8 group-hover:text-primary transition leading-tight">
                                {{ $rel->name }}
                            </h4>
                            <div class="mt-2 text-xs font-extrabold text-primary tabular-price">
                                Rp {{ number_format($rel->price, 0, ',', '.') }}
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Mobile Sticky Action Bar (md:hidden) -->
        <div class="md:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur border-t border-slate-200 z-50 p-2.5 px-4 shadow-xl flex items-center gap-2">
            <!-- Chat Penjual (Mobile) -->
            <form action="{{ route('chat.start') }}" method="POST" class="shrink-0">
                @csrf
                <input type="hidden" name="store_id" value="{{ $product->store_id }}">
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <button type="submit"
                        class="w-11 h-11 rounded-xl border border-emerald-600 text-emerald-700 hover:bg-emerald-50 transition flex items-center justify-center"
                        title="Chat Penjual">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </button>
            </form>

            <!-- Wishlist Button -->
            <x-wishlist-button 
                :productId="$product->id" 
                :inWishlist="$inWishlist" 
                buttonClass="w-11 h-11 rounded-xl border border-slate-200 text-slate-500 hover:text-rose-500 hover:bg-rose-50 transition flex items-center justify-center shrink-0" 
                svgClass="w-5 h-5" />

            <!-- Add to Cart (Mobile) -->
            <form action="{{ route('cart.store') }}" method="POST" class="flex-1">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" :value="selectedVariant ? selectedVariant.id : ''">
                <input type="hidden" name="quantity" :value="quantity">
                <button
                    type="submit"
                    class="w-full min-h-[44px] py-2.5 px-3 rounded-xl border border-primary text-primary hover:bg-primary/5 font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-1.5 shadow-sm"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Keranjang</span>
                </button>
            </form>

            <!-- Buy Now (Mobile) -->
            <form action="{{ route('cart.store') }}" method="POST" class="flex-1">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" :value="selectedVariant ? selectedVariant.id : ''">
                <input type="hidden" name="quantity" :value="quantity">
                <input type="hidden" name="is_buy_now" value="1">
                <button
                    type="submit"
                    class="w-full min-h-[44px] py-2.5 px-3 rounded-xl bg-primary hover:bg-[#172554] text-white font-bold text-xs uppercase tracking-wider transition shadow-md flex items-center justify-center"
                >
                    {{ $product->isService() ? 'Pesan Jasa' : 'Beli Sekarang' }}
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
