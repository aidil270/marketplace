<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\Order;
use App\Models\User;

class ComplaintPolicy
{
    /**
     * Hak melihat detail komplain.
     */
    public function view(User $user, Complaint $complaint): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->id === $complaint->buyer_id) {
            return true;
        }

        if ($user->store && $user->store->id === $complaint->store_id) {
            return true;
        }

        return false;
    }

    /**
     * Hak mengajukan komplain pada pesanan tertentu.
     */
    public function create(User $user, Order $order): bool
    {
        if ($user->id !== $order->user_id) {
            return false;
        }

        return $order->canBeComplained();
    }

    /**
     * Hak merespon komplain oleh penjual.
     */
    public function respond(User $user, Complaint $complaint): bool
    {
        if (! $user->store || $user->store->id !== $complaint->store_id) {
            return false;
        }

        return $complaint->isOpen();
    }

    /**
     * Hak menerima solusi penjual oleh pembeli.
     */
    public function acceptSolution(User $user, Complaint $complaint): bool
    {
        if ($user->id !== $complaint->buyer_id) {
            return false;
        }

        return $complaint->isResponded();
    }

    /**
     * Hak eskalasi ke admin oleh pembeli (bisa dari status open atau responded).
     */
    public function escalate(User $user, Complaint $complaint): bool
    {
        if ($user->id !== $complaint->buyer_id) {
            return false;
        }

        return in_array($complaint->status, ['open', 'responded'], true);
    }

    /**
     * Hak membatalkan komplain oleh pembeli (HANYA saat status open, dilarang setelah direspon penjual).
     */
    public function cancel(User $user, Complaint $complaint): bool
    {
        if ($user->id !== $complaint->buyer_id) {
            return false;
        }

        return $complaint->isOpen();
    }

    /**
     * Hak mediasi dan resolusi oleh Admin.
     */
    public function resolve(User $user, Complaint $complaint): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return $complaint->isEscalated();
    }

    /**
     * Hak menolak komplain oleh Admin.
     */
    public function reject(User $user, Complaint $complaint): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return $complaint->isEscalated();
    }

    /**
     * Hak mengakses file bukti privat.
     */
    public function viewEvidence(User $user, ComplaintEvidence $evidence): bool
    {
        return $this->view($user, $evidence->complaint);
    }
}
