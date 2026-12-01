<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">
        <!-- 1. Hero Section: Banner Slider & Promo Highlights -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4" x-data="{
            activeSlide: 0,
            slidesCount: {{ $banners->count() ?: 1 }},
            paused: false,
            next() {
                this.activeSlide = (this.activeSlide + 1) % this.slidesCount;
            },
            prev() {
                this.activeSlide = (this.activeSlide - 1 + this.slidesCount) % this.slidesCount;
            },
            init() {
                if (this.slidesCount > 1) {
                    setInterval(() => {
                        if (!this.paused) {
                            this.next();
                        }
                    }, 5000);
                }
            }
        }" @mouseenter="paused = true" @mouseleave="paused = false">
            <!-- Main Slider (Left 2 cols) -->
            <div class="lg:col-span-2 relative rounded-2xl overflow-hidden shadow-md h-64 sm:h-80 bg-slate-950 group">
                @forelse ($banners as $index => $banner)
                    <div
                        x-show="activeSlide === {{ $index }}"
                        x-transition:enter="transition ease-out duration-500 transform"
                        x-transition:enter-start="opacity-0 scale-98"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-300 transform"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-98"
                        class="absolute inset-0 bg-cover bg-center p-6 sm:p-10 flex flex-col justify-between text-white"
                        style="background-image: linear-gradient(to right, rgba(30, 58, 138, 0.94), rgba(14, 165, 233, 0.84)), url('{{ $banner->image_path }}');"
                    >
                        <div>
                            <span class="inline-block bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-xs font-bold tracking-wider mb-2.5 text-sky-100 border border-white/20">
                                PROMO SPESIAL
                            </span>
                            <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight max-w-md font-heading text-white">
                                {{ $banner->title }}
                            </h2>
                            <p class="text-white/90 text-xs sm:text-sm mt-2 max-w-md line-clamp-2">
                                Belanja kuliner lezat & pesan jasa terpercaya, bergaransi resmi hanya di TokoKu.
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ $banner->url ?: route('products.index') }}" class="inline-flex items-center px-5 py-2.5 bg-white text-slate-900 hover:text-primary hover:bg-slate-50 rounded-xl font-bold text-xs sm:text-sm shadow-md transition-all duration-200 transform hover:-translate-y-0.5 min-h-[44px]">
                                Belanja Sekarang
                                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary p-6 sm:p-10 flex flex-col justify-between text-white">
                        <div>
                            <span class="inline-block bg-white/20 px-3 py-1 rounded-full text-xs font-bold text-sky-200">MARKETPLACE PILIHAN</span>
                            <h2 class="text-2xl sm:text-4xl font-extrabold mt-2 font-heading">Selamat Datang di TokoKu</h2>
                            <p class="text-white/90 text-xs sm:text-sm mt-1">Platform kuliner & layanan jasa terbaik dari penjual terpercaya di sekitarmu.</p>
                        </div>
                        <a href="{{ route('products.index') }}" class="inline-flex items-center px-5 py-2.5 bg-white text-slate-900 font-bold text-xs sm:text-sm rounded-xl w-max hover:text-primary transition min-h-[44px]">
                            Eksplor Sekarang
                        </a>
                    </div>
                @endforelse

                <!-- Slider Arrows (Visible on Desktop Hover) -->
                @if ($banners->count() > 1)
                    <button 
                        type="button" 
                        @click="prev()" 
                        class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-900/50 hover:bg-slate-900/80 text-white flex items-center justify-center backdrop-blur-sm opacity-0 group-hover:opacity-100 transition-opacity duration-200 focus:opacity-100 z-10"
                        aria-label="Slide Sebelumnya"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button 
                        type="button" 
                        @click="next()" 
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-slate-900/50 hover:bg-slate-900/80 text-white flex items-center justify-center backdrop-blur-sm opacity-0 group-hover:opacity-100 transition-opacity duration-200 focus:opacity-100 z-10"
                        aria-label="Slide Selanjutnya"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>

                    <!-- Slider Indicators -->
                    <div class="absolute bottom-3 right-4 flex space-x-1.5 z-10">
                        @foreach ($banners as $index => $banner)
                            <button
                                @click="activeSlide = {{ $index }}"
                                :class="activeSlide === {{ $index }} ? 'w-6 bg-white' : 'w-2 bg-white/40 hover:bg-white/70'"
                                class="h-2 rounded-full transition-all duration-300"
                                aria-label="Ke slide {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Side Banners (Right 1 col) -->
            <div class="flex flex-col gap-3.5 h-64 sm:h-80">
                <div class="flex-1 rounded-2xl bg-gradient-to-br from-primary to-blue-950 p-5 text-white flex flex-col justify-between shadow-sm relative overflow-hidden group hover:shadow-md transition border border-blue-900/40">
                    <div class="relative z-10">
                        <span class="text-xs font-bold bg-white/20 px-2.5 py-0.5 rounded-full">VOUCHER HEMAT</span>
                        <h3 class="text-base sm:text-lg font-bold mt-1 font-heading text-white">Klaim Promo Kuliner</h3>
                        <p class="text-xs text-white/90 mt-0.5 line-clamp-2">Potongan harga lezat untuk pesanan kuliner & catering favoritmu!</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="relative z-10 text-xs font-bold text-sky-200 group-hover:text-white flex items-center gap-1 mt-2">
                        Gunakan Promo &rarr;
                    </a>
                    <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-sky-500/10 rounded-full blur-xl pointer-events-none"></div>
                </div>

                <div class="flex-1 rounded-2xl bg-gradient-to-br from-slate-900 to-primary p-5 text-white flex flex-col justify-between shadow-sm relative overflow-hidden group hover:shadow-md transition border border-slate-800">
                    <div class="relative z-10">
                        <span class="text-xs font-bold bg-white/20 px-2.5 py-0.5 rounded-full">SELLER & MITRA</span>
                        <h3 class="text-base sm:text-lg font-bold mt-1 font-heading text-white">Buka Lapak di TokoKu</h3>
                        <p class="text-xs text-white/90 mt-0.5 line-clamp-2">Tawarkan makanan atau keahlian jasamu ke ribuan calon pelanggan.</p>
                    </div>
                    <a href="{{ route('seller.register') }}" class="relative z-10 text-xs font-bold text-sky-200 group-hover:text-white flex items-center gap-1 mt-2">
                        Daftar Jadi Penjual &rarr;
                    </a>
                    <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
                </div>
            </div>
        </div>

        <!-- 2A. Kategori Produk (Database Driven) -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 space-y-6">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center space-x-2">
                        <div class="w-1.5 h-6 bg-primary rounded-full"></div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Kategori Pilihan &bull; Kategori Produk</h2>
                    </div>
                    <a href="{{ route('products.index', ['type' => 'physical']) }}" class="text-xs font-semibold text-secondary hover:text-primary transition flex items-center gap-1">
                        Lihat Produk
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="grid grid-cols-4 sm:grid-cols-8 gap-3 sm:gap-4 text-center">
                    @foreach ($physicalCategories as $cat)
                        <a href="{{ route('products.category', $cat->slug) }}" class="group flex flex-col items-center p-2.5 sm:p-3 rounded-xl hover:bg-slate-50 hover:shadow-sm transition-all duration-200">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-slate-50 text-slate-700 flex items-center justify-center mb-2 group-hover:scale-105 group-hover:bg-primary group-hover:text-white transition-all duration-200 shadow-sm border border-slate-100">
                                @if ($cat->icon && str_starts_with($cat->icon, 'M'))
                                    <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cat->icon }}"/>
                                    </svg>
                                @else
                                    <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                    </svg>
                                @endif
                            </div>
                            <span class="text-xs font-semibold text-slate-800 group-hover:text-primary transition line-clamp-1">{{ $cat->name }}</span>
                            <span class="text-xs text-slate-500 mt-0.5">{{ $cat->products_count }} item</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- 2B. Kategori Jasa (Database Driven) -->
            @if ($serviceCategories->isNotEmpty())
                <div class="pt-5 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-2">
                            <div class="w-1.5 h-6 bg-secondary rounded-full"></div>
                            <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Kategori Jasa</h2>
                        </div>
                        <a href="{{ route('products.index', ['type' => 'service']) }}" class="text-xs font-semibold text-secondary hover:text-primary transition flex items-center gap-1">
                            Lihat Jasa
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-8 gap-2.5 sm:gap-3 text-center">
                        @foreach ($serviceCategories as $cat)
                            <a href="{{ route('products.category', $cat->slug) }}" class="group flex flex-col items-center p-2.5 rounded-xl hover:bg-sky-50/60 hover:shadow-sm transition-all duration-200">
                                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-sky-50 text-secondary flex items-center justify-center mb-2 group-hover:scale-105 group-hover:bg-secondary group-hover:text-white transition-all duration-200 shadow-sm border border-sky-100">
                                    @if ($cat->icon && str_starts_with($cat->icon, 'M'))
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cat->icon }}"/>
                                        </svg>
                                    @else
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold text-slate-800 group-hover:text-secondary transition line-clamp-1">{{ $cat->name }}</span>
                                <span class="text-[11px] text-slate-500 mt-0.5">{{ $cat->products_count }} jasa</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- 4. Produk Terbaru --}}
        @if ($latestProducts->isNotEmpty())
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-1.5 h-6 bg-emerald-600 rounded-full"></div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Produk Terbaru</h2>
                    </div>
                    <a href="{{ route('products.index', ['type' => 'physical', 'sort' => 'latest']) }}" class="text-xs font-semibold text-primary hover:text-primary-hover transition flex items-center gap-1">
                        Lihat Semua &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 sm:gap-4 mt-5">
                    @foreach ($latestProducts as $item)
                        <x-listing-card :product="$item" :wishlistProductIds="$wishlistProductIds" :bestsellerIds="$bestsellerIds" />
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 5. Jasa Terbaru --}}
        @if ($latestServices->isNotEmpty())
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-1.5 h-6 bg-secondary rounded-full"></div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Jasa Terbaru</h2>
                    </div>
                    <a href="{{ route('products.index', ['type' => 'service', 'sort' => 'latest']) }}" class="text-xs font-semibold text-secondary hover:text-primary transition flex items-center gap-1">
                        Lihat Semua &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 sm:gap-4 mt-5">
                    @foreach ($latestServices as $item)
                        <x-listing-card :product="$item" :wishlistProductIds="$wishlistProductIds" :bestsellerIds="$bestsellerIds" />
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 6. Produk Terlaris (Hanya produk fisik dengan penjualan selesai >= 1) --}}
        @if ($topProducts->isNotEmpty())
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-1.5 h-6 bg-amber-500 rounded-full"></div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Produk Terlaris</h2>
                    </div>
                    <a href="{{ route('products.index', ['type' => 'physical', 'sort' => 'top_selling']) }}" class="text-xs font-semibold text-primary hover:text-primary-hover transition flex items-center gap-1">
                        Lihat Semua &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 sm:gap-4 mt-5">
                    @foreach ($topProducts as $item)
                        <x-listing-card :product="$item" :wishlistProductIds="$wishlistProductIds" :bestsellerIds="$bestsellerIds" />
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 7. Jasa Terlaris (Hanya jasa dengan pemesanan selesai >= 1) --}}
        @if ($topServices->isNotEmpty())
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div class="w-1.5 h-6 bg-amber-500 rounded-full"></div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Jasa Terlaris</h2>
                    </div>
                    <a href="{{ route('products.index', ['type' => 'service', 'sort' => 'top_selling']) }}" class="text-xs font-semibold text-secondary hover:text-primary transition flex items-center gap-1">
                        Lihat Semua &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 sm:gap-4 mt-5">
                    @foreach ($topServices as $item)
                        <x-listing-card :product="$item" :wishlistProductIds="$wishlistProductIds" :bestsellerIds="$bestsellerIds" />
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 8. Rekomendasi Produk Utama (Database Driven) -->
        <div id="katalog" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between bg-white p-4 rounded-2xl shadow-sm border border-slate-200 gap-3">
                <div class="flex items-center space-x-2">
                    <div class="w-1.5 h-6 bg-primary rounded-full"></div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide font-heading">Rekomendasi Untukmu</h2>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-slate-500 font-medium mr-1">Penawaran:</span>
                    <a href="{{ route('home', ['type' => 'all']) }}#katalog" class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $offerType === 'all' ? 'bg-primary text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">Semua</a>
                    <a href="{{ route('home', ['type' => 'physical']) }}#katalog" class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $offerType === 'physical' ? 'bg-primary text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">Produk</a>
                    <a href="{{ route('home', ['type' => 'service']) }}#katalog" class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $offerType === 'service' ? 'bg-secondary text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">Jasa</a>
                </div>
            </div>

            <!-- Product & Service Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 sm:gap-4">
                @forelse ($recommendedProducts as $p)
                    <x-listing-card :product="$p" :wishlistProductIds="$wishlistProductIds" :bestsellerIds="$bestsellerIds" />
                @empty
                    <div class="col-span-full py-12 text-center text-slate-500">
                        Belum ada penawaran yang tersedia.
                    </div>
                @endforelse
            </div>

            <!-- Pagination / View All -->
            <div class="pt-6">
                {{ $recommendedProducts->fragment('katalog')->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
