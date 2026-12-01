<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintResolvedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Complaint $complaint,
        public string $recipientRole = 'buyer' // 'buyer' or 'seller'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $resolution = $this->complaint->resolution_label ?? 'Diselesaikan';
        $url = $this->recipientRole === 'seller' 
            ? "/penjual/komplain/{$this->complaint->id}" 
            : "/komplain/{$this->complaint->id}";

        return [
            'title' => 'Komplain Berhasil Diselesaikan',
            'message' => "Komplain {$this->complaint->complaint_number} telah diselesaikan oleh Admin. Solusi: {$resolution}.",
            'type' => 'success',
            'url' => $url,
            'icon' => 'check-circle',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
