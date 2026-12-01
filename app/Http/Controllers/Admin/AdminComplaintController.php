<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Notifications\ComplaintRejectedNotification;
use App\Notifications\ComplaintResolvedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminComplaintController extends Controller
{
    /**
     * Tampilkan seluruh komplain marketplace dengan fitur filter & pencarian.
     */
    public function index(Request $request): View
    {
        $query = Complaint::with(['buyer', 'store', 'order']);

        // Filter status
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        // Filter kategori
        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        // Pencarian nomor komplain, invoice order, nama pembeli, atau nama toko
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('complaint_number', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('invoice_number', 'like', "%{$search}%"))
                    ->orWhereHas('buyer', fn ($bq) => $bq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('store', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $complaints = $query->latest()->paginate(15)->withQueryString();

        // Ringkasan metrik statistik komplain
        $counts = [
            'total' => Complaint::count(),
            'escalated' => Complaint::where('status', 'escalated')->count(),
            'open_or_responded' => Complaint::whereIn('status', ['open', 'responded'])->count(),
            'resolved' => Complaint::where('status', 'resolved')->count(),
            'rejected' => Complaint::where('status', 'rejected')->count(),
        ];

        return view('admin.complaints.index', compact('complaints', 'counts'));
    }

    /**
     * Tampilkan detail tiket komplain di panel admin untuk mediasi.
     */
    public function show(Complaint $complaint): View
    {
        $complaint->load([
            'order.items.product',
            'order.shipment',
            'buyer',
            'store.user',
            'evidences.uploader',
            'histories.user',
            'resolver',
        ]);

        return view('admin.complaints.show', compact('complaint'));
    }

    /**
     * Admin menyelesaikan komplain dengan resolusi tertentu.
     */
    public function resolve(Request $request, Complaint $complaint): RedirectResponse
    {
        /** @var \App\Models\User $admin */
        $admin = Auth::user();

        if (! $complaint->isEscalated()) {
            return redirect()->back()->with('error', 'Hanya komplain yang berada dalam status eskalasi yang dapat diselesaikan oleh Admin.');
        }

        $validated = $request->validate([
            'resolution_type' => 'required|in:replacement,missing_item,return_item,refund_recommended,other',
            'admin_decision' => 'required|string|max:2000',
        ], [
            'resolution_type.required' => 'Pilih jenis keputusan mediasi.',
            'resolution_type.in' => 'Pilihan jenis keputusan tidak valid.',
            'admin_decision.required' => 'Catatan dan pertimbangan keputusan admin wajib diisi.',
            'admin_decision.max' => 'Catatan keputusan maksimal 2000 karakter.',
        ]);

        DB::transaction(function () use ($admin, $complaint, $validated) {
            $oldStatus = $complaint->status;

            $complaint->update([
                'status' => 'resolved',
                'resolution_type' => $validated['resolution_type'],
                'admin_decision' => $validated['admin_decision'],
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            $resolutionLabel = $complaint->resolution_label;

            $complaint->recordHistory(
                $admin->id,
                'admin_resolved',
                $oldStatus,
                'resolved',
                "Keputusan Admin: {$resolutionLabel}. Pertimbangan: {$validated['admin_decision']}"
            );

            // Kirim notifikasi sinkron ke pembeli & penjual
            $complaint->buyer?->notify(new ComplaintResolvedNotification($complaint, 'buyer'));
            $complaint->store?->user?->notify(new ComplaintResolvedNotification($complaint, 'seller'));
        });

        return redirect()->route('admin.complaints.show', $complaint)
            ->with('success', "Komplain {$complaint->complaint_number} berhasil diselesaikan. Notifikasi keputusan telah dikirimkan kepada pembeli dan penjual.");
    }

    /**
     * Admin menolak komplain (misal bukti pembeli tidak cukup valid).
     */
    public function reject(Request $request, Complaint $complaint): RedirectResponse
    {
        /** @var \App\Models\User $admin */
        $admin = Auth::user();

        if (! $complaint->isEscalated()) {
            return redirect()->back()->with('error', 'Hanya komplain yang berada dalam status eskalasi yang dapat ditolak oleh Admin.');
        }

        $validated = $request->validate([
            'admin_decision' => 'required|string|max:2000',
        ], [
            'admin_decision.required' => 'Alasan penolakan komplain wajib disertakan.',
            'admin_decision.max' => 'Alasan penolakan maksimal 2000 karakter.',
        ]);

        DB::transaction(function () use ($admin, $complaint, $validated) {
            $oldStatus = $complaint->status;

            $complaint->update([
                'status' => 'rejected',
                'resolution_type' => 'rejected',
                'admin_decision' => $validated['admin_decision'],
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            $complaint->recordHistory(
                $admin->id,
                'admin_rejected',
                $oldStatus,
                'rejected',
                "Komplain ditolak oleh Admin. Alasan: {$validated['admin_decision']}"
            );

            // Kirim notifikasi sinkron ke pembeli & penjual
            $complaint->buyer?->notify(new ComplaintRejectedNotification($complaint, 'buyer'));
            $complaint->store?->user?->notify(new ComplaintRejectedNotification($complaint, 'seller'));
        });

        return redirect()->route('admin.complaints.show', $complaint)
            ->with('success', "Komplain {$complaint->complaint_number} telah ditolak. Notifikasi telah dikirimkan kepada pembeli dan penjual.");
    }
}
