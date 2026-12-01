<x-seller-layout title="Kelola Produk Toko">
    <x-slot name="header">
        Daftar Produk Toko
    </x-slot>

    <div class="space-y-6">
        <!-- Notification Alert -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('info'))
            <div class="p-4 bg-sky-50 border-l-4 border-secondary rounded-r-xl text-sky-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('info') }}</span>
            </div>
        @endif

        <!-- Header Actions & Filter Toolbar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm font-heading">Produk & Jasa ({{ $products->total() }})</h3>
                    <p class="text-xs text-slate-500">Kelola informasi harga, ketersediaan, dan status penawaran toko</p>
                </div>
                <a href="{{ route('seller.products.create') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-hover text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Produk / Jasa</span>
                </a>
            </div>

            <!-- Filter & Search Form -->
            <form method="GET" action="{{ route('seller.products.index') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 pt-3 border-t border-slate-100">
                <!-- Search Input -->
                <div class="sm:col-span-2 relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk atau jasa..."
                        class="w-full text-xs border-slate-300 rounded-xl pl-9 focus:ring-primary focus:border-primary shadow-sm" />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Jenis Penawaran -->
                <div>
                    <select name="listing_type" onchange="this.form.submit()" class="w-full text-xs border-slate-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                        <option value="">Semua Penawaran</option>
                        <option value="physical" {{ request('listing_type') === 'physical' ? 'selected' : '' }}>Produk Fisik</option>
                        <option value="service" {{ request('listing_type') === 'service' ? 'selected' : '' }}>Jasa / Layanan</option>
                    </select>
                </div>

                <!-- Kategori Dropdown -->
                <div>
                    <select name="category_id" onchange="this.form.submit()" class="w-full text-xs border-slate-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="w-full text-xs border-slate-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    @if (request()->hasAny(['q', 'listing_type', 'category_id', 'status']))
                        <a href="{{ route('seller.products.index') }}" class="p-2 text-slate-400 hover:text-slate-700 text-xs font-semibold" title="Reset Filter">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Products Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($products->isEmpty())
                <div class="p-12 text-center text-slate-400">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <h4 class="text-sm font-bold text-slate-700">Tidak ada produk ditemukan</h4>
                    <p class="text-xs text-slate-500 mt-1">Coba ubah kata kunci atau filter pencarian Anda, atau tambahkan produk baru.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3.5">Produk</th>
                                <th class="px-6 py-3.5">Kategori</th>
                                <th class="px-6 py-3.5">Harga</th>
                                <th class="px-6 py-3.5">Stok</th>
                                <th class="px-6 py-3.5 text-center">Terjual</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($products as $prod)
                                <tr class="hover:bg-slate-50 transition">
                                    <!-- Foto & Nama Produk -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0">
                                                @if ($prod->primaryImage)
                                                    <img src="{{ $prod->primaryImage->image_path }}" alt="{{ $prod->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <div class="w-full h-full flex items-center justify-center text-slate-400">
                                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="max-w-xs truncate">
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    @if ($prod->isService())
                                                        <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 text-[10px] font-bold">Jasa</span>
                                                    @else
                                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">Produk</span>
                                                    @endif
                                                </div>
                                                <a href="{{ route('products.show', $prod->slug) }}" target="_blank" class="font-bold text-slate-900 hover:text-primary transition truncate block" title="{{ $prod->name }}">
                                                    {{ $prod->name }}
                                                </a>
                                                <span class="text-[10px] text-slate-400 font-mono">ID: #{{ $prod->id }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Kategori -->
                                    <td class="px-6 py-4 font-medium text-slate-600">
                                        {{ $prod->category->name ?? '-' }}
                                    </td>

                                    <!-- Harga -->
                                    <td class="px-6 py-4 font-black text-primary tabular-price">
                                        Rp{{ number_format($prod->price, 0, ',', '.') }}
                                        @if ($prod->isService() && $prod->pricing_unit_short_label)
                                            <span class="text-[10px] font-semibold text-slate-500">/ {{ $prod->pricing_unit_short_label }}</span>
                                        @endif
                                    </td>

                                    <!-- Stok / Ketersediaan -->
                                    <td class="px-6 py-4">
                                        @if ($prod->isService())
                                            <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ ($prod->service_availability ?? 'available') === 'available' ? 'bg-sky-50 text-sky-700' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $prod->service_availability_label }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[11px] font-black tabular-price {{ $prod->stock <= 5 ? ($prod->stock == 0 ? 'bg-rose-500 text-white' : 'bg-amber-100 text-amber-800') : 'bg-slate-100 text-slate-700' }}">
                                                {{ $prod->stock }} unit
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Terjual -->
                                    <td class="px-6 py-4 text-center font-bold text-slate-700 tabular-price">
                                        {{ $prod->order_items_count }}
                                    </td>

                                    <!-- Status (Aktif / Nonaktif Toggle) -->
                                    <td class="px-6 py-4 text-center">
                                        <form method="POST" action="{{ route('seller.products.toggle-status', $prod->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold transition {{ $prod->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}" title="Klik untuk mengubah status produk">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $prod->is_active ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                                                <span>{{ $prod->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                            </button>
                                        </form>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('seller.products.edit', $prod->id) }}" class="min-h-[38px] min-w-[38px] p-2 text-secondary hover:bg-sky-50 rounded-xl transition flex items-center justify-center border border-slate-200" title="Edit Produk" aria-label="Edit Produk">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>

                                            <form method="POST" action="{{ route('seller.products.destroy', $prod->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="min-h-[38px] min-w-[38px] p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition flex items-center justify-center border border-slate-200" title="Hapus Produk" aria-label="Hapus Produk">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="p-4 border-t border-slate-200">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</x-seller-layout>
