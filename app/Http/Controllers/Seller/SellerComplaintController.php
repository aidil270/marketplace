<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Notifications\ComplaintRespondedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SellerComplaintController extends Controller
{
    /**
     * Tampilkan daftar komplain masuk untuk toko penjual yang login.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        if (! $store) {
            abort(403, 'Anda belum memiliki toko terdaftar.');
        }

        $query = $store->complaints()->with(['buyer', 'order']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $complaints = $query->latest()->paginate(10)->withQueryString();

        // Counter ringkasan status
        $counts = [
            'open' => $store->complaints()->where('status', 'open')->count(),
            'responded' => $store->complaints()->where('status', 'responded')->count(),
            'escalated' => $store->complaints()->where('status', 'escalated')->count(),
            'closed' => $store->complaints()->whereIn('status', ['resolved', 'rejected', 'cancelled'])->count(),
        ];

        return view('seller.complaints.index', compact('complaints', 'counts'));
    }

    /**
     * Tampilkan detail tiket komplain di sisi penjual.
     */
    public function show(Complaint $complaint): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        if (! $store || $complaint->store_id !== $store->id) {
            abort(403, 'Komplain ini bukan untuk toko Anda.');
        }

        $complaint->load([
            'order.items.product',
            'order.shipment',
            'buyer',
            'store',
            'evidences.uploader',
            'histories.user',
            'resolver',
        ]);

        return view('seller.complaints.show', compact('complaint'));
    }

    /**
     * Berikan tanggapan / solusi penjual atas komplain pembeli.
     */
    public function respond(Request $request, Complaint $complaint): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        if (! $store || $complaint->store_id !== $store->id) {
            abort(403, 'Komplain ini bukan untuk toko Anda.');
        }

        if (! $complaint->isOpen()) {
            return redirect()->back()->with('error', 'Komplain sudah ditanggapi sebelumnya atau sudah ditutup.');
        }

        $validated = $request->validate([
            'seller_response' => 'required|string|max:2000',
            'evidences' => 'nullable|array|max:5',
            'evidences.*' => 'file|mimes:jpeg,png,jpg,webp|mimetypes:image/jpeg,image/png,image/webp|max:2048',
        ], [
            'seller_response.required' => 'Tanggapan atau solusi untuk pembeli wajib diisi.',
            'seller_response.max' => 'Tanggapan maksimal 2000 karakter.',
            'evidences.max' => 'Unggahan berkas bukti maksimal 5 file.',
            'evidences.*.file' => 'Berkas bukti harus berupa file yang valid.',
            'evidences.*.mimes' => 'Format bukti hanya mendukung JPG, JPEG, PNG, atau WEBP (PDF tidak diperbolehkan).',
            'evidences.*.mimetypes' => 'Format file bukti harus berupa gambar valid (JPG, JPEG, PNG, WEBP).',
            'evidences.*.max' => 'Ukuran berkas bukti foto maksimal 2 MB.',
        ]);

        DB::transaction(function () use ($user, $complaint, $validated, $request) {
            $oldStatus = $complaint->status;

            $complaint->update([
                'status' => 'responded',
                'seller_response' => $validated['seller_response'],
                'seller_responded_at' => now(),
            ]);

            // Simpan berkas bukti balasan bila ada
            if ($request->hasFile('evidences')) {
                foreach ($request->file('evidences') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $mimeType = $file->getClientMimeType() ?: $file->getMimeType();
                    $fileSize = $file->getSize();

                    $storedPath = $file->store("complaints/{$complaint->id}", 'private');

                    $complaint->evidences()->create([
                        'uploaded_by' => $user->id,
                        'file_path' => $storedPath,
                        'original_filename' => $originalName,
                        'mime_type' => $mimeType,
                        'file_size' => $fileSize,
                    ]);
                }
            }

            // Catat ke riwayat
            $complaint->recordHistory(
                $user->id,
                'seller_responded',
                $oldStatus,
                'responded',
                $validated['seller_response']
            );

            // Kirim notifikasi ke pembeli
            $buyerUser = $complaint->buyer;
            if ($buyerUser) {
                $buyerUser->notify(new ComplaintRespondedNotification($complaint));
            }
        });

        return redirect()->route('seller.complaints.show', $complaint)
            ->with('success', 'Tanggapan Anda telah dikirimkan ke pembeli.');
    }
}
