<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StoreVerificationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Store $store,
        public string $status, // 'approved' atau 'rejected'
        public ?string $rejectionReason = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($this->status === 'approved') {
            return [
                'title' => 'Selamat! Verifikasi Toko Disetujui',
                'message' => "Toko Anda '{$this->store->name}' telah resmi disetujui oleh admin. Sekarang produk Anda sudah aktif dan tampil di katalog marketplace.",
                'type' => 'success',
                'url' => '/penjual',
                'icon' => 'store',
                'status' => 'approved',
            ];
        }

        $reason = $this->rejectionReason ?: 'Data profil toko belum memenuhi persyaratan verifikasi.';

        return [
            'title' => 'Verifikasi Toko Ditolak',
            'message' => "Permohonan verifikasi toko '{$this->store->name}' ditolak: {$reason}. Silakan perbaiki profil toko Anda lalu ajukan ulang.",
            'type' => 'danger',
            'url' => '/penjual/toko',
            'icon' => 'x-circle',
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ];
    }
}
