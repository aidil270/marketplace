<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SellerDeliveryStartedNotification extends Notification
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
        $storeName = $this->order->store?->name ?? 'Penjual';

        return [
            'title' => 'Pesanan Sedang Diantar',
            'message' => "Pesanan Anda dari {$storeName} sedang diantar langsung oleh penjual.",
            'type' => 'info',
            'url' => "/pesanan/{$this->order->id}",
            'icon' => 'truck',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
        ];
    }
}
