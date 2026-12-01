<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Notifications\StoreVerificationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AdminStoreController extends Controller
{
    /**
     * Tampilkan daftar seluruh toko dengan pencarian dan filter status.
     */
    public function index(Request $request): View
    {
        $query = Store::with('user')
            ->withCount(['products', 'orders']);

        // Pencarian Nama Toko atau Nama Pemilik
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('city', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$search.'%'));
            });
        }

        // Filter Status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'suspended') {
                $query->where('is_active', false);
            }
        }

        // Filter Status Verifikasi
        if ($request->filled('verification')) {
            if (in_array($request->verification, ['pending', 'approved', 'rejected'])) {
                $query->where('verification_status', $request->verification);
            }
        }

        $stores = $query->latest()->paginate(10)->withQueryString();

        return view('admin.stores.index', compact('stores'));
    }

    /**
     * Tampilkan detail toko.
     */
    public function show(Store $store): View
    {
        $store->load('user')
            ->loadCount(['products', 'orders']);

        $recentProducts = $store->products()->latest()->take(6)->get();
        $recentOrders = $store->orders()->with('user')->latest()->take(5)->get();

        return view('admin.stores.show', compact('store', 'recentProducts', 'recentOrders'));
    }

    /**
     * Aktifkan atau tangguhkan (suspend) toko penjual.
     */
    public function toggleStatus(Request $request, Store $store): RedirectResponse
    {
        if ($store->is_active) {
            // Tangguhkan toko
            $validated = $request->validate([
                'suspension_reason' => ['nullable', 'string', 'max:500'],
            ]);

            $store->update([
                'is_active' => false,
                'suspension_reason' => $validated['suspension_reason'] ?? 'Toko ditangguhkan oleh administrator.',
            ]);

            return redirect()->back()
                ->with('success', "Toko {$store->name} berhasil ditangguhkan.");
        } else {
            // Aktifkan kembali toko
            $store->update([
                'is_active' => true,
                'suspension_reason' => null,
            ]);

            return redirect()->back()
                ->with('success', "Toko {$store->name} berhasil diaktifkan kembali.");
        }
    }

    /**
     * Setujui verifikasi toko penjual.
     */
    public function approve(Store $store): RedirectResponse
    {
        $store->update([
            'verification_status' => 'approved',
            'verified_at' => now(),
            'verified_by' => Auth::id(),
            'rejection_reason' => null,
        ]);

        try {
            $store->user?->notify(new StoreVerificationNotification($store, 'approved'));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi persetujuan toko: ' . $e->getMessage());
        }

        return redirect()->back()
            ->with('success', "Toko {$store->name} berhasil disetujui.");
    }

    /**
     * Tolak verifikasi toko penjual dengan alasan wajib.
     */
    public function reject(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan verifikasi toko wajib diisi.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $store->update([
            'verification_status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => Auth::id(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        try {
            $store->user?->notify(new StoreVerificationNotification($store, 'rejected', $validated['rejection_reason']));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi penolakan toko: ' . $e->getMessage());
        }

        return redirect()->back()
            ->with('success', "Verifikasi toko {$store->name} telah ditolak.");
    }

    /**
     * Perbarui persentase komisi khusus (override) untuk toko tertentu.
     */
    public function updateCommission(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'custom_commission_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ], [
            'custom_commission_percent.numeric' => 'Persentase komisi harus berupa angka.',
            'custom_commission_percent.min' => 'Persentase komisi minimal 0%.',
            'custom_commission_percent.max' => 'Persentase komisi maksimal 50%.',
        ]);

        $customPercent = $request->filled('custom_commission_percent')
            ? round((float) $validated['custom_commission_percent'], 2)
            : null;

        $store->update([
            'custom_commission_percent' => $customPercent,
        ]);

        $msg = $customPercent !== null
            ? "Komisi khusus untuk toko {$store->name} diatur menjadi {$customPercent}%."
            : "Komisi toko {$store->name} dikembalikan mengikuti tarif default global platform.";

        return redirect()->back()->with('success', $msg);
    }
}
