<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewReviewNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Review $review
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $product = $this->review->product;
        $productName = $product ? $product->name : 'Produk Anda';

        return [
            'title' => 'Ulasan Baru Diterima',
            'message' => "Pembeli memberikan ulasan bintang {$this->review->rating} untuk produk '{$productName}'.",
            'type' => 'info',
            'url' => $product ? "/penjual/produk/{$product->id}/edit" : "/penjual",
            'icon' => 'star',
            'review_id' => $this->review->id,
            'rating' => $this->review->rating,
        ];
    }
}
