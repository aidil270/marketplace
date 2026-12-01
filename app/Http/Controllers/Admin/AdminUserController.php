<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Models\AdminAuditLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\PaymentGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Tampilkan daftar seluruh pengguna dengan pencarian, filter role, dan filter status (termasuk terhapus).
     */
    public function index(Request $request): View
    {
        $roles = Role::orderBy('name')->get();

        $query = User::with(['role', 'store'])->withCount('orders');

        // Filter Status Akun (default: belum dihapus)
        if ($request->status === 'trashed') {
            $query->onlyTrashed();
        } elseif ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        // Pencarian Nama / Email / Telepon
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        // Filter Role
        if ($request->filled('role')) {
            $query->whereHas('role', function ($rq) use ($request) {
                $rq->where('slug', $request->role);
            });
        }

        $users = $request->status === 'trashed'
            ? $query->latest('deleted_at')->paginate(10)->withQueryString()
            : $query->latest()->paginate(10)->withQueryString();

        $trashedCount = User::onlyTrashed()->count();

        return view('admin.users.index', compact('users', 'roles', 'trashedCount'));
    }

    /**
     * Redirect ke halaman Kelola Pengguna dengan modal tambah pengguna terbuka.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('admin.users.index', ['open_create' => 1]);
    }

    /**
     * Simpan akun pengguna baru (Pembeli atau Penjual) oleh administrator.
     */
    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $adminId = (int) Auth::id();
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated, $adminId) {
                $role = Role::where('slug', $validated['role'])->firstOrFail();

                $newUser = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'role_id' => $role->id,
                    'password' => Hash::make($validated['password']),
                    'is_active' => (bool) $validated['is_active'],
                ]);

                $this->recordAudit(
                    $adminId,
                    $newUser->id,
                    'create_user',
                    'success',
                    "Created {$role->slug} user account (is_active=" . ($newUser->is_active ? '1' : '0') . ')'
                );
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menambahkan pengguna baru', [
                'admin_id' => $adminId,
                'role' => $validated['role'],
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Terjadi kesalahan saat menambahkan pengguna baru.');
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Tampilkan detail pengguna (mendukung pengguna terhapus untuk audit).
     */
    public function show(int $user): View
    {
        $userModel = User::withTrashed()
            ->with(['role', 'store', 'addresses'])
            ->withCount(['orders', 'reviews', 'wishlists'])
            ->findOrFail($user);

        $recentOrders = $userModel->orders()->with('store')->latest()->take(5)->get();

        return view('admin.users.show', ['user' => $userModel, 'recentOrders' => $recentOrders]);
    }

    /**
     * Aktifkan atau nonaktifkan akun pengguna dengan pengaman ketat.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        // Pengaman 1: Admin tidak bisa menonaktifkan akunnya sendiri
        if ($user->id === auth()->id()) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri demi alasan keamanan.');
        }

        // Pengaman 2: Admin tidak bisa menonaktifkan admin terakhir yang aktif
        if ($user->isAdmin() && $user->is_active) {
            $activeAdminCount = User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return redirect()->back()
                    ->with('error', 'Aksi ditolak: Tidak dapat menonaktifkan satu-satunya administrator yang aktif di sistem.');
            }
        }

        $newStatus = ! $user->is_active;
        $user->update(['is_active' => $newStatus]);

        $message = $newStatus
            ? "Akun pengguna {$user->name} berhasil diaktifkan kembali."
            : "Akun pengguna {$user->name} berhasil dinonaktifkan.";

        return redirect()->back()->with('success', $message);
    }

    /**
     * Soft-delete akun pembeli atau penjual secara aman tanpa menghapus histori transaksi.
     */
    public function destroy(int $user): RedirectResponse
    {
        $adminId = (int) Auth::id();

        try {
            $result = DB::transaction(function () use ($user, $adminId) {
                $target = User::withTrashed()
                    ->with(['role', 'store'])
                    ->whereKey($user)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($target->id === $adminId) {
                    $this->recordAudit($adminId, $target->id, 'delete_user', 'rejected', 'Self deletion blocked');
                    return ['ok' => false, 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.'];
                }

                if ($target->isAdmin()) {
                    $this->recordAudit($adminId, $target->id, 'delete_user', 'rejected', 'Admin deletion blocked');
                    return ['ok' => false, 'message' => 'Akun administrator tidak dapat dihapus.'];
                }

                if ($target->trashed()) {
                    return ['ok' => false, 'message' => 'Akun pengguna ini sudah dihapus sebelumnya.'];
                }

                if ($this->hasActiveTransactionsOrComplaints($target)) {
                    $this->recordAudit($adminId, $target->id, 'delete_user', 'rejected', 'Active transactions or complaints exist');
                    return ['ok' => false, 'message' => 'Akun tidak dapat dihapus karena masih memiliki transaksi atau komplain yang belum diselesaikan.'];
                }

                // Nonaktifkan akun, hapus remember_token, cabut seluruh session aktif
                $target->is_active = false;
                $target->remember_token = null;
                $target->save();

                if ($target->store) {
                    $target->store->update(['is_active' => false]);
                }

                DB::table('sessions')->where('user_id', $target->id)->delete();

                $target->delete();

                $this->recordAudit($adminId, $target->id, 'delete_user', 'success', 'Soft-deleted user account');

                return ['ok' => true, 'message' => 'Akun pengguna berhasil dihapus.'];
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus akun pengguna', [
                'admin_id' => $adminId,
                'target_user_id' => $user,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus akun pengguna.');
        }

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('admin.users.index')->with('success', $result['message']);
    }

    /**
     * Pulihkan akun pengguna yang sebelumnya di-soft-delete.
     */
    public function restore(int $user): RedirectResponse
    {
        $adminId = (int) Auth::id();

        try {
            $result = DB::transaction(function () use ($user, $adminId) {
                $target = User::onlyTrashed()
                    ->whereKey($user)
                    ->lockForUpdate()
                    ->firstOrFail();

                $target->restore();
                $target->is_active = true;
                $target->remember_token = null;
                $target->save();

                // Pastikan tidak ada session lama yang tersisa dan toko tidak otomatis diaktifkan
                DB::table('sessions')->where('user_id', $target->id)->delete();

                $this->recordAudit($adminId, $target->id, 'restore_user', 'success', 'Restored soft-deleted user account');

                return ['ok' => true, 'name' => $target->name];
            });
        } catch (\Throwable $e) {
            Log::error('Gagal memulihkan akun pengguna', [
                'admin_id' => $adminId,
                'target_user_id' => $user,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Akun terhapus tidak ditemukan atau gagal dipulihkan.');
        }

        return redirect()->route('admin.users.index', ['status' => 'trashed'])
            ->with('success', "Akun pengguna {$result['name']} berhasil dipulihkan.");
    }

    /**
     * Periksa apakah pengguna masih memiliki transaksi atau komplain aktif.
     */
    private function hasActiveTransactionsOrComplaints(User $target): bool
    {
        $hasActiveBuyerOrders = Order::where('user_id', $target->id)
            ->whereIn('status', ['pending', 'processing', 'shipped'])
            ->exists();

        if ($hasActiveBuyerOrders) {
            return true;
        }

        $hasPendingPayments = PaymentGroup::where('user_id', $target->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingPayments) {
            return true;
        }

        $hasActiveBuyerComplaints = Complaint::where('buyer_id', $target->id)
            ->whereNotIn('status', ['resolved', 'rejected', 'cancelled'])
            ->exists();

        if ($hasActiveBuyerComplaints) {
            return true;
        }

        if ($target->store) {
            $hasActiveSellerOrders = Order::where('store_id', $target->store->id)
                ->whereIn('status', ['pending', 'processing', 'shipped'])
                ->exists();

            if ($hasActiveSellerOrders) {
                return true;
            }

            $hasActiveSellerComplaints = Complaint::where('store_id', $target->store->id)
                ->whereNotIn('status', ['resolved', 'rejected', 'cancelled'])
                ->exists();

            if ($hasActiveSellerComplaints) {
                return true;
            }
        }

        return false;
    }

    /**
     * Catat aktivitas admin pada tabel admin_audit_logs dan Laravel log (tanpa credential).
     */
    private function recordAudit(int $adminId, int $targetUserId, string $action, string $status, ?string $notes = null): void
    {
        AdminAuditLog::create([
            'admin_id' => $adminId,
            'target_user_id' => $targetUserId,
            'action' => $action,
            'status' => $status,
            'notes' => $notes,
        ]);

        Log::info('Admin user account audit', [
            'admin_id' => $adminId,
            'target_user_id' => $targetUserId,
            'action' => $action,
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
