<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Notifications\StoreVerificationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
            ->withCount([
                'products',
                'orders',
                'orders as active_orders_count' => fn ($q) => $q->whereIn('status', ['pending', 'processing', 'shipped']),
            ]);

        // Filter Status Operasional / Terhapus
        if ($request->status === 'trashed') {
            $query->onlyTrashed();
        } elseif ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'suspended') {
            $query->where('is_active', false);
        }

        // Pencarian Nama Toko atau Nama Pemilik
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('city', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$search.'%'));
            });
        }

        // Filter Status Verifikasi
        if ($request->filled('verification')) {
            if (in_array($request->verification, ['pending', 'approved', 'rejected'])) {
                $query->where('verification_status', $request->verification);
            }
        }

        $stores = $request->status === 'trashed'
            ? $query->latest('deleted_at')->paginate(10)->withQueryString()
            : $query->latest()->paginate(10)->withQueryString();

        $trashedCount = Store::onlyTrashed()->count();

        return view('admin.stores.index', compact('stores', 'trashedCount'));
    }

    /**
     * Tampilkan detail toko (mendukung toko terhapus untuk audit).
     */
    public function show(int $store): View
    {
        $storeModel = Store::withTrashed()
            ->with('user')
            ->withCount(['products', 'orders'])
            ->findOrFail($store);

        $recentProducts = $storeModel->products()->latest()->take(6)->get();
        $recentOrders = $storeModel->orders()->with('user')->latest()->take(5)->get();

        return view('admin.stores.show', [
            'store' => $storeModel,
            'recentProducts' => $recentProducts,
            'recentOrders' => $recentOrders,
        ]);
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

    /**
     * Soft-delete toko secara aman tanpa menghapus akun pemilik maupun riwayat transaksi.
     */
    public function destroy(int $store): RedirectResponse
    {
        $adminId = (int) Auth::id();

        try {
            $result = DB::transaction(function () use ($store, $adminId) {
                $target = Store::withTrashed()
                    ->with('user')
                    ->whereKey($store)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($target->trashed()) {
                    return ['ok' => false, 'message' => 'Toko ini sudah dihapus sebelumnya.'];
                }

                if ($this->hasActiveTransactionsOrComplaints($target)) {
                    $this->recordStoreAudit($adminId, $target, 'delete_store', 'rejected', 'Active transactions or complaints exist');

                    return [
                        'ok' => false,
                        'message' => 'Toko tidak dapat dihapus karena masih memiliki transaksi atau komplain yang belum diselesaikan.',
                    ];
                }

                $target->is_active = false;
                $target->save();
                $target->delete();

                $this->recordStoreAudit($adminId, $target, 'delete_store', 'success', 'Soft-deleted store');

                return ['ok' => true, 'message' => "Toko {$target->name} berhasil dihapus."];
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus toko', [
                'admin_id' => $adminId,
                'target_store_id' => $store,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus toko.');
        }

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('admin.stores.index')->with('success', $result['message']);
    }

    /**
     * Pulihkan toko yang sebelumnya di-soft-delete dengan mempertahankan status verifikasi.
     */
    public function restore(int $store): RedirectResponse
    {
        $adminId = (int) Auth::id();

        try {
            $result = DB::transaction(function () use ($store, $adminId) {
                $target = Store::onlyTrashed()
                    ->with('user')
                    ->whereKey($store)
                    ->lockForUpdate()
                    ->firstOrFail();

                $target->restore();

                // Jangan otomatis mengaktifkan toko jika status verifikasi belum disetujui;
                // pertahankan status nonaktif agar admin meninjau ulang sebelum mengaktifkan kembali.
                if ($target->verification_status !== 'approved') {
                    $target->is_active = false;
                }
                $target->save();

                $this->recordStoreAudit(
                    $adminId,
                    $target,
                    'restore_store',
                    'success',
                    "Restored soft-deleted store (verification={$target->verification_status}, is_active=" . ($target->is_active ? '1' : '0') . ')'
                );

                return ['ok' => true, 'name' => $target->name];
            });
        } catch (\Throwable $e) {
            Log::error('Gagal memulihkan toko', [
                'admin_id' => $adminId,
                'target_store_id' => $store,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Toko terhapus tidak ditemukan atau gagal dipulihkan.');
        }

        return redirect()->route('admin.stores.index', ['status' => 'trashed'])
            ->with('success', "Toko {$result['name']} berhasil dipulihkan.");
    }

    /**
     * Periksa apakah toko masih memiliki pesanan aktif, pembayaran tertunda, atau komplain aktif.
     */
    private function hasActiveTransactionsOrComplaints(Store $target): bool
    {
        $hasActiveOrders = Order::where('store_id', $target->id)
            ->whereIn('status', ['pending', 'processing', 'shipped'])
            ->exists();

        if ($hasActiveOrders) {
            return true;
        }

        $hasPendingPayments = Payment::whereHas('order', fn ($q) => $q->where('store_id', $target->id))
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingPayments) {
            return true;
        }

        $hasPendingPaymentGroups = Order::where('store_id', $target->id)
            ->whereHas('paymentGroup', fn ($q) => $q->where('status', 'pending'))
            ->exists();

        if ($hasPendingPaymentGroups) {
            return true;
        }

        $hasActiveComplaints = Complaint::where('store_id', $target->id)
            ->whereNotIn('status', ['resolved', 'rejected', 'cancelled'])
            ->exists();

        return $hasActiveComplaints;
    }

    /**
     * Catat audit log aktivitas penghapusan dan pemulihan toko oleh admin.
     */
    private function recordStoreAudit(int $adminId, Store $store, string $action, string $status, ?string $notes = null): void
    {
        AdminAuditLog::create([
            'admin_id' => $adminId,
            'target_user_id' => $store->user_id,
            'target_store_id' => $store->id,
            'action' => $action,
            'status' => $status,
            'notes' => $notes,
        ]);

        Log::info('Admin store audit', [
            'admin_id' => $adminId,
            'target_store_id' => $store->id,
            'target_user_id' => $store->user_id,
            'action' => $action,
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
