<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintSubmittedNotification extends Notification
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
        $invoice = $this->complaint->order?->invoice_number ?? '-';

        return [
            'title' => 'Komplain Pesanan Baru',
            'message' => "Komplain baru {$this->complaint->complaint_number} diajukan untuk pesanan {$invoice}.",
            'type' => 'warning',
            'url' => "/penjual/komplain/{$this->complaint->id}",
            'icon' => 'alert-circle',
            'complaint_id' => $this->complaint->id,
            'complaint_number' => $this->complaint->complaint_number,
        ];
    }
}
