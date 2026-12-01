<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCommissionController extends Controller
{
    /**
     * Tampilkan halaman pengelolaan komisi platform & riwayat transaksi komisi.
     */
    public function index(Request $request): View
    {
        $globalCommission = (float) PlatformSetting::get('commission_percent', 5.0);

        // Hanya pesanan berstatus processing, shipped, dan completed yang dihitung komisi
        $validStatuses = ['processing', 'shipped', 'completed'];

        $query = Order::with(['store', 'user'])
            ->whereIn('status', $validStatuses);

        // Filter Toko
        if ($request->filled('store_id')) {
            $query->where('store_id', (int) $request->input('store_id'));
        }

        // Filter Rentang Tanggal
        if ($request->filled('start_date')) {
            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $query->where('created_at', '>=', $startDate);
        }

        if ($request->filled('end_date')) {
            $endDate = Carbon::parse($request->input('end_date'))->endOfDay();
            $query->where('created_at', '<=', $endDate);
        }

        // Filter Pencarian Invoice
        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('invoice_number', 'like', "%{$q}%")
                    ->orWhereHas('store', fn ($sq) => $sq->where('name', 'like', "%{$q}%"));
            });
        }

        // Agregasi KPI
        $summaryQuery = clone $query;
        $totalOrdersCount = $summaryQuery->count();
        $totalGmv = (float) $summaryQuery->sum('total_amount');
        $totalCommission = (float) $summaryQuery->sum('commission_amount');
        $totalSellerNet = (float) $summaryQuery->sum('seller_net');

        // Daftar Pesanan Terpaginasi
        $orders = $query->latest()->paginate(15)->withQueryString();

        // Daftar Semua Toko untuk Dropdown Filter
        $stores = Store::orderBy('name')->get(['id', 'name', 'custom_commission_percent']);

        return view('admin.commissions.index', compact(
            'globalCommission',
            'orders',
            'stores',
            'totalOrdersCount',
            'totalGmv',
            'totalCommission',
            'totalSellerNet'
        ));
    }

    /**
     * Perbarui persentase komisi global platform (0% - 50%).
     */
    public function updateGlobalSetting(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:50'],
        ], [
            'commission_percent.required' => 'Persentase komisi wajib diisi.',
            'commission_percent.numeric' => 'Persentase komisi harus berupa angka.',
            'commission_percent.min' => 'Persentase komisi minimal 0%.',
            'commission_percent.max' => 'Persentase komisi maksimal 50%.',
        ]);

        PlatformSetting::set(
            'commission_percent',
            round((float) $validated['commission_percent'], 2),
            'Persentase potongan komisi marketplace untuk setiap pesanan seller (0 - 50%)'
        );

        return redirect()->route('admin.commissions.index')
            ->with('success', "Persentase komisi global marketplace berhasil diperbarui menjadi {$validated['commission_percent']}%!");
    }
}
