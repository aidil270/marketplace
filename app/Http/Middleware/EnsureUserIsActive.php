<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Pastikan pengguna yang sedang login berstatus aktif.
     * Jika akun dinonaktifkan di tengah sesi, batalkan sesi secara langsung.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && (Auth::user()->trashed() || ! Auth::user()->is_active)) {
            $isTrashed = Auth::user()->trashed();
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', $isTrashed
                    ? 'Akun Anda telah dihapus dan tidak dapat diakses lagi.'
                    : 'Akun Anda telah dinonaktifkan oleh Administrator. Silakan hubungi customer service.');
        }

        return $next($request);
    }
}
