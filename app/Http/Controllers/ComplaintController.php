<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\Order;
use App\Models\User;
use App\Notifications\ComplaintCancelledNotification;
use App\Notifications\ComplaintEscalatedNotification;
use App\Notifications\ComplaintSolutionAcceptedNotification;
use App\Notifications\ComplaintSubmittedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    /**
     * Tampilkan daftar komplain milik pembeli yang login.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = $user->complaints()->with(['store', 'order']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $complaints = $query->latest()->paginate(10)->withQueryString();

        return view('complaints.index', compact('complaints'));
    }

    /**
     * Tampilkan form pengajuan komplain untuk order tertentu.
     */
    public function create(Order $order): View|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($order->user_id !== $user->id) {
            abort(403, 'Pesanan ini bukan milik Anda.');
        }

        if (! $order->canBeComplained()) {
            if ($order->complaint()->exists()) {
                return redirect()->route('complaints.show', $order->complaint)
                    ->with('info', 'Pesanan ini sudah memiliki komplain yang sedang diproses atau telah ditutup.');
            }

            return redirect()->route('orders.show', $order->invoice_number)
                ->with('error', 'Pesanan ini tidak memenuhi syarat untuk diajukan komplain (status tidak sesuai atau batas waktu komplain 7 hari telah lewat).');
        }

        $order->load(['items.product', 'store', 'shipment']);

        return view('complaints.create', compact('order'));
    }

    /**
     * Simpan pengajuan komplain baru.
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($order->user_id !== $user->id) {
            abort(403, 'Pesanan ini bukan milik Anda.');
        }

        if (! $order->canBeComplained()) {
            return redirect()->route('orders.show', $order->invoice_number)
                ->with('error', 'Pesanan ini tidak dapat dikomplain atau sudah memiliki tiket komplain.');
        }

        $categoryKeys = implode(',', array_keys(Complaint::categoriesForOrder($order)));

        $validated = $request->validate([
            'category' => "required|in:{$categoryKeys}",
            'subject' => 'required|string|max:150',
            'description' => 'required|string|max:2000',
            'evidences' => 'nullable|array|max:5',
            'evidences.*' => 'file|mimes:jpeg,png,jpg,webp|mimetypes:image/jpeg,image/png,image/webp|max:2048',
        ], [
            'category.required' => 'Pilih kategori masalah komplain Anda.',
            'category.in' => 'Kategori yang dipilih tidak valid.',
            'subject.required' => 'Judul komplain wajib diisi.',
            'subject.max' => 'Judul komplain maksimal 150 karakter.',
            'description.required' => 'Deskripsi rincian masalah wajib diisi.',
            'description.max' => 'Deskripsi rincian masalah maksimal 2000 karakter.',
            'evidences.max' => 'Unggahan berkas bukti maksimal 5 file.',
            'evidences.*.file' => 'Berkas bukti harus berupa file yang valid.',
            'evidences.*.mimes' => 'Format bukti hanya mendukung JPG, JPEG, PNG, atau WEBP (PDF tidak diperbolehkan).',
            'evidences.*.mimetypes' => 'Format file bukti harus berupa gambar valid (JPG, JPEG, PNG, WEBP).',
            'evidences.*.max' => 'Ukuran setiap berkas bukti foto maksimal 2 MB.',
        ]);

        $complaint = DB::transaction(function () use ($user, $order, $validated, $request) {
            // Generate nomor komplain format: CMP-YYYYMMDD-XXXX dengan penanganan konkurensi aman
            $today = now()->format('Ymd');
            $prefix = 'CMP-' . $today . '-';

            $attempts = 0;
            $complaintNumber = null;
            while ($attempts < 5) {
                $latest = Complaint::where('complaint_number', 'like', $prefix . '%')
                    ->lockForUpdate()
                    ->orderByDesc('id')
                    ->first();

                $nextSeq = 1;
                if ($latest && preg_match('/-(\d{4})$/', $latest->complaint_number, $matches)) {
                    $nextSeq = (int) $matches[1] + 1;
                }

                $candidateNumber = $prefix . str_pad((string) ($nextSeq + $attempts), 4, '0', STR_PAD_LEFT);
                if (! Complaint::where('complaint_number', $candidateNumber)->exists()) {
                    $complaintNumber = $candidateNumber;
                    break;
                }
                $attempts++;
            }

            if (! $complaintNumber) {
                $complaintNumber = $prefix . str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            }

            // Simpan data komplain
            $complaint = Complaint::create([
                'complaint_number' => $complaintNumber,
                'order_id' => $order->id,
                'buyer_id' => $user->id,
                'store_id' => $order->store_id,
                'category' => $validated['category'],
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'status' => 'open',
            ]);

            // Simpan file bukti ke penyimpanan privat (private disk)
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

            // Catat riwayat audit
            $complaint->recordHistory(
                $user->id,
                'submitted',
                null,
                'open',
                'Komplain resmi diajukan oleh pembeli.'
            );

            // Kirim notifikasi ke penjual
            $sellerUser = $order->store?->user;
            if ($sellerUser) {
                $sellerUser->notify(new ComplaintSubmittedNotification($complaint));
            }

            return $complaint;
        });

        return redirect()->route('complaints.show', $complaint)
            ->with('success', "Komplain {$complaint->complaint_number} berhasil diajukan. Penjual akan meninjau dan memberikan respon.");
    }

    /**
     * Tampilkan detail tiket komplain.
     */
    public function show(Complaint $complaint): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($complaint->buyer_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak untuk melihat detail komplain ini.');
        }

        $complaint->load([
            'order.items.product',
            'order.shipment',
            'store',
            'buyer',
            'evidences.uploader',
            'histories.user',
            'resolver',
        ]);

        return view('complaints.show', compact('complaint'));
    }

    /**
     * Pembeli membatalkan komplain secara sukarela.
     */
    public function cancel(Request $request, Complaint $complaint): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($complaint->buyer_id !== $user->id) {
            abort(403, 'Hanya pembeli pemilik komplain yang dapat membatalkannya.');
        }

        if (! $complaint->isOpen()) {
            return redirect()->back()->with('error', 'Komplain hanya dapat dibatalkan saat masih menunggu respon penjual (status open).');
        }

        $validated = $request->validate([
            'cancel_reason' => 'nullable|string|max:500',
        ]);

        $oldStatus = $complaint->status;
        $reason = $validated['cancel_reason'] ?: 'Dibatalkan oleh pembeli.';

        $complaint->update(['status' => 'cancelled']);

        $complaint->recordHistory(
            $user->id,
            'cancelled',
            $oldStatus,
            'cancelled',
            $reason
        );

        $sellerUser = $complaint->store?->user;
        if ($sellerUser) {
            $sellerUser->notify(new ComplaintCancelledNotification($complaint));
        }

        return redirect()->route('complaints.show', $complaint)
            ->with('success', 'Komplain berhasil dibatalkan.');
    }

    /**
     * Pembeli menerima tawaran / solusi yang diberikan penjual.
     */
    public function acceptSolution(Request $request, Complaint $complaint): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($complaint->buyer_id !== $user->id) {
            abort(403, 'Hanya pembeli pemilik komplain yang dapat menerima solusi.');
        }

        if (! $complaint->isResponded()) {
            return redirect()->back()->with('error', 'Solusi hanya dapat diterima jika penjual sudah memberikan tanggapan.');
        }

        $oldStatus = $complaint->status;

        $complaint->update([
            'status' => 'resolved',
            'resolution_type' => 'accepted_by_buyer',
            'resolved_at' => now(),
        ]);

        $complaint->recordHistory(
            $user->id,
            'solution_accepted',
            $oldStatus,
            'resolved',
            'Pembeli menyetujui solusi yang ditawarkan penjual.'
        );

        $sellerUser = $complaint->store?->user;
        if ($sellerUser) {
            $sellerUser->notify(new ComplaintSolutionAcceptedNotification($complaint));
        }

        return redirect()->route('complaints.show', $complaint)
            ->with('success', 'Solusi penjual diterima. Komplain telah selesai dan ditutup.');
    }

    /**
     * Pembeli mengeskalasi komplain ke Admin karena tidak puas dengan solusi penjual.
     */
    public function escalate(Request $request, Complaint $complaint): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($complaint->buyer_id !== $user->id) {
            abort(403, 'Hanya pembeli pemilik komplain yang dapat melakukan eskalasi.');
        }

        if (! in_array($complaint->status, ['open', 'responded'], true)) {
            return redirect()->back()->with('error', 'Eskalasi ke Admin hanya dapat dilakukan saat komplain berstatus open atau responded.');
        }

        $validated = $request->validate([
            'escalation_reason' => 'required|string|max:1000',
        ], [
            'escalation_reason.required' => 'Mohon sertakan alasan eskalasi ke Admin.',
            'escalation_reason.max' => 'Alasan eskalasi maksimal 1000 karakter.',
        ]);

        $oldStatus = $complaint->status;

        $complaint->update([
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        $complaint->recordHistory(
            $user->id,
            'escalated',
            $oldStatus,
            'escalated',
            $validated['escalation_reason']
        );

        // Notifikasi ke Penjual
        $sellerUser = $complaint->store?->user;
        if ($sellerUser) {
            $sellerUser->notify(new ComplaintEscalatedNotification($complaint, 'seller'));
        }

        // Notifikasi ke seluruh Admin Aktif
        $activeAdmins = User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))
            ->where('is_active', true)
            ->get();

        foreach ($activeAdmins as $admin) {
            $admin->notify(new ComplaintEscalatedNotification($complaint, 'admin'));
        }

        return redirect()->route('complaints.show', $complaint)
            ->with('success', 'Komplain berhasil dieskalasi ke tim Admin. Admin akan meninjau dan memberikan keputusan mediasi.');
    }
}
