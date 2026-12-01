<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintCancelledNotification extends Notification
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
            'title' => 'Komplain Dibatalkan Pembeli',
            'message' => "Pembeli telah membatalkan komplain {$this->complaint->complaint_number}.",
            'type' => 'info',
            'url' => "/penjual/komplain/{$this->complaint->id}",
            'icon' => 'x-circle',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
