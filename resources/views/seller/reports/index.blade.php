<x-seller-layout title="Laporan Penjualan Toko">
    <x-slot name="header">
        Laporan Penjualan Toko
    </x-slot>

    <div class="space-y-6">
        <!-- 1. Toolbar Filter Tanggal & Tombol Unduh CSV -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm font-heading">Filter Periode Laporan Penjualan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Rentang waktu dihitung berdasarkan zona waktu Indonesia Barat (WIB, Asia/Jakarta). Maksimal rentang 1 tahun.</p>
                </div>
                <div>
                    <a href="{{ route('seller.reports.export-csv', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm hover:shadow hover:-translate-y-0.5 active:translate-y-0 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh CSV (Excel Ready)</span>
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('seller.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Dari Tanggal (Mulai)</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" required
                        class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs py-2" />
                </div>

                <div class="sm:col-span-5">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Sampai Tanggal (Selesai)</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" required
                        class="w-full text-xs border-slate-300 rounded-xl focus:ring-secondary focus:border-secondary shadow-xs py-2" />
                </div>

                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 bg-primary hover:bg-[#172554] text-white text-xs font-bold rounded-xl shadow-sm hover:shadow hover:-translate-y-0.5 active:translate-y-0 transition">
                        Terapkan
                    </button>
                    @if (request()->hasAny(['start_date', 'end_date']))
                        <a href="{{ route('seller.reports.index') }}" class="py-2.5 px-3 border border-slate-300 hover:bg-slate-50 text-slate-600 text-xs font-bold rounded-xl transition" title="Reset Default (30 Hari)">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 2. Ringkasan 5 KPI Finansial -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Jumlah Pesanan -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs text-slate-500 font-medium block">Total Pesanan</span>
                <span class="text-xl font-extrabold text-slate-900 font-heading block mt-1 tabular-price">{{ number_format($totalOrdersCount) }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Status valid selesai/proses</span>
            </div>

            <!-- Produk Terjual -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs text-slate-500 font-medium block">Produk Terjual</span>
                <span class="text-xl font-extrabold text-slate-900 font-heading block mt-1 tabular-price">{{ number_format($totalItemsSold) }} <span class="text-xs text-slate-500 font-normal">pcs</span></span>
                <span class="text-[11px] text-slate-400 mt-1 block">Akumulasi kuantitas barang</span>
            </div>

            <!-- Omzet Kotor -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs text-slate-500 font-medium block">Omzet Kotor (Subtotal)</span>
                <span class="text-base sm:text-lg font-extrabold text-slate-900 font-heading block mt-1 tabular-price">Rp{{ number_format($grossRevenue, 0, ',', '.') }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Sebelum potongan komisi</span>
            </div>

            <!-- Komisi Marketplace -->
            <div class="bg-white p-5 rounded-2xl border border-rose-100 bg-gradient-to-br from-white to-rose-50/20 shadow-sm">
                <span class="text-xs text-rose-700 font-bold block">Komisi Marketplace</span>
                <span class="text-base sm:text-lg font-extrabold text-rose-600 font-heading block mt-1 tabular-price">-Rp{{ number_format($totalCommission, 0, ',', '.') }}</span>
                <span class="text-[11px] text-rose-600 mt-1 block font-medium">Potongan platform</span>
            </div>

            <!-- Pendapatan Bersih Penjual -->
            <div class="bg-white p-5 rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/20 shadow-sm">
                <span class="text-xs text-emerald-800 font-bold block">Pendapatan Bersih</span>
                <span class="text-base sm:text-lg font-extrabold text-emerald-600 font-heading block mt-1 tabular-price">Rp{{ number_format($netIncome, 0, ',', '.') }}</span>
                <span class="text-[11px] text-emerald-700 mt-1 block font-medium">Hak bersih toko</span>
            </div>
        </div>

        <!-- 3. Tabel Penjualan Per Hari & Tabel Produk Terlaris -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Penjualan Per Hari (7 Kolom) -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-6 py-4 border-b border-slate-100">
                        <h4 class="font-bold text-slate-900 text-sm font-heading">Penjualan Harian (WIB)</h4>
                        <p class="text-xs text-slate-400">Pengelompokan transaksi berdasarkan tanggal waktu Indonesia Barat</p>
                    </div>

                    @if ($dailySales->isEmpty())
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Belum ada aktivitas penjualan pada rentang tanggal ini.
                        </div>
                    @else
                        <div class="overflow-x-auto max-h-96">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-100 sticky top-0">
                                    <tr>
                                        <th class="px-5 py-3">Tanggal</th>
                                        <th class="px-5 py-3 text-center">Pesanan</th>
                                        <th class="px-5 py-3 text-right">Omzet Kotor</th>
                                        <th class="px-5 py-3 text-right">Komisi</th>
                                        <th class="px-5 py-3 text-right">Bersih</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium">
                                    @foreach ($dailySales as $day)
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="px-5 py-3 text-slate-900 font-semibold">
                                                {{ \Carbon\Carbon::parse($day->order_date)->translatedFormat('d M Y') }}
                                            </td>
                                            <td class="px-5 py-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 font-bold text-slate-700">
                                                    {{ $day->orders_count }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right text-slate-800 tabular-price">
                                                Rp{{ number_format($day->gross_revenue, 0, ',', '.') }}
                                            </td>
                                            <td class="px-5 py-3 text-right text-rose-600 font-medium tabular-price">
                                                -Rp{{ number_format($day->total_commission, 0, ',', '.') }}
                                            </td>
                                            <td class="px-5 py-3 text-right text-emerald-600 font-bold tabular-price">
                                                Rp{{ number_format($day->net_income, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Produk Terlaris (5 Kolom) -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-6 py-4 border-b border-slate-100">
                        <h4 class="font-bold text-slate-900 text-sm font-heading">Produk Terlaris</h4>
                        <p class="text-xs text-slate-400">Peringkat produk berdasarkan jumlah item terjual</p>
                    </div>

                    @if ($topProducts->isEmpty())
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Belum ada produk yang terjual pada periode ini.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 text-xs max-h-96 overflow-y-auto">
                            @foreach ($topProducts as $idx => $tp)
                                <div class="p-4 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0">
                                            {{ $idx + 1 }}
                                        </span>
                                        <div class="truncate">
                                            <h5 class="font-bold text-slate-900 truncate">{{ $tp->product_name }}</h5>
                                            <span class="text-[11px] text-slate-400 tabular-price">Total omzet: Rp{{ number_format($tp->total_revenue, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-xl bg-sky-50 text-secondary font-bold text-xs shrink-0 border border-sky-100">
                                        {{ number_format($tp->total_qty) }} pcs
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 4. Daftar Rincian Pesanan Transaksi -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden space-y-3">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h4 class="font-bold text-slate-900 text-sm font-heading">Rincian Transaksi Pesanan</h4>
                    <p class="text-xs text-slate-400">Daftar seluruh transaksi yang masuk dalam periode laporan yang dipilih</p>
                </div>
            </div>

            @if ($orders->isEmpty())
                <div class="p-12 text-center text-slate-400 text-xs">
                    Tidak ada transaksi pesanan yang sesuai dengan periode yang dipilih.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-3.5">Invoice</th>
                                <th class="px-6 py-3.5">Waktu (WIB)</th>
                                <th class="px-6 py-3.5">Pembeli</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-center">Item</th>
                                <th class="px-6 py-3.5 text-right">Omzet Kotor</th>
                                <th class="px-6 py-3.5 text-center">Rate</th>
                                <th class="px-6 py-3.5 text-right">Komisi Platform</th>
                                <th class="px-6 py-3.5 text-right">Bersih Penjual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach ($orders as $ord)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                        <a href="{{ route('seller.orders.show', $ord->invoice_number) }}" class="text-secondary hover:underline">
                                            {{ $ord->invoice_number }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-[11px]">
                                        {{ \Carbon\Carbon::parse($ord->created_at)->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-800">
                                        {{ $ord->user->name ?? 'Pembeli' }}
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
                                    <td class="px-6 py-4 text-center text-slate-600">
                                        {{ $ord->items->sum('quantity') }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-slate-900 font-semibold tabular-price">
                                        Rp{{ number_format($ord->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if ((float) $ord->commission_percent == 0.0 && (float) $ord->commission_amount == 0.0)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600" title="Pesanan dibuat sebelum fitur komisi">
                                                0% (Lama)
                                            </span>
                                        @else
                                            <span class="font-bold text-slate-700">
                                                {{ number_format($ord->commission_percent, 1) }}%
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right font-medium text-rose-600 tabular-price">
                                        @if ((float) $ord->commission_percent == 0.0 && (float) $ord->commission_amount == 0.0)
                                            <span class="text-[11px] text-slate-400">Rp0 (sebelum fitur komisi)</span>
                                        @else
                                            -Rp{{ number_format($ord->commission_amount, 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right font-bold text-emerald-600 tabular-price">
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
</x-seller-layout>
