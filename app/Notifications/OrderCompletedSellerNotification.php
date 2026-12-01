<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderCompletedSellerNotification extends Notification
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
            'title' => 'Pesanan Selesai!',
            'message' => "Pesanan {$this->order->invoice_number} telah selesai diterima oleh pembeli. Pendapatan bersih Rp " . number_format($this->order->seller_net, 0, ',', '.') . " telah tercatat ke saldo toko Anda.",
            'type' => 'success',
            'url' => "/penjual/pesanan/{$this->order->invoice_number}",
            'icon' => 'check-circle',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
        ];
    }
}
