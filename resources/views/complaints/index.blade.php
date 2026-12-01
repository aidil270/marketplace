<x-app-layout title="Komplain & Sengketa Saya">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Notifikasi Flash -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Header Halaman -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <h1 class="text-lg font-black text-slate-900 font-heading">Komplain Pesanan Saya</h1>
                        <p class="text-xs text-slate-500 mt-0.5">Kelola tiket komplain, pantau tanggapan penjual, dan mediasi bersama Admin</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('orders.index') }}" class="min-h-[40px] px-4 py-2 border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    <span>Pesanan Saya</span>
                </a>
            </div>
        </div>

        <!-- Filter Status Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
            @php
                $activeStatus = request('status');
                $tabs = [
                    '' => 'Semua Komplain',
                    'open' => 'Menunggu Respon Penjual',
                    'responded' => 'Ditanggapi Penjual',
                    'escalated' => 'Mediasi Admin',
                    'resolved' => 'Selesai',
                    'rejected' => 'Ditolak',
                    'cancelled' => 'Dibatalkan',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('complaints.index', $key ? ['status' => $key] : []) }}"
                    class="px-3.5 py-2 rounded-xl font-bold whitespace-nowrap transition border {{ ($activeStatus === $key || (!$activeStatus && !$key)) ? 'bg-primary text-white border-primary shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Daftar Komplain -->
        <div class="space-y-4">
            @forelse ($complaints as $complaint)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-primary/40 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-3">
                            <span class="font-mono font-bold text-xs text-primary bg-primary/10 px-2.5 py-1 rounded-lg">
                                {{ $complaint->complaint_number }}
                            </span>
                            <span class="text-xs text-slate-400">&bull;</span>
                            <span class="text-xs text-slate-500">
                                Pesanan: <a href="{{ route('orders.show', $complaint->order->id) }}" class="font-bold text-slate-800 hover:text-primary transition font-mono">{{ $complaint->order->invoice_number }}</a>
                            </span>
                            <span class="text-xs text-slate-400">&bull;</span>
                            <span class="text-xs text-slate-500">
                                Toko: <span class="font-bold text-slate-800">{{ $complaint->store->name ?? '-' }}</span>
                            </span>
                        </div>

                        <!-- Status Badge -->
                        <div>
                            @switch($complaint->status)
                                @case('open')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Menunggu Respon Penjual
                                    </span>
                                    @break
                                @case('responded')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-secondary border border-sky-200">
                                        Ditanggapi Penjual
                                    </span>
                                    @break
                                @case('escalated')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                        Mediasi Admin
                                    </span>
                                    @break
                                @case('resolved')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Selesai
                                    </span>
                                    @break
                                @case('rejected')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Ditolak Admin
                                    </span>
                                    @break
                                @case('cancelled')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Dibatalkan
                                    </span>
                                    @break
                            @endswitch
                        </div>
                    </div>

                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="inline-block text-[11px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded mb-1">
                                {{ $complaint->category_label }}
                            </span>
                            <h3 class="text-sm font-bold text-slate-900 font-heading">
                                {{ $complaint->subject }}
                            </h3>
                            <p class="text-xs text-slate-600 line-clamp-2 mt-1 leading-relaxed">
                                {{ $complaint->description }}
                            </p>
                        </div>

                        <div class="sm:text-right shrink-0">
                            <span class="text-[11px] text-slate-400 block">Diajukan pada:</span>
                            <span class="text-xs text-slate-700 font-medium">{{ $complaint->created_at->translatedFormat('d M Y, H:i') }}</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <div class="text-slate-500 text-[11px]">
                            @if ($complaint->evidences->count() > 0)
                                <span class="inline-flex items-center gap-1 text-slate-600">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                    {{ $complaint->evidences->count() }} Berkas Bukti
                                </span>
                            @endif
                        </div>

                        <a href="{{ route('complaints.show', $complaint->id) }}" class="min-h-[36px] px-4 py-1.5 bg-primary/10 hover:bg-primary text-primary hover:text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                            <span>Lihat Detail Tiket</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-400 shadow-sm">
                    <div class="w-14 h-14 mx-auto mb-3 text-slate-300 bg-slate-50 rounded-2xl flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-700 font-heading">Tidak ada tiket komplain</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $activeStatus ? 'Tidak ada tiket dengan status filter tersebut.' : 'Anda belum pernah mengajukan komplain pesanan.' }}
                    </p>
                </div>
            @endforelse

            <div class="pt-4">
                {{ $complaints->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
