<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-800 leading-tight font-heading">
            {{ $store->name }}
        </h2>
    </x-slot>

    <div class="py-6 bg-surface min-h-screen pb-24 md:pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Store Profile Header Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <!-- 1. Banner Toko (Adaptive 2-Layer, terpisah dari area teks informasi toko) -->
                @if ($store->banner_url)
                    <div
                        class="relative w-full h-[140px] sm:h-[200px] lg:h-[260px] bg-slate-100 border-b border-slate-200 overflow-hidden"
                        x-data="{ isWide: false }"
                    >
                        <!-- Layer 1: Background adaptif (mengisi sisi kiri/kanan bila rasio bukan horizontal 4:1) -->
                        <img
                            src="{{ $store->banner_url }}"
                            alt=""
                            aria-hidden="true"
                            x-show="!isWide"
                            class="absolute inset-0 w-full h-full object-cover object-center scale-110 blur-xl opacity-70 pointer-events-none select-none"
                        >
                        <div x-show="!isWide" class="absolute inset-0 bg-white/15 pointer-events-none"></div>

                        <!-- Layer 2: Gambar utama utuh & proporsional -->
                        <img
                            src="{{ $store->banner_url }}"
                            alt="Banner {{ $store->name }}"
                            @load="const r = $el.naturalHeight ? ($el.naturalWidth / $el.naturalHeight) : 0; isWide = r >= 2.8;"
                            x-init="if ($el.complete && $el.naturalHeight) { isWide = ($el.naturalWidth / $el.naturalHeight) >= 2.8; }"
                            :class="isWide ? 'object-cover' : 'object-contain'"
                            class="relative z-[1] w-full h-full object-center"
                        >
                    </div>
                @else
                    <div class="w-full h-28 sm:h-40 md:h-48 bg-gradient-to-r from-secondary to-primary"></div>
                @endif

                <!-- 2. Area Informasi Toko (Background Putih) -->
                <div class="px-5 sm:px-8 pb-6 pt-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                            <!-- Logo Toko (sedikit overlap dengan banner secara proporsional) -->
                            <div class="-mt-12 sm:-mt-16 w-20 h-20 sm:w-28 sm:h-28 rounded-2xl bg-white shadow-md border-4 border-white overflow-hidden flex items-center justify-center font-black text-2xl sm:text-3xl text-secondary shrink-0 font-heading relative z-10">
                                @if ($store->logo_url)
                                    <img src="{{ $store->logo_url }}" alt="Logo {{ $store->name }}" class="w-full h-full object-cover">
                                @else
                                    {{ strtoupper(substr($store->name, 0, 1)) }}
                                @endif
                            </div>

                            <!-- Nama, Badge, Lokasi, Tanggal Bergabung, Tombol Aksi -->
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900 font-heading break-words">
                                        {{ $store->name }}
                                    </h1>
                                    @if ($store->isApproved())
                                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1 shrink-0">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                            Toko Terverifikasi
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-slate-500 flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        {{ $store->city }}
                                    </span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span>Bergabung {{ $store->created_at->translatedFormat('F Y') }}</span>
                                </div>

                                <div class="pt-1 flex flex-wrap items-center gap-2">
                                    @if ($isOwner)
                                        <a href="{{ route('seller.store.edit') }}"
                                            class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-primary hover:bg-primary-hover text-white rounded-xl text-xs font-bold shadow-sm transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Kelola Toko</span>
                                        </a>
                                    @else
                                        <form action="{{ route('chat.start') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="store_id" value="{{ $store->id }}">
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                                </svg>
                                                <span>Chat Toko</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 3. Statistik Toko (4 Metrik Aktual) -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-5 border-t lg:border-t-0 lg:border-l border-slate-200 pt-4 lg:pt-0 lg:pl-6 text-center shrink-0">
                            <div class="px-2">
                                <span class="block text-lg font-extrabold text-slate-900 font-heading tabular-price">{{ $totalPhysicalCount }}</span>
                                <span class="text-xs text-slate-500 font-medium">Produk</span>
                            </div>
                            <div class="px-2">
                                <span class="block text-lg font-extrabold text-secondary font-heading tabular-price">{{ $totalServicesCount }}</span>
                                <span class="text-xs text-slate-500 font-medium">Jasa</span>
                            </div>
                            <div class="px-2">
                                @if ($averageRating !== null)
                                    <span class="text-lg font-extrabold text-amber-500 flex items-center justify-center gap-1 font-heading tabular-price">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        {{ number_format($averageRating, 1) }}
                                    </span>
                                    <span class="text-xs text-slate-500 font-medium">Rating Toko</span>
                                @else
                                    <span class="block text-lg font-extrabold text-slate-400 font-heading">-</span>
                                    <span class="text-[11px] text-slate-400 font-medium">Belum ada penilaian</span>
                                @endif
                            </div>
                            <div class="px-2">
                                <span class="block text-lg font-extrabold text-slate-900 font-heading tabular-price">{{ $reviewsCount }}</span>
                                <span class="text-xs text-slate-500 font-medium">Ulasan</span>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Deskripsi Toko (Pertahankan paragraf, baris baru, emoji, & Lihat Selengkapnya) -->
                    @if ($store->description)
                        @php
                            $isLongDescription = mb_strlen($store->description) > 260 || substr_count($store->description, "\n") >= 4;
                        @endphp
                        <div class="mt-5 pt-4 border-t border-slate-200" x-data="{ expanded: false }">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Tentang Toko</h3>
                            <div
                                class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-wrap break-words"
                                :class="expanded || !{{ $isLongDescription ? 'true' : 'false' }} ? '' : 'line-clamp-4'"
                            >{{ $store->description }}</div>
                            @if ($isLongDescription)
                                <button
                                    type="button"
                                    @click="expanded = !expanded"
                                    class="mt-2 text-xs font-bold text-secondary hover:text-primary transition inline-flex items-center gap-1"
                                    x-text="expanded ? 'Lihat Lebih Sedikit' : 'Lihat Selengkapnya'"
                                >Lihat Selengkapnya</button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- 5. Navigasi & Daftar Produk & Jasa Toko -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
                    <h3 class="font-bold text-slate-900 text-base flex items-center gap-2 font-heading">
                        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        Produk &amp; Jasa Toko
                    </h3>

                    <!-- Tab Navigasi -->
                    <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0 text-xs">
                        <a href="{{ route('stores.show', [$store->slug, 'tab' => 'all']) }}"
                            class="px-3.5 py-2 rounded-xl font-bold whitespace-nowrap transition {{ $activeTab === 'all' ? 'bg-primary text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            Semua ({{ $totalAllOfferingsCount }})
                        </a>
                        <a href="{{ route('stores.show', [$store->slug, 'tab' => 'physical']) }}"
                            class="px-3.5 py-2 rounded-xl font-bold whitespace-nowrap transition {{ $activeTab === 'physical' ? 'bg-primary text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            Produk ({{ $totalPhysicalCount }})
                        </a>
                        <a href="{{ route('stores.show', [$store->slug, 'tab' => 'service']) }}"
                            class="px-3.5 py-2 rounded-xl font-bold whitespace-nowrap transition {{ $activeTab === 'service' ? 'bg-secondary text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            Jasa ({{ $totalServicesCount }})
                        </a>
                        <a href="{{ route('stores.show', [$store->slug, 'tab' => 'reviews']) }}"
                            class="px-3.5 py-2 rounded-xl font-bold whitespace-nowrap transition {{ $activeTab === 'reviews' ? 'bg-amber-500 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            Ulasan ({{ $reviewsCount }})
                        </a>
                    </div>
                </div>

                @if ($activeTab === 'reviews')
                    <!-- Tab Ulasan Toko -->
                    @if ($reviews && $reviews->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach ($reviews as $review)
                                <div class="py-4 first:pt-0 last:pb-0 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-900">{{ $review->masked_author ?? ($review->user->name ?? 'Pembeli') }}</span>
                                            <span class="inline-flex items-center gap-0.5 text-amber-500 font-bold">
                                                ★ {{ $review->rating }}
                                            </span>
                                        </div>
                                        <span class="text-slate-400">{{ $review->created_at->translatedFormat('d M Y') }}</span>
                                    </div>
                                    @if ($review->product)
                                        <a href="{{ route('products.show', $review->product->slug) }}" class="text-xs font-semibold text-secondary hover:underline inline-block">
                                            {{ $review->product->name }}
                                        </a>
                                    @endif
                                    @if ($review->comment)
                                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-wrap break-words">{{ $review->comment }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-4 border-t border-slate-200">
                            {{ $reviews->links() }}
                        </div>
                    @else
                        <div class="text-center py-12 space-y-2">
                            <div class="w-14 h-14 mx-auto text-slate-300">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                            </div>
                            <h4 class="text-sm font-bold text-slate-700">Belum ada ulasan dari pelanggan.</h4>
                        </div>
                    @endif
                @else
                    <!-- Filter & Search Form -->
                    <form method="GET" action="{{ route('stores.show', $store->slug) }}" class="flex flex-wrap items-center gap-2 w-full">
                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                        <div class="relative flex-1 min-w-[200px]">
                            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari produk atau jasa di toko ini..."
                                class="w-full text-xs border-slate-300 rounded-xl pl-8 pr-3 py-2 focus:ring-primary focus:border-primary shadow-sm" />
                            <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>

                        @if ($categories->isNotEmpty())
                            <select name="category" onchange="this.form.submit()" class="text-xs border-slate-300 rounded-xl py-2 px-3 focus:ring-primary focus:border-primary shadow-sm">
                                <option value="">Semua Kategori</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif

                        <select name="sort" onchange="this.form.submit()" class="text-xs border-slate-300 rounded-xl py-2 px-3 focus:ring-primary focus:border-primary shadow-sm">
                            <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Terlaris</option>
                            <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Harga Terendah</option>
                            <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                        </select>
                    </form>

                    <!-- Products & Services Grid -->
                    @if (! $products || $products->isEmpty())
                        @php
                            $hasSearchOrCategory = request()->filled('q') || request()->filled('category');
                            $emptyMessage = match (true) {
                                $hasSearchOrCategory => 'Tidak ada hasil yang sesuai dengan pencarian Anda.',
                                $activeTab === 'physical' => 'Belum ada produk yang tersedia.',
                                $activeTab === 'service' => 'Belum ada jasa yang tersedia.',
                                default => 'Toko ini belum memiliki produk atau jasa.',
                            };
                        @endphp
                        <div class="text-center py-12 space-y-3">
                            <div class="w-14 h-14 mx-auto text-slate-300">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            </div>
                            <h4 class="text-sm font-bold text-slate-700">{{ $emptyMessage }}</h4>
                            @if ($isOwner && ! $hasSearchOrCategory)
                                <a href="{{ route('seller.products.create', $activeTab === 'service' ? ['type' => 'service'] : []) }}"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    <span>{{ $activeTab === 'service' ? 'Tambah Jasa' : 'Tambah Produk atau Jasa' }}</span>
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 sm:gap-4">
                            @foreach ($products as $product)
                                <x-listing-card :product="$product" :wishlistProductIds="$wishlistProductIds" :bestsellerIds="$bestsellerIds" />
                            @endforeach
                        </div>

                        <div class="pt-4 border-t border-slate-200">
                            {{ $products->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
