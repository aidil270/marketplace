<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerReportController extends Controller
{
    /**
     * Status pesanan yang valid untuk laporan penjualan.
     */
    protected array $validStatuses = ['processing', 'shipped', 'completed'];

    /**
     * Tampilkan halaman utama Laporan Penjualan Penjual.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $store = $user?->store;

        if (! $store) {
            abort(403, 'Anda belum memiliki toko terdaftar.');
        }

        [$startDate, $endDate, $startUtc, $endUtc] = $this->resolveDateRange($request);

        // Base Query Order Toko (Hanya status processing, shipped, completed)
        $ordersQuery = Order::where('store_id', $store->id)
            ->whereIn('status', $this->validStatuses)
            ->whereBetween('created_at', [$startUtc, $endUtc]);

        // 1. Ringkasan 5 KPI
        $summaryQuery = clone $ordersQuery;
        $totalOrdersCount = $summaryQuery->count();
        $grossRevenue = (float) $summaryQuery->sum('total_amount');
        $totalCommission = (float) $summaryQuery->sum('commission_amount');
        $netIncome = (float) $summaryQuery->sum('seller_net');

        // Total produk terjual (sum quantity item)
        $orderIds = (clone $ordersQuery)->pluck('id');
        $totalItemsSold = (int) OrderItem::whereIn('order_id', $orderIds)->sum('quantity');

        // 2. Tabel Penjualan Per Hari (Asia/Jakarta)
        $dailySales = Order::where('store_id', $store->id)
            ->whereIn('status', $this->validStatuses)
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->selectRaw("DATE(CONVERT_TZ(created_at, '+00:00', '+07:00')) as order_date, COUNT(*) as orders_count, SUM(total_amount) as gross_revenue, SUM(commission_amount) as total_commission, SUM(seller_net) as net_income")
            ->groupBy('order_date')
            ->orderByDesc('order_date')
            ->get();

        // 3. Tabel Top Selling Products (Produk Terlaris)
        $topProducts = OrderItem::whereIn('order_id', $orderIds)
            ->selectRaw('product_name, SUM(quantity) as total_qty, SUM(subtotal) as total_revenue')
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->take(8)
            ->get();

        // 4. Daftar Pesanan Terpaginasi
        $orders = (clone $ordersQuery)
            ->with(['user', 'items'])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('seller.reports.index', compact(
            'store',
            'startDate',
            'endDate',
            'totalOrdersCount',
            'totalItemsSold',
            'grossRevenue',
            'totalCommission',
            'netIncome',
            'dailySales',
            'topProducts',
            'orders'
        ));
    }

    /**
     * Ekspor Laporan Penjualan ke format CSV dengan UTF-8 BOM dan proteksi CSV Injection.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $store = $user?->store;

        if (! $store) {
            abort(403, 'Anda belum memiliki toko terdaftar.');
        }

        [$startDate, $endDate, $startUtc, $endUtc] = $this->resolveDateRange($request);

        $filename = sprintf(
            'Laporan_Penjualan_%s_%s_sd_%s.csv',
            Str::slug($store->name, '_'),
            str_replace('-', '', $startDate),
            str_replace('-', '', $endDate)
        );

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($store, $startUtc, $endUtc) {
            $handle = fopen('php://output', 'w');

            // 1. Tulis UTF-8 BOM agar terbaca sempurna di Microsoft Excel
            fputs($handle, "\xEF\xBB\xBF");

            // 2. Tulis Header Kolom Bahasa Indonesia
            fputcsv($handle, [
                'No. Invoice',
                'Tanggal Transaksi (WIB)',
                'Status Pesanan',
                'Nama Pembeli',
                'Jumlah Produk (Qty)',
                'Omzet Kotor (Rp)',
                'Persentase Komisi (%)',
                'Potongan Komisi (Rp)',
                'Pendapatan Bersih (Rp)',
                'Keterangan Komisi',
            ]);

            // 3. Tulis Baris Data Pesanan secara chunked
            Order::where('store_id', $store->id)
                ->whereIn('status', $this->validStatuses)
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->with(['user', 'items'])
                ->latest('created_at')
                ->chunk(100, function ($orders) use ($handle) {
                    foreach ($orders as $order) {
                        $wibDate = Carbon::parse($order->created_at)->setTimezone('Asia/Jakarta')->translatedFormat('d/m/Y H:i');
                        $qty = $order->items->sum('quantity');
                        $isLegacyOrder = ((float) $order->commission_percent == 0.0 && (float) $order->commission_amount == 0.0);
                        $keterangan = $isLegacyOrder ? 'Komisi 0 (Sebelum fitur komisi)' : 'Reguler';

                        $row = [
                            $this->sanitizeCsvCell($order->invoice_number),
                            $this->sanitizeCsvCell($wibDate),
                            $this->sanitizeCsvCell(strtoupper($order->status)),
                            $this->sanitizeCsvCell($order->user->name ?? 'Pembeli'),
                            $qty,
                            round((float) $order->total_amount, 2),
                            round((float) $order->commission_percent, 2),
                            round((float) $order->commission_amount, 2),
                            round((float) $order->seller_net, 2),
                            $this->sanitizeCsvCell($keterangan),
                        ];

                        fputcsv($handle, $row);
                    }
                });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Tentukan rentang tanggal validasi zona Asia/Jakarta dan konversi ke UTC.
     *
     * @return array{0: string, 1: string, 2: Carbon, 3: Carbon}
     */
    protected function resolveDateRange(Request $request): array
    {
        $todayWib = Carbon::now('Asia/Jakarta');
        $defaultEndDate = $todayWib->toDateString();
        $defaultStartDate = $todayWib->copy()->subDays(29)->toDateString();

        $startDate = $request->input('start_date', $defaultStartDate);
        $endDate = $request->input('end_date', $defaultEndDate);

        // Validasi format tanggal
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = $defaultStartDate;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = $defaultEndDate;
        }

        $carbonStart = Carbon::createFromFormat('Y-m-d', $startDate, 'Asia/Jakarta')->startOfDay();
        $carbonEnd = Carbon::createFromFormat('Y-m-d', $endDate, 'Asia/Jakarta')->endOfDay();

        // Validasi: tanggal mulai tidak boleh setelah tanggal selesai
        if ($carbonStart->gt($carbonEnd)) {
            $carbonStart = Carbon::createFromFormat('Y-m-d', $endDate, 'Asia/Jakarta')->startOfDay();
            $startDate = $endDate;
        }

        // Validasi: maksimal rentang 1 tahun (366 hari)
        if ($carbonStart->diffInDays($carbonEnd) > 366) {
            $carbonStart = $carbonEnd->copy()->subDays(365)->startOfDay();
            $startDate = $carbonStart->toDateString();
        }

        // Konversi ke UTC untuk query database
        $startUtc = $carbonStart->copy()->setTimezone('UTC');
        $endUtc = $carbonEnd->copy()->setTimezone('UTC');

        return [$startDate, $endDate, $startUtc, $endUtc];
    }

    /**
     * Sanitasi sel teks untuk mencegah CSV Injection Formula (=, +, -, @, dsb).
     */
    protected function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) $value;

        // Jika teks dimulai dengan karakter formula eksekusi spreadsheet, netralkan dengan kutip tunggal di awal
        if (preg_match('/^[\=\+\-\@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }
}
