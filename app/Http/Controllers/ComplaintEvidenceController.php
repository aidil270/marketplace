<?php

namespace App\Http\Controllers;

use App\Models\ComplaintEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintEvidenceController extends Controller
{
    /**
     * Tampilkan / stream file bukti privat secara terproteksi.
     */
    public function show(Request $request, ComplaintEvidence $evidence)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Otorisasi: hanya pembeli, penjual terkait, atau admin yang boleh mengakses
        $complaint = $evidence->complaint;
        if (! $complaint) {
            abort(404, 'Komplain tidak ditemukan.');
        }

        $isAuthorized = $user->isAdmin()
            || ($user->id === $complaint->buyer_id)
            || ($user->store && $user->store->id === $complaint->store_id);

        if (! $isAuthorized) {
            abort(403, 'Anda tidak memiliki hak untuk melihat bukti berkas ini.');
        }

        // Cek keberadaan file di private disk (atau fallback ke local disk untuk berkas lama)
        $diskName = Storage::disk('private')->exists($evidence->file_path) ? 'private' : 'local';

        if (! Storage::disk($diskName)->exists($evidence->file_path)) {
            abort(404, 'File bukti tidak ditemukan di penyimpanan server.');
        }

        return Storage::disk($diskName)->response(
            $evidence->file_path,
            $evidence->original_filename,
            [
                'Content-Type' => $evidence->mime_type,
                'Content-Disposition' => 'inline; filename="' . addslashes($evidence->original_filename) . '"',
            ]
        );
    }
}
