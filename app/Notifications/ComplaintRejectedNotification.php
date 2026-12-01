<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintRejectedNotification extends Notification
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
        $url = $this->recipientRole === 'seller' 
            ? "/penjual/komplain/{$this->complaint->id}" 
            : "/komplain/{$this->complaint->id}";

        $message = $this->recipientRole === 'seller'
            ? "Komplain {$this->complaint->complaint_number} dari pembeli telah ditolak oleh Admin."
            : "Komplain {$this->complaint->complaint_number} telah ditolak oleh Admin setelah peninjauan bukti.";

        return [
            'title' => 'Komplain Ditolak oleh Admin',
            'message' => $message,
            'type' => 'danger',
            'url' => $url,
            'icon' => 'x-circle',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
