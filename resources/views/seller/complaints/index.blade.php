<x-seller-layout title="Komplain Masuk Toko">
    <div class="space-y-6">
        <!-- Notifikasi Flash -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold shadow-sm">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs font-semibold shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Header -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black text-slate-900 font-heading">Komplain Masuk Toko</h1>
                <p class="text-xs text-slate-500 mt-1">Tinjau dan selesaikan keluhan pesanan pembeli dengan itikad baik dan profesional</p>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Perlu Respon</span>
                    <h3 class="text-xl font-extrabold text-amber-600 font-heading mt-0.5">{{ $counts['open'] }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Sudah Ditanggapi</span>
                    <h3 class="text-xl font-extrabold text-secondary font-heading mt-0.5">{{ $counts['responded'] }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-secondary flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Mediasi Admin</span>
                    <h3 class="text-xl font-extrabold text-orange-600 font-heading mt-0.5">{{ $counts['escalated'] }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Tiket Ditutup</span>
                    <h3 class="text-xl font-extrabold text-emerald-600 font-heading mt-0.5">{{ $counts['closed'] }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

        <!-- Filter Status Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
            @php
                $activeStatus = request('status');
                $tabs = [
                    '' => 'Semua Komplain',
                    'open' => 'Perlu Respon Segera',
                    'responded' => 'Sudah Ditanggapi',
                    'escalated' => 'Dalam Mediasi Admin',
                    'resolved' => 'Selesai',
                    'rejected' => 'Ditolak',
                    'cancelled' => 'Dibatalkan Pembeli',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('seller.complaints.index', $key ? ['status' => $key] : []) }}"
                    class="px-3.5 py-2 rounded-xl font-bold whitespace-nowrap transition border {{ ($activeStatus === $key || (!$activeStatus && !$key)) ? 'bg-primary text-white border-primary shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Tabel Komplain Masuk -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3 font-bold">No. Komplain</th>
                            <th class="px-5 py-3 font-bold">Pesanan & Pembeli</th>
                            <th class="px-5 py-3 font-bold">Kategori & Judul</th>
                            <th class="px-5 py-3 font-bold">Status</th>
                            <th class="px-5 py-3 font-bold">Tanggal Masuk</th>
                            <th class="px-5 py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($complaints as $complaint)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-4 font-mono font-bold text-primary">
                                    {{ $complaint->complaint_number }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-mono font-bold text-slate-900 block">{{ $complaint->order->invoice_number }}</span>
                                    <span class="text-[11px] text-slate-500">{{ $complaint->buyer->name }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-block text-[10px] font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded mb-0.5">
                                        {{ $complaint->category_label }}
                                    </span>
                                    <p class="font-bold text-slate-800 truncate max-w-xs">{{ $complaint->subject }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    @switch($complaint->status)
                                        @case('open')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                                Perlu Respon
                                            </span>
                                            @break
                                        @case('responded')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-secondary border border-sky-200 whitespace-nowrap">
                                                Ditanggapi
                                            </span>
                                            @break
                                        @case('escalated')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 whitespace-nowrap">
                                                Mediasi Admin
                                            </span>
                                            @break
                                        @case('resolved')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                                Selesai
                                            </span>
                                            @break
                                        @case('rejected')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                                Ditolak Admin
                                            </span>
                                            @break
                                        @case('cancelled')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">
                                                Dibatalkan
                                            </span>
                                            @break
                                    @endswitch
                                </td>
                                <td class="px-5 py-4 text-slate-500 whitespace-nowrap text-[11px]">
                                    {{ $complaint->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('seller.complaints.show', $complaint->id) }}" class="min-h-[32px] px-3.5 py-1.5 {{ $complaint->isOpen() ? 'bg-amber-500 hover:bg-amber-600 text-white font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }} rounded-xl text-xs transition inline-flex items-center gap-1 shadow-xs">
                                        <span>{{ $complaint->isOpen() ? 'Tanggapi' : 'Detail' }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 mx-auto mb-2 text-slate-300 bg-slate-50 rounded-2xl flex items-center justify-center">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-700">Tidak ada komplain masuk</p>
                                    <span class="text-[11px] text-slate-400">Toko Anda tidak memiliki tiket komplain dengan status filter ini.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($complaints->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $complaints->links() }}
                </div>
            @endif
        </div>
    </div>
</x-seller-layout>
