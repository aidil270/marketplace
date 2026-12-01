<x-admin-layout title="Kelola Pengguna">
    <x-slot name="header">
        Kelola Pengguna Sistem
    </x-slot>

    <div class="space-y-6" x-data="adminUserManagement()">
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
        <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-gray-900 text-sm">Daftar Pengguna ({{ $users->total() }})</h3>
                    <p class="text-xs text-gray-400">Kelola status aktif/nonaktif dan detail pengguna marketplace</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-3 border-t border-gray-100">
                <!-- Search Input -->
                <div class="sm:col-span-2 relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau telepon..."
                        class="w-full text-xs border-gray-300 rounded-xl pl-9 focus:ring-primary focus:border-primary shadow-sm" />
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Role Filter -->
                <div>
                    <select name="role" onchange="this.form.submit()" class="w-full text-xs border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                        <option value="">Semua Role</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->slug }}" {{ request('role') === $r->slug ? 'selected' : '' }}>
                                {{ $r->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="w-full text-xs border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                        <option value="">Semua (Belum Dihapus)</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        <option value="trashed" {{ request('status') === 'trashed' ? 'selected' : '' }}>Terhapus ({{ $trashedCount ?? 0 }})</option>
                    </select>
                    @if (request()->hasAny(['q', 'role', 'status']))
                        <a href="{{ route('admin.users.index') }}" class="p-2 text-gray-400 hover:text-gray-700 text-xs font-semibold">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            @if ($users->isEmpty())
                <div class="p-12 text-center text-gray-400">
                    <h4 class="text-sm font-bold text-gray-700">Tidak ada pengguna ditemukan</h4>
                    <p class="text-xs text-gray-500 mt-1">Coba sesuaikan kata kunci atau filter pencarian Anda.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] tracking-wider border-b border-gray-100">
                            <tr>
                                <th class="px-6 py-3.5">Pengguna</th>
                                <th class="px-6 py-3.5">Role</th>
                                <th class="px-6 py-3.5">Toko (Seller)</th>
                                <th class="px-6 py-3.5 text-center">Pesanan</th>
                                <th class="px-6 py-3.5">{{ request('status') === 'trashed' ? 'Tanggal Penghapusan' : 'Terdaftar' }}</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($users as $u)
                                <tr class="hover:bg-gray-50/70 transition">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($u->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <span class="font-bold text-gray-900 block">{{ $u->name }}</span>
                                                <span class="text-[11px] text-gray-400">{{ $u->email }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        @switch($u->role?->slug)
                                            @case('admin')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700">Admin</span>
                                                @break
                                            @case('seller')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-secondary">Seller</span>
                                                @break
                                            @default
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700">Pembeli</span>
                                        @endswitch
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        {{ $u->store ? $u->store->name : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold text-gray-700">
                                        {{ $u->orders_count }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-500 text-[11px]">
                                        @if (request('status') === 'trashed')
                                            {{ $u->deleted_at ? $u->deleted_at->translatedFormat('d M Y, H:i') : '-' }}
                                        @else
                                            {{ $u->created_at->translatedFormat('d M Y') }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if ($u->trashed())
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                                Terhapus
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-50 text-primary' : 'bg-red-50 text-red-600' }}">
                                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.users.show', $u->id) }}" class="min-h-[38px] min-w-[38px] p-2 text-stone-500 hover:text-secondary hover:bg-teal-50 rounded-xl transition flex items-center justify-center border border-stone-200" title="Lihat Detail" aria-label="Lihat Detail">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </a>

                                            @if ($u->trashed())
                                                <button
                                                    type="button"
                                                    @click="openRestoreModal({{ Js::from([
                                                        'id' => $u->id,
                                                        'name' => $u->name,
                                                        'email' => $u->email,
                                                        'role' => $u->role?->name ?? 'Pembeli',
                                                        'deleted_at' => $u->deleted_at ? $u->deleted_at->translatedFormat('d M Y, H:i') : '-',
                                                        'action' => route('admin.users.restore', $u->id),
                                                    ]) }})"
                                                    class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center justify-center border bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border-emerald-200"
                                                >
                                                    Pulihkan Akun
                                                </button>
                                            @elseif ($u->id !== auth()->id())
                                                <form method="POST" action="{{ route('admin.users.toggle-status', $u->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status akun pengguna ini?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center justify-center border {{ $u->is_active ? 'bg-rose-50 text-rose-600 hover:bg-rose-100 border-rose-200' : 'bg-teal-50 text-secondary hover:bg-teal-100 border-teal-200' }}">
                                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                @if (! $u->isAdmin())
                                                    <button
                                                        type="button"
                                                        @click="openDeleteModal({{ Js::from([
                                                            'id' => $u->id,
                                                            'name' => $u->name,
                                                            'email' => $u->email,
                                                            'role' => $u->role?->name ?? 'Pembeli',
                                                            'status' => $u->is_active ? 'Aktif' : 'Nonaktif',
                                                            'action' => route('admin.users.destroy', $u->id),
                                                        ]) }})"
                                                        title="Hapus Akun"
                                                        aria-label="Hapus Akun"
                                                        class="min-h-[38px] min-w-[38px] p-2 rounded-xl text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 transition flex items-center justify-center"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Konfirmasi Hapus Akun -->
        <div
            x-show="deleteModalOpen"
            x-cloak
            @keydown.escape.window="if (!isSubmitting) deleteModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-user-modal-title"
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
                        <h3 id="delete-user-modal-title" class="text-base font-extrabold text-slate-900">Hapus akun pengguna?</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Apakah Anda yakin ingin menghapus akun pengguna ini? Pengguna tidak akan dapat login kembali setelah akun dihapus.
                        </p>
                    </div>
                </div>

                <div class="bg-slate-50 rounded-xl border border-slate-200 p-3.5 text-xs space-y-1.5" x-show="selectedUser">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Nama Pengguna:</span>
                        <span class="font-bold text-slate-900" x-text="selectedUser?.name"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Email:</span>
                        <span class="font-medium text-slate-800" x-text="selectedUser?.email"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Role:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedUser?.role"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Status Akun:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedUser?.status"></span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-medium">
                    Riwayat pesanan, pembayaran, dan transaksi pengguna tetap tersimpan.
                </div>

                <form method="POST" :action="selectedUser?.action" @submit="isSubmitting = true" class="flex items-center justify-end gap-2.5 pt-2">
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
                        <span x-text="isSubmitting ? 'Menghapus...' : 'Hapus Akun'"></span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Pulihkan Akun -->
        <div
            x-show="restoreModalOpen"
            x-cloak
            @keydown.escape.window="if (!isSubmitting) restoreModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="restore-user-modal-title"
        >
            <div x-show="restoreModalOpen" @click="if (!isSubmitting) restoreModalOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
            <div x-show="restoreModalOpen" class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 space-y-4">
                <div>
                    <h3 id="restore-user-modal-title" class="text-base font-extrabold text-slate-900">Pulihkan akun pengguna?</h3>
                    <p class="text-xs text-slate-600 mt-1">
                        Akun yang dipulihkan dapat kembali masuk menggunakan kredensialnya. Toko penjual tetap nonaktif hingga diaktifkan secara terpisah.
                    </p>
                </div>

                <div class="bg-slate-50 rounded-xl border border-slate-200 p-3.5 text-xs space-y-1.5" x-show="selectedRestoreUser">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Nama Pengguna:</span>
                        <span class="font-bold text-slate-900" x-text="selectedRestoreUser?.name"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Email:</span>
                        <span class="font-medium text-slate-800" x-text="selectedRestoreUser?.email"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Role:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedRestoreUser?.role"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tanggal Dihapus:</span>
                        <span class="font-semibold text-slate-800" x-text="selectedRestoreUser?.deleted_at"></span>
                    </div>
                </div>

                <form method="POST" :action="selectedRestoreUser?.action" @submit="isSubmitting = true" class="flex items-center justify-end gap-2.5 pt-2">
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
                        <span x-text="isSubmitting ? 'Memulihkan...' : 'Pulihkan Akun'"></span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function adminUserManagement() {
            return {
                deleteModalOpen: false,
                restoreModalOpen: false,
                selectedUser: null,
                selectedRestoreUser: null,
                isSubmitting: false,

                openDeleteModal(user) {
                    this.selectedUser = user;
                    this.isSubmitting = false;
                    this.deleteModalOpen = true;
                },

                openRestoreModal(user) {
                    this.selectedRestoreUser = user;
                    this.isSubmitting = false;
                    this.restoreModalOpen = true;
                }
            };
        }
    </script>
    @endpush
</x-admin-layout>
