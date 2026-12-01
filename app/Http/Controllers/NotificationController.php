<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Tampilkan halaman daftar seluruh notifikasi pengguna saat ini.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = $user->notifications();

        if ($request->query('filter') === 'unread') {
            $query = $user->unreadNotifications();
        }

        $notifications = $query->latest()->paginate(15)->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    /**
     * Tandai notifikasi sebagai dibaca dan redirect ke halaman internal tujuan.
     */
    public function read(Request $request, string $id): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            // Jika ada di database tetapi milik user lain, kembalikan HTTP 403
            if (DB::table('notifications')->where('id', $id)->exists()) {
                abort(403, 'Anda tidak memiliki hak untuk mengakses atau menandai notifikasi ini.');
            }

            abort(404, 'Notifikasi tidak ditemukan.');
        }

        // Tandai sudah dibaca
        if ($notification->unread()) {
            $notification->markAsRead();
        }

        // Ambil URL target tujuan dari data notifikasi
        $targetUrl = $notification->data['url'] ?? '/';

        // Validasi Anti Open-Redirect: Hanya path internal yang diawali '/' dan BUKAN '//', tidak mengandung backslash, kontrol karakter, atau skema URL
        if (
            ! is_string($targetUrl)
            || ! str_starts_with($targetUrl, '/')
            || str_starts_with($targetUrl, '//')
            || str_contains($targetUrl, '\\')
            || str_contains($targetUrl, '://')
            || preg_match('/[\x00-\x1F\x7F]/', $targetUrl)
            || preg_match('/%(?:2f|5c|3a|00)/i', $targetUrl)
        ) {
            $targetUrl = '/';
        }

        // Cek URL-decode untuk menangkal multi-encoding bypass
        $decoded = rawurldecode($targetUrl);
        if (
            str_contains($decoded, '\\')
            || str_contains($decoded, '://')
            || str_starts_with($decoded, '//')
            || preg_match('/[\x00-\x1F\x7F]/', $decoded)
        ) {
            $targetUrl = '/';
        }

        $parsed = parse_url($targetUrl);
        if ($parsed === false || ! empty($parsed['scheme']) || ! empty($parsed['host'])) {
            $targetUrl = '/';
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Tandai semua notifikasi pengguna saat ini sebagai telah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $user->unreadNotifications->markAsRead();

        return redirect()->back()->with('success', 'Semua notifikasi berhasil ditandai sebagai telah dibaca.');
    }
}
