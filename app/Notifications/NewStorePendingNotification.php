<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewStorePendingNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Store $store,
        public bool $isReapply = false
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $action = $this->isReapply ? 'mengajukan ulang verifikasi' : 'mendaftar dan menunggu verifikasi';

        return [
            'title' => $this->isReapply ? 'Pengajuan Ulang Verifikasi Toko' : 'Permohonan Toko Baru Menunggu Verifikasi',
            'message' => "Toko '{$this->store->name}' ({$this->store->city}) {$action}. Silakan periksa kelayakan toko.",
            'type' => 'warning',
            'url' => "/admin/toko/{$this->store->id}",
            'icon' => 'store',
            'store_id' => $this->store->id,
            'is_reapply' => $this->isReapply,
        ];
    }
}
