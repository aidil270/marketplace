@props(['product', 'wishlistProductIds' => []])

<a href="{{ route('products.show', $product->slug) }}" class="group bg-white rounded-2xl border border-slate-200 hover:border-secondary hover:-translate-y-0.5 hover:shadow-lg transition-all duration-200 flex flex-col justify-between overflow-hidden">
    <!-- Thumbnail -->
    <div class="relative w-full aspect-square bg-slate-50 flex items-center justify-center overflow-hidden border-b border-slate-100">
        @if ($product->primaryImage)
            <img src="{{ $product->primaryImage->image_path }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        @else
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl {{ $product->isService() ? 'bg-sky-50 text-secondary' : 'bg-blue-50 text-primary' }} flex items-center justify-center group-hover:scale-105 transition-transform duration-300">
                @if ($product->isService())
                    <svg class="w-9 h-9 stroke-current" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                @else
                    <svg class="w-9 h-9 stroke-current" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                @endif
            </div>
        @endif

        @if ($product->isService())
            <span class="absolute top-2 left-2 bg-secondary/95 backdrop-blur-sm text-white text-[10px] font-bold px-2 py-0.5 rounded-md shadow-sm z-10">
                Jasa
            </span>
        @else
            <span class="absolute top-2 left-2 bg-primary/90 backdrop-blur-sm text-white text-[10px] font-semibold px-2 py-0.5 rounded-md shadow-sm z-10">
                Official
            </span>
        @endif

        <div class="absolute top-2 right-2 z-10">
            <x-wishlist-button
                :productId="$product->id"
                :inWishlist="in_array($product->id, $wishlistProductIds)"
                buttonClass="w-8 h-8 rounded-full bg-white/90 hover:bg-white text-slate-400 hover:text-rose-500 shadow-sm border border-slate-200 flex items-center justify-center transition"
                svgClass="w-4 h-4" />
        </div>
    </div>

    <!-- Info -->
    <div class="p-3.5 flex flex-col justify-between flex-grow">
        <div>
            <h3 class="text-xs text-slate-800 line-clamp-2 font-semibold group-hover:text-primary transition leading-tight">
                {{ $product->name }}
            </h3>
            <div class="mt-2 text-sm font-extrabold text-primary tabular-price">
                Rp {{ number_format($product->price, 0, ',', '.') }}
                @if ($product->isService() && $product->pricing_unit_short_label)
                    <span class="text-[11px] font-semibold text-slate-500">/ {{ $product->pricing_unit_short_label }}</span>
                @endif
            </div>
            @if ($product->isService() && $product->service_estimate_label)
                <p class="mt-1 text-[11px] text-slate-500">Estimasi: {{ $product->service_estimate_label }}</p>
            @endif
        </div>

        <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <div class="flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-amber-500 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                <span class="font-semibold text-slate-900">{{ $product->average_rating }}</span>
            </div>
            @if ($product->isService())
                <span class="text-[11px] font-medium text-secondary truncate max-w-[110px]">{{ $product->store->name ?? 'Penyedia Jasa' }}</span>
            @else
                <span>Stok {{ $product->stock }}</span>
            @endif
        </div>

        <div class="mt-1 text-xs text-slate-400 truncate flex items-center gap-1">
            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
            <span class="truncate">{{ $product->isService() ? ($product->service_area ?: ($product->store->city ?? 'Online / Indonesia')) : ($product->store->city ?? 'Indonesia') }}</span>
        </div>
    </div>
</a>
