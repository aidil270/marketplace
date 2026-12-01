<x-admin-layout title="Kelola Kategori">
    <x-slot name="header">
        Kelola Kategori Produk &amp; Jasa
    </x-slot>

    <div class="space-y-6" x-data="{
        showCreate: false,
        editCat: null,
        openEdit(cat) {
            this.editCat = { ...cat };
        }
    }">
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <!-- Toolbar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kategori..."
                    class="text-xs border-slate-300 rounded-xl focus:ring-primary focus:border-primary" />
                <select name="listing_type" onchange="this.form.submit()" class="text-xs border-slate-300 rounded-xl focus:ring-primary focus:border-primary">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Jenis</option>
                    <option value="physical" {{ $type === 'physical' ? 'selected' : '' }}>Kategori Produk</option>
                    <option value="service" {{ $type === 'service' ? 'selected' : '' }}>Kategori Jasa</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl">Filter</button>
            </form>

            <button type="button" @click="showCreate = !showCreate"
                class="px-4 py-2.5 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Kategori</span>
            </button>
        </div>

        <!-- Form Tambah Kategori -->
        <div x-show="showCreate" x-cloak class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h3 class="font-bold text-slate-900 text-sm mb-4">Tambah Kategori Baru</h3>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-xs">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Kategori</label>
                    <input type="text" name="name" required class="w-full text-xs border-slate-300 rounded-xl" placeholder="Contoh: Jasa Konsultasi IT" />
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis</label>
                    <select name="listing_type" required class="w-full text-xs border-slate-300 rounded-xl">
                        <option value="physical">Produk Fisik</option>
                        <option value="service">Jasa / Layanan</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 bg-primary hover:bg-primary-hover text-white font-bold rounded-xl">Simpan</button>
                </div>
            </form>
        </div>

        <!-- Tabel Kategori -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">Nama Kategori</th>
                            <th class="px-6 py-3.5">Jenis</th>
                            <th class="px-6 py-3.5 text-center">Jumlah Penawaran</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($categories as $cat)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3.5 font-bold text-slate-900">{{ $cat->name }}</td>
                                <td class="px-6 py-3.5">
                                    @if ($cat->listing_type === 'service')
                                        <span class="px-2 py-0.5 rounded-full bg-sky-100 text-secondary font-bold text-[10px]">Jasa</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px]">Produk</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-center font-semibold text-slate-700">{{ $cat->products_count }}</td>
                                <td class="px-6 py-3.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" @click="openEdit({{ Js::from(['id' => $cat->id, 'name' => $cat->name, 'listing_type' => $cat->listing_type, 'is_active' => $cat->is_active]) }})"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Edit</button>
                                        <form method="POST" action="{{ route('admin.categories.toggle-status', $cat) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg {{ $cat->is_active ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} font-semibold">
                                                {{ $cat->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        @if ($cat->products_count === 0)
                                            <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" onsubmit="return confirm('Hapus kategori ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">
                {{ $categories->links() }}
            </div>
        </div>

        <!-- Modal Edit Kategori -->
        <div x-show="editCat" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl" @click.away="editCat = null">
                <h3 class="font-bold text-slate-900 text-sm">Edit Kategori</h3>
                <template x-if="editCat">
                    <form method="POST" :action="`{{ url('/admin/kategori') }}/${editCat.id}`" class="space-y-4 text-xs">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Kategori</label>
                            <input type="text" name="name" x-model="editCat.name" required class="w-full text-xs border-slate-300 rounded-xl" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jenis</label>
                            <select name="listing_type" x-model="editCat.listing_type" class="w-full text-xs border-slate-300 rounded-xl">
                                <option value="physical">Produk Fisik</option>
                                <option value="service">Jasa / Layanan</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="is_active" value="1" x-model="editCat.is_active" class="rounded border-slate-300 text-primary">
                            <label class="font-semibold text-slate-700">Kategori Aktif</label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editCat = null" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-white font-bold">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-admin-layout>
