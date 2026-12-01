<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintEscalatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Complaint $complaint,
        public string $recipientRole = 'admin' // 'admin' or 'seller'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($this->recipientRole === 'admin') {
            return [
                'title' => 'Eskalasi Komplain Membutuhkan Mediasi',
                'message' => "Komplain {$this->complaint->complaint_number} telah dieskalasi ke admin dan memerlukan peninjauan serta keputusan mediasi.",
                'type' => 'warning',
                'url' => "/admin/komplain/{$this->complaint->id}",
                'icon' => 'alert-circle',
                'complaint_id' => $this->complaint->id,
                'complaint_number' => $this->complaint->complaint_number,
            ];
        }

        return [
            'title' => 'Komplain Dieskalasi ke Admin',
            'message' => "Pembeli telah meneruskan komplain {$this->complaint->complaint_number} ke Admin untuk dilakukan mediasi.",
            'type' => 'warning',
            'url' => "/penjual/komplain/{$this->complaint->id}",
            'icon' => 'alert-circle',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
