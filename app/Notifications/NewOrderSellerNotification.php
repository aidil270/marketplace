<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderSellerNotification extends Notification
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
            'title' => 'Pesanan Baru Siap Diproses!',
            'message' => "Ada pesanan baru {$this->order->invoice_number} senilai Rp " . number_format($this->order->total_amount, 0, ',', '.') . " yang telah lunas dibayar dan siap dikemas.",
            'type' => 'success',
            'url' => "/penjual/pesanan/{$this->order->invoice_number}",
            'icon' => 'shopping-bag',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
        ];
    }
}
