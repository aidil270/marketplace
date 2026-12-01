<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SellerDeliveryArrivedNotification extends Notification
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
            'title' => 'Pesanan Telah Diantar oleh Penjual',
            'message' => 'Penjual telah menandai pesanan Anda sebagai sudah diantar. Silakan konfirmasi apabila pesanan telah diterima.',
            'type' => 'info',
            'url' => "/pesanan/{$this->order->id}",
            'icon' => 'check-circle',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
        ];
    }
}
