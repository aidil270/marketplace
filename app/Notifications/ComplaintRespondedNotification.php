<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintRespondedNotification extends Notification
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
            'title' => 'Tanggapan Penjual Diterima',
            'message' => "Penjual telah menanggapi komplain {$this->complaint->complaint_number}. Silakan periksa solusinya.",
            'type' => 'info',
            'url' => "/komplain/{$this->complaint->id}",
            'icon' => 'chat-alt',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
