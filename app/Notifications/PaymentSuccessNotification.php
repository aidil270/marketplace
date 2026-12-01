<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentSuccessNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pembayaran Berhasil Dikonfirmasi',
            'message' => "Pembayaran pesanan {$this->order->invoice_number} sebesar Rp " . number_format($this->order->final_amount, 0, ',', '.') . " telah berhasil diverifikasi.",
            'type' => 'success',
            'url' => "/pesanan/{$this->order->invoice_number}",
            'icon' => 'check-circle',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
        ];
    }
}
