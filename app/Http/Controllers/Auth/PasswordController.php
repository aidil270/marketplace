<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Perbarui password pengguna yang sedang login untuk seluruh role (pembeli, penjual, admin).
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user || $user->trashed() || ! $user->is_active || $user->isPermanentlyDeleted()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Akun tidak aktif atau telah dihapus sehingga tidak dapat mengganti password.');
        }

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'different:current_password',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.different' => 'Password baru harus berbeda dari password sebelumnya.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.mixed' => 'Password baru harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password baru harus mengandung minimal satu angka.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $oldSessionId = $request->session()->getId();

        $user->password = Hash::make($validated['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Batalkan token reset password lama jika ada
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        // Cabut session perangkat lain tanpa menghapus session pengguna lain
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $oldSessionId)
                ->delete();
        }

        // Regenerasi session & CSRF token untuk perangkat saat ini
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        Log::info('Password pengguna berhasil diperbarui', [
            'user_id' => $user->id,
            'role' => $user->role?->slug,
        ]);

        if ($user->isAdmin()) {
            AdminAuditLog::create([
                'admin_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => 'change_own_password',
                'status' => 'success',
                'notes' => 'Admin updated own account password',
            ]);
        }

        return back()
            ->with('status', 'password-updated')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
