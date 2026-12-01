<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderCancelledNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
        public string $reason = 'Pesanan telah dibatalkan atau kedaluwarsa.'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pesanan Dibatalkan',
            'message' => "Pesanan {$this->order->invoice_number} dibatalkan: {$this->reason}",
            'type' => 'danger',
            'url' => "/pesanan/{$this->order->invoice_number}",
            'icon' => 'x-circle',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
        ];
    }
}
