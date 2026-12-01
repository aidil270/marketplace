<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintSolutionAcceptedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Complaint $complaint
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Solusi Komplain Diterima',
            'message' => "Pembeli telah menerima solusi atas komplain {$this->complaint->complaint_number}. Komplain telah ditutup.",
            'type' => 'success',
            'url' => "/penjual/komplain/{$this->complaint->id}",
            'icon' => 'check-circle',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
