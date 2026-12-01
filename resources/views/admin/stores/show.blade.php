<x-admin-layout title="Detail Toko">
    <x-slot name="header">
        Detail Toko: {{ $store->name }}
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6" x-data="{ rejectModalOpen: false }">
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center font-black text-2xl text-primary font-heading">
                    @if ($store->logo_url)
                        <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($store->name, 0, 1)) }}
                    @endif
                </div>
                <div>
                    <h2 class="text-lg font-black text-slate-900 font-heading">{{ $store->name }}</h2>
                    <p class="text-xs text-slate-500">{{ $store->city }} &bull; Telepon: {{ $store->phone }}</p>
                    <div class="flex items-center gap-2 mt-1.5">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $store->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            Status Operasional: {{ $store->is_active ? 'Aktif' : 'Ditangguhkan' }}
                        </span>
                        @if ($store->verification_status === 'approved')
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Verifikasi: Disetujui
                            </span>
                        @elseif ($store->verification_status === 'rejected')
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Verifikasi: Ditolak
                            </span>
                        @else
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                                Verifikasi: Menunggu Persetujuan
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @if ($store->verification_status === 'pending')
                    <form method="POST" action="{{ route('admin.stores.approve', $store->id) }}" onsubmit="return confirm('Setujui verifikasi toko ini?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                            Setujui Toko
                        </button>
                    </form>
                    <button type="button" @click="rejectModalOpen = true" class="px-4 py-2 bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 rounded-xl text-xs font-bold transition">
                        Tolak Verifikasi
                    </button>
                @elseif ($store->verification_status === 'rejected')
                    <form method="POST" action="{{ route('admin.stores.approve', $store->id) }}" onsubmit="return confirm('Ubah status verifikasi toko ini menjadi Disetujui?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                            Setujui Toko
                        </button>
                    </form>
                @endif

                <a href="{{ route('stores.show', $store->slug) }}" target="_blank" class="px-4 py-2 border border-slate-300 hover:border-primary text-slate-700 hover:text-primary rounded-xl text-xs font-bold transition">
                    Lihat Toko Publik
                </a>

                <form method="POST" action="{{ route('admin.stores.toggle-status', $store->id) }}" onsubmit="return confirm('Ubah status operasional toko ini?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $store->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' }}">
                        {{ $store->is_active ? 'Tangguhkan Toko' : 'Aktifkan Toko' }}
                    </button>
                </form>
            </div>
        </div>

        @if ($store->verification_status === 'rejected' && $store->rejection_reason)
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-xs text-rose-800">
                <span class="font-bold block mb-1">Alasan Penolakan Verifikasi:</span>
                <p>{{ $store->rejection_reason }}</p>
                @if ($store->verifiedBy)
                    <p class="mt-1 text-[11px] text-rose-600 font-mono">Diverifikasi oleh: {{ $store->verifiedBy->name }} ({{ $store->verified_at?->translatedFormat('d F Y H:i') }})</p>
                @endif
            </div>
        @endif

        @if (!$store->is_active && $store->suspension_reason)
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-xs text-rose-800">
                <span class="font-bold block mb-1">Alasan Penangguhan Toko:</span>
                <p>{{ $store->suspension_reason }}</p>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider border-b border-slate-100 pb-2 font-heading">Informasi Merchant</h4>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pemilik Akun:</span>
                        <span class="font-bold text-slate-800">{{ $store->user->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Email Pemilik:</span>
                        <span class="font-medium text-slate-800">{{ $store->user->email ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Bergabung Sejak:</span>
                        <span class="font-medium text-slate-800">{{ $store->created_at->translatedFormat('d F Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Alamat Toko / Gudang:</span>
                        <span class="font-medium text-slate-800 text-right max-w-xs">{{ $store->address ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider border-b border-slate-100 pb-2 font-heading">Aktivitas Toko</h4>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total Produk Terdaftar:</span>
                        <span class="font-bold text-primary tabular-price">{{ $store->products_count }} produk</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total Transaksi Diterima:</span>
                        <span class="font-bold text-secondary tabular-price">{{ $store->orders_count }} pesanan</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pengaturan Komisi Khusus Toko (Override) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider font-heading">Pengaturan Komisi Toko (Override)</h4>
                    <p class="text-xs text-slate-500 mt-0.5">Atur tarif komisi khusus untuk toko ini jika berbeda dari tarif standar platform.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $store->custom_commission_percent !== null ? 'bg-sky-50 text-secondary border border-sky-200' : 'bg-slate-100 text-slate-600' }}">
                    Tarif Aktif: {{ number_format($store->effective_commission_percent, 1) }}% {{ $store->custom_commission_percent !== null ? '(Khusus Toko)' : '(Default Global)' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.stores.update-commission', $store->id) }}" class="flex flex-col sm:flex-row items-end gap-3 max-w-lg">
                @csrf
                @method('PATCH')
                <div class="w-full sm:flex-1">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        Persentase Komisi (%) <span class="text-slate-400 font-normal">(Kosongkan untuk mengikuti global)</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" min="0" max="50" name="custom_commission_percent"
                            value="{{ old('custom_commission_percent', $store->custom_commission_percent) }}"
                            placeholder="Default global: {{ number_format(\App\Models\PlatformSetting::get('commission_percent', 5.0), 1) }}%"
                            class="w-full text-xs font-bold border-slate-300 rounded-xl pr-9 focus:ring-primary focus:border-primary shadow-sm" />
                        <span class="absolute right-3 top-2 text-xs font-bold text-slate-400">%</span>
                    </div>
                </div>
                <button type="submit" class="px-4 py-2.5 bg-primary hover:bg-primary-hover text-white rounded-xl text-xs font-bold shadow-sm transition whitespace-nowrap">
                    Simpan Komisi
                </button>
            </form>
        </div>

        <div class="flex justify-start">
            <a href="{{ route('admin.stores.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition">
                &larr; Kembali ke Daftar Toko
            </a>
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
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4"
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
                class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-200"
            >
                <h3 class="font-bold text-slate-900 text-sm font-heading">Tolak Verifikasi Toko: <span class="text-rose-600">{{ $store->name }}</span></h3>
                <p class="text-xs text-slate-500 leading-relaxed">Berikan alasan mengapa permohonan verifikasi toko ini ditolak. Alasan ini akan ditampilkan kepada penjual agar mereka dapat memperbaikinya.</p>

                <form action="{{ route('admin.stores.reject', $store->id) }}" method="POST" @submit="rejecting = true" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                        <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Nama toko tidak valid, nomor kontak tidak dapat dihubungi, atau kelengkapan data kurang..."
                            class="w-full text-xs border-slate-300 rounded-xl focus:ring-rose-500 focus:border-rose-500 shadow-sm"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="rejectModalOpen = false" class="min-h-[38px] px-4 py-2 border border-slate-300 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="rejecting" class="min-h-[38px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5 disabled:opacity-50">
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
    </div>
</x-admin-layout>
