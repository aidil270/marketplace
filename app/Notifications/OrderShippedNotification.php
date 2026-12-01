<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderShippedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
        public string $courierName,
        public string $trackingNumber
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pesanan Sedang Dikirim',
            'message' => "Pesanan {$this->order->invoice_number} telah dikirim oleh penjual via {$this->courierName} dengan No. Resi: {$this->trackingNumber}.",
            'type' => 'info',
            'url' => "/pesanan/{$this->order->invoice_number}",
            'icon' => 'truck',
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
            'courier_name' => $this->courierName,
            'tracking_number' => $this->trackingNumber,
        ];
    }
}
