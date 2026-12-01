<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ServiceOrderStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Order $order,
        protected string $stage
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $storeName = $this->order->store->name ?? 'Penyedia Jasa';

        if ($this->stage === 'started') {
            return [
                'order_id' => $this->order->id,
                'invoice_number' => $this->order->invoice_number,
                'title' => 'Pengerjaan Jasa Dimulai',
                'message' => "{$storeName} telah memulai pengerjaan pesanan jasa #{$this->order->invoice_number}.",
                'url' => route('orders.show', $this->order->id),
                'type' => 'service_started',
            ];
        }

        return [
            'order_id' => $this->order->id,
            'invoice_number' => $this->order->invoice_number,
            'title' => 'Pekerjaan Jasa Selesai',
            'message' => "{$storeName} menandai pekerjaan jasa #{$this->order->invoice_number} telah selesai. Silakan periksa dan konfirmasi penyelesaian.",
            'url' => route('orders.show', $this->order->id),
            'type' => 'service_completed',
        ];
    }
}
