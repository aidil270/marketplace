<x-admin-layout title="Kelola Toko">
    <x-slot name="header">
        Kelola Toko & Penjual
    </x-slot>

    <div class="space-y-6" x-data="{
        modalOpen: false,
        activeStoreId: null,
        activeStoreName: '',
        openSuspendModal(id, name) {
            this.activeStoreId = id;
            this.activeStoreName = name;
            this.modalOpen = true;
        },
        rejectModalOpen: false,
        rejectStoreId: null,
        rejectStoreName: '',
        openRejectModal(id, name) {
            this.rejectStoreId = id;
            this.rejectStoreName = name;
            this.rejectModalOpen = true;
        },
        deleteModalOpen: false,
        selectedStore: null,
        restoreModalOpen: false,
        selectedRestoreStore: null,
        forceDeleteModalOpen: false,
        selectedForceDeleteStore: null,
        forceConfirmText: '',
        isSubmitting: false,
        openDeleteModal(store) {
            this.selectedStore = store;
            this.isSubmitting = false;
            this.deleteModalOpen = true;
        },
        openRestoreModal(store) {
            this.selectedRestoreStore = store;
            this.isSubmitting = false;
            this.restoreModalOpen = true;
        },
        openForceDeleteModal(store) {
            this.selectedForceDeleteStore = store;
            this.forceConfirmText = '';
            this.isSubmitting = false;
            this.forceDeleteModalOpen = true;
        }
    }">
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-r-xl text-red-800 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm font-heading">Daftar Toko ({{ $stores->total() }})</h3>
                    <p class="text-xs text-slate-400">Pantau aktivitas merchant, verifikasi permohonan toko baru, tangguhkan atau aktifkan toko</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.stores.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-3 border-t border-slate-100">
                <!-- Search Input -->
                <div class="sm:col-span-6 relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama toko, kota, atau nama pemilik..."
                        class="w-full text-xs border-slate-300 rounded-xl pl-9 focus:ring-secondary focus:border-secondary shadow-xs" />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Verification Filter -->
                <div class="sm:col-span-3">
                    <select name="verification" onchange="this.form.submit()" class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs">
                        <option value="">Semua Verifikasi</option>
                        <option value="pending" {{ request('verification') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="approved" {{ request('verification') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="rejected" {{ request('verification') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="sm:col-span-3 flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs">
                        <option value="">Semua (Belum Dihapus)</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Ditangguhkan</option>
                        <option value="trashed" {{ request('status') === 'trashed' ? 'selected' : '' }}>Terhapus ({{ $trashedCount ?? 0 }})</option>
                    </select>
                    @if (request()->hasAny(['q', 'status', 'verification']))
                        <a href="{{ route('admin.stores.index') }}" class="p-2 text-slate-400 hover:text-slate-700 text-xs font-semibold whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Stores Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($stores->isEmpty())
                <div class="p-12 text-center text-slate-400">
                    <h4 class="text-sm font-bold text-slate-700 font-heading">Tidak ada toko ditemukan</h4>
                    <p class="text-xs text-slate-500 mt-1">Coba sesuaikan kata kunci atau filter status pencarian Anda.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3.5">Toko</th>
                                <th class="px-6 py-3.5">Pemilik</th>
                                <th class="px-6 py-3.5">Kota</th>
                                <th class="px-6 py-3.5 text-center">Produk</th>
                                <th class="px-6 py-3.5 text-center">Pesanan</th>
                                <th class="px-6 py-3.5 text-center">Verifikasi</th>
                                <th class="px-6 py-3.5 text-center">Operasional</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($stores as $s)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center font-bold text-primary">
                                                @if ($s->logo_url)
                                                    <img src="{{ $s->logo_url }}" alt="{{ $s->name }}" class="w-full h-full object-cover">
                                                @else
                                                    {{ strtoupper(substr($s->name, 0, 1)) }}
                                                @endif
                                            </div>
                                            <div>
                                                <a href="{{ route('stores.show', $s->slug) }}" target="_blank" class="font-bold text-slate-900 hover:text-primary transition block">
                                                    {{ $s->name }}
                                                </a>
                                                <span class="text-[10px] text-slate-400 font-mono">/toko/{{ $s->slug }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-slate-800">
                                        {{ $s->user->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">
                                        {{ $s->city }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold text-slate-700">
                                        {{ $s->products_count }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold text-slate-700">
                                        {{ $s->orders_count }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if ($s->verification_status === 'approved')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Disetujui
                                            </span>
                                        @elseif ($s->verification_status === 'rejected')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $s->rejection_reason }}">
                                                Ditolak
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                                                Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if ($s->trashed())
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                Terhapus
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $s->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-600 border border-rose-200' }}">
                                                {{ $s->is_active ? 'Aktif' : 'Ditangguhkan' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                            @if ($s->trashed())
                                                <a href="{{ route('admin.stores.show', $s->id) }}" class="p-1.5 text-slate-500 hover:text-secondary hover:bg-sky-50 rounded-lg transition" title="Lihat Detail">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </a>
                                                <button
                                                    type="button"
                                                    @click="openRestoreModal({{ Js::from([
                                                        'id' => $s->id,
                                                        'name' => $s->name,
                                                        'owner' => $s->user->name ?? '-',
                                                        'verification' => match($s->verification_status) {
                                                            'approved' => 'Disetujui',
                                                            'rejected' => 'Ditolak',
                                                            default => 'Pending',
                                                        },
                                                        'deleted_at' => $s->deleted_at ? $s->deleted_at->translatedFormat('d M Y, H:i') : '-',
                                                        'action' => route('admin.stores.restore', $s->id),
                                                    ]) }})"
                                                    class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition"
                                                >
                                                    Pulihkan Toko
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openForceDeleteModal({{ Js::from([
                                                        'id' => $s->id,
                                                        'name' => $s->name,
                                                        'owner' => $s->user->name ?? '-',
                                                        'products_count' => (int) ($s->physical_products_count ?? 0),
                                                        'services_count' => (int) ($s->service_products_count ?? 0),
                                                        'active_orders' => (int) ($s->active_orders_count ?? 0),
                                                        'historical_orders' => (int) ($s->historical_orders_count ?? 0),
                                                        'action' => route('admin.stores.force-destroy', $s->id),
                                                    ]) }})"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[10px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition"
                                                    title="Hapus Permanen"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    <span>Hapus Permanen</span>
                                                </button>
                                            @else
                                                @if ($s->verification_status === 'pending')
                                                    <form method="POST" action="{{ route('admin.stores.approve', $s->id) }}" onsubmit="return confirm('Setujui verifikasi toko {{ addslashes($s->name) }}?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-600 text-white hover:bg-emerald-700 shadow-xs transition">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button" @click="openRejectModal({{ $s->id }}, '{{ addslashes($s->name) }}')"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                                        Tolak
                                                    </button>
                                                @elseif ($s->verification_status === 'rejected')
                                                    <form method="POST" action="{{ route('admin.stores.approve', $s->id) }}" onsubmit="return confirm('Ubah status menjadi disetujui untuk toko {{ addslashes($s->name) }}?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                @endif

                                                <a href="{{ route('admin.stores.show', $s->id) }}" class="p-1.5 text-slate-500 hover:text-secondary hover:bg-sky-50 rounded-lg transition" title="Lihat Detail">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </a>

                                                @if ($s->is_active)
                                                    <button type="button" @click="openSuspendModal({{ $s->id }}, '{{ addslashes($s->name) }}')"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-bold bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 transition">
                                                        Tangguhkan
                                                    </button>
                                                @else
                                                    <form method="POST" action="{{ route('admin.stores.toggle-status', $s->id) }}" onsubmit="return confirm('Aktifkan kembali toko ini?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition">
                                                            Aktifkan
                                                        </button>
                                                    </form>
                                                @endif

                                                <button
                                                    type="button"
                                                    @click="openDeleteModal({{ Js::from([
                                                        'id' => $s->id,
                                                        'name' => $s->name,
                                                        'owner' => $s->user->name ?? '-',
                                                        'verification' => match($s->verification_status) {
                                                            'approved' => 'Disetujui',
                                                            'rejected' => 'Ditolak',
                                                            default => 'Pending',
                                                        },
                                                        'products_count' => $s->products_count,
                                                        'active_orders_count' => $s->active_orders_count ?? 0,
                                                        'action' => route('admin.stores.destroy', $s->id),
                                                    ]) }})"
                                                    title="Hapus Toko"
                                                    aria-label="Hapus Toko"
                                                    class="p-1.5 rounded-lg text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 transition flex items-center justify-center"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-100">
                    {{ $stores->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Penangguhan Toko -->
        <div 
            x-show="modalOpen" 
            x-cloak 
            x-transition:enter="transition-opacity ease-linear duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto bg-stone-950/60 backdrop-blur-sm flex items-center justify-center p-4"
        >
            <div 
                @click.outside="modalOpen = false" 
                x-show="modalOpen"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150 transform"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                x-data="{ suspending: false }"
                class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-stone-200"
            >
                <h3 class="font-bold text-stone-900 text-sm font-heading">Tangguhkan Toko: <span x-text="activeStoreName" class="text-rose-600"></span></h3>
                <p class="text-xs text-stone-500 leading-relaxed">Toko yang ditangguhkan tidak dapat mengakses area penjual dan seluruh produknya tidak akan tampil di katalog marketplace.</p>

                <form :action="`/admin/toko/${activeStoreId}/toggle-status`" method="POST" @submit="suspending = true" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase mb-1">Alasan Penangguhan (Opsional)</label>
                        <textarea name="suspension_reason" rows="3" placeholder="Contoh: Pelanggaran ketentuan perdagangan, produk tidak sesuai..."
                            class="w-full text-xs border-stone-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                        <button type="button" @click="modalOpen = false" class="min-h-[38px] px-4 py-2 border border-stone-300 rounded-xl text-xs font-bold text-stone-600 hover:bg-stone-50 transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="suspending" class="min-h-[38px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5 disabled:opacity-50">
                            <template x-if="suspending">
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                    <span>Memproses...</span>
                                </span>
                            </template>
                            <template x-if="!suspending">
                                <span>Tangguhkan Toko</span>
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Penolakan Verifikasi Toko -->
        <div 
            x-show="rejectModalOpen" 
            x-cloak 
            x-transition:enter="transition-opacity ease-linear duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto bg-stone-950/60 backdrop-blur-sm flex items-center justify-center p-4"
        >
            <div 
                @click.outside="rejectModalOpen = false" 
                x-show="rejectModalOpen"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150 transform"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                x-data="{ rejecting: false }"
                class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-stone-200"
            >
                <h3 class="font-bold text-stone-900 text-sm font-heading">Tolak Verifikasi Toko: <span x-text="rejectStoreName" class="text-rose-600"></span></h3>
                <p class="text-xs text-stone-500 leading-relaxed">Berikan alasan mengapa permohonan verifikasi toko ini ditolak. Alasan ini akan ditampilkan kepada penjual agar mereka dapat memperbaikinya.</p>

                <form :action="`/admin/toko/${rejectStoreId}/reject`" method="POST" @submit="rejecting = true" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                        <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Nama toko tidak valid, nomor kontak tidak dapat dihubungi, atau lokasi di luar cakupan..."
                            class="w-full text-xs border-stone-300 rounded-xl focus:ring-rose-500 focus:border-rose-500 shadow-sm"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                        <button type="button" @click="rejectModalOpen = false" class="min-h-[38px] px-4 py-2 border border-stone-300 rounded-xl text-xs font-bold text-stone-600 hover:bg-stone-50 transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="rejecting" class="min-h-[38px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5 disabled:opacity-50">
                            <template x-if="rejecting">
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                    <span>Menyimpan...</span>
                                </span>
                            </template>
                            <template x-if="!rejecting">
                                <span>Tolak Verifikasi</span>
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Toko -->
        <div
            x-show="deleteModalOpen"
            x-cloak
            @keydown.escape.window="if (!isSubmitting) deleteModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-store-modal-title"
        >
            <div x-show="deleteModalOpen" @click="if (!isSubmitting) deleteModalOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
            <div x-show="deleteModalOpen" class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="delete-store-modal-title" class="text-base font-extrabold text-slate-900">Hapus Toko?</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Apakah Anda yakin ingin menghapus toko ini? Seluruh produk toko tidak akan tampil lagi pada marketplace. Riwayat pesanan, pembayaran, dan transaksi tetap tersimpan.
                        </p>
                    </div>
                </div>

                <div class="bg-slate-50 rounded-xl border border-slate-200 p-3.5 text-xs space-y-1.5" x-show="selectedStore">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Nama Toko:</span>
                        <span class="font-bold text-slate-900" x-text="selectedStore?.name"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Pemilik Toko:</span>
                        <span class="font-medium text-slate-800" x-text="selectedStore?.owner"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Status Verifikasi:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStore?.verification"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Jumlah Produk:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStore?.products_count"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Pesanan Aktif:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedStore?.active_orders_count"></span>
                    </div>
                </div>

                <form method="POST" :action="selectedStore?.action" @submit="isSubmitting = true" class="flex items-center justify-end gap-2.5 pt-2">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        :disabled="isSubmitting"
                        class="min-h-[40px] px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="isSubmitting"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-60 text-white text-xs font-bold shadow-sm transition"
                    >
                        <span x-text="isSubmitting ? 'Menghapus...' : 'Hapus Toko'"></span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Pulihkan Toko -->
        <div
            x-show="restoreModalOpen"
            x-cloak
            @keydown.escape.window="if (!isSubmitting) restoreModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="restore-store-modal-title"
        >
            <div x-show="restoreModalOpen" @click="if (!isSubmitting) restoreModalOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
            <div x-show="restoreModalOpen" class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 space-y-4">
                <div>
                    <h3 id="restore-store-modal-title" class="text-base font-extrabold text-slate-900">Pulihkan Toko?</h3>
                    <p class="text-xs text-slate-600 mt-1">
                        Toko yang dipulihkan akan kembali ke daftar toko dengan mempertahankan status verifikasi sebelumnya. Jika status verifikasi belum disetujui, toko tetap nonaktif.
                    </p>
                </div>

                <div class="bg-slate-50 rounded-xl border border-slate-200 p-3.5 text-xs space-y-1.5" x-show="selectedRestoreStore">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Nama Toko:</span>
                        <span class="font-bold text-slate-900" x-text="selectedRestoreStore?.name"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Pemilik Toko:</span>
                        <span class="font-medium text-slate-800" x-text="selectedRestoreStore?.owner"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Status Verifikasi:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedRestoreStore?.verification"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tanggal Dihapus:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedRestoreStore?.deleted_at"></span>
                    </div>
                </div>

                <form method="POST" :action="selectedRestoreStore?.action" @submit="isSubmitting = true" class="flex items-center justify-end gap-2.5 pt-2">
                    @csrf
                    @method('PATCH')
                    <button
                        type="button"
                        @click="restoreModalOpen = false"
                        :disabled="isSubmitting"
                        class="min-h-[40px] px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="isSubmitting"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-bold shadow-sm transition"
                    >
                        <span x-text="isSubmitting ? 'Memulihkan...' : 'Pulihkan Toko'"></span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Permanen Toko -->
        <div
            x-show="forceDeleteModalOpen"
            x-cloak
            @keydown.escape.window="if (!isSubmitting) forceDeleteModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="force-delete-store-modal-title"
        >
            <div x-show="forceDeleteModalOpen" @click="if (!isSubmitting) forceDeleteModalOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
            <div x-show="forceDeleteModalOpen" class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </div>
                    <div>
                        <h3 id="force-delete-store-modal-title" class="text-base font-extrabold text-slate-900">Hapus Toko Secara Permanen?</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Toko beserta seluruh produk dan jasa miliknya akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                </div>

                <div class="bg-slate-50 rounded-xl border border-slate-200 p-3.5 text-xs space-y-1.5" x-show="selectedForceDeleteStore">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Nama Toko:</span>
                        <span class="font-bold text-slate-900 text-right" x-text="selectedForceDeleteStore?.name"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Nama Pemilik Toko:</span>
                        <span class="font-medium text-slate-800 text-right" x-text="selectedForceDeleteStore?.owner"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Jumlah Produk yang Akan Dihapus:</span>
                        <span class="font-bold text-rose-700" x-text="(selectedForceDeleteStore?.products_count ?? 0) + ' produk'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Jumlah Jasa yang Akan Dihapus:</span>
                        <span class="font-bold text-rose-700" x-text="(selectedForceDeleteStore?.services_count ?? 0) + ' jasa'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Jumlah Transaksi Aktif:</span>
                        <span class="font-bold text-slate-900" x-text="selectedForceDeleteStore?.active_orders ?? 0"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Riwayat Transaksi Dipertahankan:</span>
                        <span class="font-bold text-slate-900" x-text="selectedForceDeleteStore?.historical_orders ?? 0"></span>
                    </div>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 font-medium">
                    Akun pemilik toko tidak ikut dihapus. Riwayat transaksi yang wajib dipertahankan tetap tersedia.
                </div>

                <form method="POST" :action="selectedForceDeleteStore?.action" @submit="isSubmitting = true" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <div>
                        <label for="force_delete_store_confirm_text" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Ketik <span class="font-mono font-bold text-rose-700">HAPUS</span> untuk konfirmasi:
                        </label>
                        <input
                            id="force_delete_store_confirm_text"
                            type="text"
                            name="confirm_text"
                            x-model="forceConfirmText"
                            autocomplete="off"
                            required
                            placeholder="HAPUS"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 font-mono focus:border-rose-500 focus:ring-2 focus:ring-rose-200 focus:outline-none"
                        />
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="forceDeleteModalOpen = false"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto min-h-[40px] px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmitting || forceConfirmText.trim() !== 'HAPUS'"
                            class="w-full sm:w-auto min-h-[40px] px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-sm transition"
                        >
                            <span x-text="isSubmitting ? 'Menghapus Permanen...' : 'Hapus Permanen'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
