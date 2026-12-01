<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Models\AdminAuditLog;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\PaymentGroup;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Tampilkan daftar seluruh pengguna dengan pencarian, filter role, dan filter status (termasuk terhapus).
     */
    public function index(Request $request): View
    {
        $roles = Role::orderBy('name')->get();

        $query = User::with(['role', 'store'])->withCount(['orders', 'reviews', 'complaints', 'paymentGroups']);

        // Filter Status Akun (default: belum dihapus)
        if ($request->status === 'trashed') {
            $query->onlyTrashed()->whereNull('permanently_deleted_at');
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

        $trashedCount = User::onlyTrashed()->whereNull('permanently_deleted_at')->count();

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
                    ->whereNull('permanently_deleted_at')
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
     * Hapus permanen akun yang sudah di-soft-delete:
     * - Jika tidak memiliki riwayat transaksi: hapus permanen dari tabel users.
     * - Jika memiliki riwayat transaksi: anonimkan permanen agar email dapat dipakai kembali tanpa merusak histori.
     */
    public function forceDestroy(Request $request, int $user): RedirectResponse
    {
        $request->validate([
            'confirm_text' => ['required', 'string', 'in:HAPUS'],
        ], [
            'confirm_text.required' => 'Ketik HAPUS untuk mengonfirmasi penghapusan permanen.',
            'confirm_text.in' => 'Konfirmasi tidak sesuai. Ketik HAPUS dengan huruf kapital.',
        ]);

        $adminId = (int) Auth::id();

        try {
            $result = DB::transaction(function () use ($user, $adminId) {
                $target = User::withTrashed()
                    ->with(['role', 'store'])
                    ->whereKey($user)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($target->id === $adminId) {
                    $this->recordAudit($adminId, $target->id, 'force_delete_user', 'rejected', 'Self permanent deletion blocked');

                    return ['ok' => false, 'message' => 'Anda tidak dapat menghapus permanen akun Anda sendiri.'];
                }

                if ($target->isAdmin()) {
                    $this->recordAudit($adminId, $target->id, 'force_delete_user', 'rejected', 'Admin permanent deletion blocked');

                    return ['ok' => false, 'message' => 'Akun administrator tidak dapat dihapus permanen.'];
                }

                if (! $target->trashed()) {
                    return ['ok' => false, 'message' => 'Hapus permanen hanya tersedia untuk akun yang telah melalui proses Soft Delete.'];
                }

                if ($target->isPermanentlyDeleted()) {
                    return ['ok' => false, 'message' => 'Akun ini sudah dihapus permanen sebelumnya.'];
                }

                if ($this->hasActiveTransactionsOrComplaints($target)) {
                    $this->recordAudit($adminId, $target->id, 'force_delete_user', 'rejected', 'Active transactions or complaints exist');

                    return [
                        'ok' => false,
                        'message' => 'Akun tidak dapat dihapus permanen karena masih memiliki transaksi atau komplain yang belum diselesaikan.',
                    ];
                }

                $hasHistory = $this->hasHistoricalRecords($target);

                // Bersihkan data autentikasi & preferensi pribadi yang tidak diperlukan
                DB::table('sessions')->where('user_id', $target->id)->delete();
                DB::table('password_reset_tokens')->where('email', $target->email)->delete();
                DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $target->id)
                    ->delete();
                $target->wishlists()->delete();
                $target->addresses()->withTrashed()->forceDelete();

                if ($cart = $target->cart) {
                    $cart->items()->delete();
                    $cart->delete();
                }

                if (! $hasHistory) {
                    $targetId = $target->id;
                    $this->recordAudit($adminId, $targetId, 'force_delete_user', 'success', "Permanently hard-deleted user #{$targetId}");
                    $target->forceDelete();

                    return [
                        'ok' => true,
                        'message' => 'Akun pengguna berhasil dihapus secara permanen. Email akun kini dapat digunakan kembali.',
                    ];
                }

                // Jika memiliki riwayat transaksi/toko/ulasan/chat/komplain: anonimkan permanen
                if ($target->store) {
                    $target->store->update(['is_active' => false]);
                    if (! $target->store->trashed()) {
                        $target->store->delete();
                    }
                }

                $target->name = 'Pengguna Terhapus';
                $target->email = 'deleted-' . $target->id . '-' . Str::uuid() . '@deleted.local';
                $target->phone = null;
                $target->avatar = null;
                $target->password = Hash::make(Str::random(64));
                $target->remember_token = null;
                $target->is_active = false;
                $target->permanently_deleted_at = now();
                $target->save();

                $this->recordAudit(
                    $adminId,
                    $target->id,
                    'force_delete_user',
                    'success',
                    "Permanently anonymized user #{$target->id} while preserving historical records"
                );

                return [
                    'ok' => true,
                    'message' => 'Identitas akun berhasil dihapus secara permanen, sementara catatan transaksi yang diperlukan tetap disimpan. Email kini dapat digunakan kembali.',
                ];
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus akun pengguna secara permanen', [
                'admin_id' => $adminId,
                'target_user_id' => $user,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus akun secara permanen.');
        }

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('admin.users.index', ['status' => 'trashed'])
            ->with('success', $result['message']);
    }

    /**
     * Periksa apakah pengguna memiliki riwayat transaksi atau data historis yang wajib dipertahankan.
     */
    private function hasHistoricalRecords(User $target): bool
    {
        return $target->orders()->exists()
            || $target->paymentGroups()->exists()
            || $target->reviews()->exists()
            || $target->platformReviews()->exists()
            || $target->complaints()->exists()
            || Conversation::where('buyer_id', $target->id)->exists()
            || Message::where('sender_id', $target->id)->exists()
            || $target->store()->withTrashed()->exists()
            || Complaint::where('resolved_by', $target->id)->exists()
            || Store::withTrashed()->where('verified_by', $target->id)->exists();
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
