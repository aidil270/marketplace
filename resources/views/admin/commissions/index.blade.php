<x-admin-layout title="Komisi Marketplace">
    <x-slot name="header">
        Pengelolaan Komisi Marketplace
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs font-semibold space-y-1">
                @foreach ($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <!-- 1. Form Pengaturan Komisi Global Platform -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm font-heading">Persentase Komisi Global Platform</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Tarif potongan komisi standar yang berlaku untuk seluruh toko mitra kecuali toko yang memiliki tarif khusus (override).</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-black rounded-xl">
                        Tarif Aktif Saat Ini: {{ number_format($globalCommission, 1) }}%
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.commissions.update-global') }}" class="mt-4 flex flex-col sm:flex-row items-end gap-3 max-w-xl">
                @csrf
                @method('PUT')
                <div class="w-full sm:flex-1">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        Ubah Persentase Komisi (%) <span class="text-rose-500">* (0 - 50%)</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" min="0" max="50" name="commission_percent" value="{{ old('commission_percent', $globalCommission) }}" required
                            class="w-full text-xs font-bold border-slate-300 rounded-xl pr-9 focus:ring-secondary focus:border-secondary shadow-xs" placeholder="Contoh: 5.0" />
                        <span class="absolute right-3 top-2 text-xs font-bold text-slate-400">%</span>
                    </div>
                </div>

                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-primary hover:bg-[#172554] text-white rounded-xl text-xs font-bold shadow-sm hover:shadow hover:-translate-y-0.5 active:translate-y-0 transition whitespace-nowrap">
                    Simpan Pengaturan
                </button>
            </form>
        </div>

        <!-- 2. Ringkasan Metrik Finansial Komisi (4 KPI) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Transaksi -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs text-slate-500 font-medium block">Total Transaksi Selesai/Diproses</span>
                <span class="text-xl font-black text-slate-900 font-heading block mt-1 tabular-price">{{ number_format($totalOrdersCount) }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Pesanan berstatus valid</span>
            </div>

            <!-- Total GMV -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs text-slate-500 font-medium block">Nilai Transaksi Produk (GMV)</span>
                <span class="text-base sm:text-lg font-black text-slate-900 font-heading block mt-1 tabular-price">Rp{{ number_format($totalGmv, 0, ',', '.') }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Akumulasi subtotal pesanan</span>
            </div>

            <!-- Total Komisi Platform -->
            <div class="bg-white p-5 rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/30 shadow-sm">
                <span class="text-xs text-emerald-800 font-bold block">Komisi Marketplace Diterima</span>
                <span class="text-base sm:text-lg font-black text-primary font-heading block mt-1 tabular-price">Rp{{ number_format($totalCommission, 0, ',', '.') }}</span>
                <span class="text-[11px] text-emerald-600 mt-1 block font-medium">Pendapatan operasional platform</span>
            </div>

            <!-- Total Diteruskan ke Penjual -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs text-slate-500 font-medium block">Diteruskan ke Penjual (Net)</span>
                <span class="text-base sm:text-lg font-black text-secondary font-heading block mt-1 tabular-price">Rp{{ number_format($totalSellerNet, 0, ',', '.') }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Hak pendapatan bersih penjual</span>
            </div>
        </div>

        <!-- 3. Filter & Pencarian Riwayat Komisi -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h4 class="font-bold text-slate-900 text-sm font-heading">Riwayat Komisi Transaksi</h4>
                    <p class="text-xs text-slate-400">Rincian pemotongan komisi dari pesanan yang sedang diproses, dikirim, atau selesai</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.commissions.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-3 border-t border-slate-100">
                <!-- Search Invoice/Toko -->
                <div class="sm:col-span-4 relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari invoice atau nama toko..."
                        class="w-full text-xs border-slate-300 rounded-xl pl-9 focus:ring-secondary focus:border-secondary shadow-xs" />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Filter Toko -->
                <div class="sm:col-span-3">
                    <select name="store_id" class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs">
                        <option value="">Semua Toko Mitra</option>
                        @foreach ($stores as $st)
                            <option value="{{ $st->id }}" {{ request('store_id') == $st->id ? 'selected' : '' }}>
                                {{ $st->name }} {{ $st->custom_commission_percent !== null ? "({$st->custom_commission_percent}%)" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tanggal Mulai -->
                <div class="sm:col-span-2">
                    <input type="date" name="start_date" value="{{ request('start_date') }}" placeholder="Dari Tanggal"
                        class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs" />
                </div>

                <!-- Tanggal Selesai -->
                <div class="sm:col-span-2">
                    <input type="date" name="end_date" value="{{ request('end_date') }}" placeholder="Sampai Tanggal"
                        class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs" />
                </div>

                <!-- Action Button -->
                <div class="sm:col-span-1 flex items-center gap-1">
                    <button type="submit" class="w-full py-2 bg-secondary text-white rounded-xl text-xs font-bold hover:bg-[#0284C7] transition shadow-xs">
                        Filter
                    </button>
                    @if (request()->hasAny(['q', 'store_id', 'start_date', 'end_date']))
                        <a href="{{ route('admin.commissions.index') }}" class="p-2 text-slate-400 hover:text-slate-700 text-xs font-bold" title="Reset Filter">
                            &times;
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 4. Tabel Daftar Komisi Pesanan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($orders->isEmpty())
                <div class="p-12 text-center text-slate-400">
                    <h4 class="text-sm font-bold text-slate-700 font-heading">Belum ada transaksi komisi</h4>
                    <p class="text-xs text-slate-500 mt-1">Transaksi berstatus processing, shipped, atau completed akan tercatat di sini secara otomatis.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3.5">Invoice</th>
                                <th class="px-6 py-3.5">Toko</th>
                                <th class="px-6 py-3.5">Tanggal</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-right">Subtotal Produk</th>
                                <th class="px-6 py-3.5 text-center">Rate</th>
                                <th class="px-6 py-3.5 text-right">Komisi Platform</th>
                                <th class="px-6 py-3.5 text-right">Bersih Penjual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($orders as $ord)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                        {{ $ord->invoice_number }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.stores.show', $ord->store_id) }}" class="font-bold text-slate-900 hover:text-primary transition">
                                            {{ $ord->store->name ?? '-' }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">
                                        {{ $ord->created_at->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if ($ord->status === 'completed')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai</span>
                                        @elseif ($ord->status === 'shipped')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Dikirim</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Diproses</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right font-medium text-slate-700 tabular-price">
                                        Rp{{ number_format($ord->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold text-slate-600">
                                        {{ number_format($ord->commission_percent, 1) }}%
                                    </td>
                                    <td class="px-6 py-4 text-right font-bold text-primary tabular-price">
                                        Rp{{ number_format($ord->commission_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-bold text-secondary tabular-price">
                                        Rp{{ number_format($ord->seller_net, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-100">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
