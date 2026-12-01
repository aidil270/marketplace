<x-admin-layout title="Mediasi Komplain & Sengketa">
    <div class="space-y-6">
        <!-- Flash Alert -->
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
                <h1 class="text-xl font-black text-slate-900 font-heading">Mediasi Komplain & Sengketa Marketplace</h1>
                <p class="text-xs text-slate-500 mt-1">Pusat penengah konflik transaksi antara pembeli dan penjual secara adil, objektif, dan transparan</p>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Total Komplain</span>
                <h3 class="text-xl font-extrabold text-slate-900 font-heading mt-0.5">{{ $counts['total'] }}</h3>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-orange-200 bg-orange-50/20 shadow-sm">
                <span class="text-[11px] font-bold text-orange-600 uppercase tracking-wide">Butuh Mediasi Admin</span>
                <h3 class="text-xl font-extrabold text-orange-600 font-heading mt-0.5">{{ $counts['escalated'] }}</h3>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Proses Negosiasi</span>
                <h3 class="text-xl font-extrabold text-secondary font-heading mt-0.5">{{ $counts['open_or_responded'] }}</h3>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Diselesaikan</span>
                <h3 class="text-xl font-extrabold text-emerald-600 font-heading mt-0.5">{{ $counts['resolved'] }}</h3>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Ditolak</span>
                <h3 class="text-xl font-extrabold text-rose-600 font-heading mt-0.5">{{ $counts['rejected'] }}</h3>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <form action="{{ route('admin.complaints.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                <!-- Search Input -->
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. Komplain, Invoice, Pembeli, atau Toko..." class="w-full text-xs rounded-xl border-slate-200 focus:border-primary focus:ring focus:ring-primary/20">
                </div>

                <!-- Status Filter -->
                <div>
                    <select name="status" class="w-full text-xs rounded-xl border-slate-200 focus:border-primary focus:ring focus:ring-primary/20">
                        <option value="">Semua Status</option>
                        <option value="escalated" {{ request('status') === 'escalated' ? 'selected' : '' }}>Butuh Mediasi Admin (Eskalasi)</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Menunggu Respon Penjual</option>
                        <option value="responded" {{ request('status') === 'responded' ? 'selected' : '' }}>Ditanggapi Penjual</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Selesai</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full min-h-[38px] px-4 py-2 bg-primary hover:bg-[#172554] text-white font-bold rounded-xl transition text-center shadow-xs">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'status', 'category']))
                        <a href="{{ route('admin.complaints.index') }}" class="min-h-[38px] px-3 py-2 border border-slate-300 text-slate-600 hover:bg-slate-50 font-bold rounded-xl transition text-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Komplain Keseluruhan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3 font-bold">No. Komplain</th>
                            <th class="px-5 py-3 font-bold">Pesanan & Toko</th>
                            <th class="px-5 py-3 font-bold">Pembeli</th>
                            <th class="px-5 py-3 font-bold">Kategori Masalah</th>
                            <th class="px-5 py-3 font-bold">Status</th>
                            <th class="px-5 py-3 font-bold">Tanggal</th>
                            <th class="px-5 py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($complaints as $complaint)
                            <tr class="hover:bg-slate-50 transition {{ $complaint->isEscalated() ? 'bg-orange-50/20' : '' }}">
                                <td class="px-5 py-4 font-mono font-bold text-primary">
                                    {{ $complaint->complaint_number }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-mono font-bold text-slate-900 block">{{ $complaint->order->invoice_number }}</span>
                                    <span class="text-[11px] text-slate-500">Toko: {{ $complaint->store->name ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-bold text-slate-800 block">{{ $complaint->buyer->name }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $complaint->buyer->email }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-block text-[10px] font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded mb-0.5">
                                        {{ $complaint->category_label }}
                                    </span>
                                    <p class="font-medium text-slate-700 truncate max-w-xs">{{ $complaint->subject }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    @switch($complaint->status)
                                        @case('open')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                                Menunggu Penjual
                                            </span>
                                            @break
                                        @case('responded')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-secondary border border-sky-200 whitespace-nowrap">
                                                Ditanggapi Penjual
                                            </span>
                                            @break
                                        @case('escalated')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 whitespace-nowrap animate-pulse">
                                                Butuh Mediasi Admin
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
                                    <a href="{{ route('admin.complaints.show', $complaint->id) }}" class="min-h-[32px] px-3.5 py-1.5 {{ $complaint->isEscalated() ? 'bg-orange-600 hover:bg-orange-700 text-white font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }} rounded-xl text-xs transition inline-flex items-center gap-1 shadow-xs">
                                        <span>{{ $complaint->isEscalated() ? 'Beri Keputusan' : 'Detail' }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 mx-auto mb-2 text-slate-300 bg-slate-50 rounded-2xl flex items-center justify-center">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-700">Tidak ada tiket komplain ditemukan</p>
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
</x-admin-layout>
