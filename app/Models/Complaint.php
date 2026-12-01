<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'complaint_number',
        'order_id',
        'buyer_id',
        'store_id',
        'category',
        'subject',
        'description',
        'status',
        'seller_response',
        'seller_responded_at',
        'resolution_type',
        'admin_decision',
        'resolved_by',
        'escalated_at',
        'resolved_at',
    ];

    protected $casts = [
        'seller_responded_at' => 'datetime',
        'escalated_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public const CATEGORIES = [
        'barang_tidak_sesuai' => 'Barang Tidak Sesuai Pesanan',
        'barang_rusak' => 'Barang Rusak atau Cacat',
        'barang_kurang' => 'Barang Tidak Lengkap',
        'belum_diterima' => 'Pesanan Belum Diterima',
        'kendala_pengiriman' => 'Permasalahan Pengiriman',
        'lainnya' => 'Lainnya',
    ];

    public const SERVICE_CATEGORIES = [
        'hasil_tidak_sesuai' => 'Hasil Pekerjaan Tidak Sesuai',
        'pekerjaan_belum_selesai' => 'Pekerjaan Belum Selesai',
        'kualitas_tidak_sesuai' => 'Kualitas Layanan Tidak Sesuai',
        'penyedia_tidak_merespons' => 'Penyedia Jasa Tidak Merespons',
        'lainnya' => 'Lainnya',
    ];

    public static function categoriesForOrder(?Order $order): array
    {
        return ($order && $order->isServiceOrder()) ? self::SERVICE_CATEGORIES : self::CATEGORIES;
    }

    public const STATUS_LABELS = [
        'open' => 'Menunggu Respon Penjual',
        'responded' => 'Ditanggapi Penjual',
        'escalated' => 'Dalam Mediasi Admin',
        'resolved' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    public const RESOLUTION_TYPES = [
        'replacement' => 'Penggantian Barang',
        'missing_item' => 'Pengiriman Barang yang Kurang',
        'return_item' => 'Pengembalian Barang',
        'refund_recommended' => 'Rekomendasi Pengembalian Dana',
        'other' => 'Penyelesaian Lainnya',
        'accepted_by_buyer' => 'Solusi Diterima Pembeli',
        'rejected' => 'Komplain Ditolak',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ComplaintHistory::class)->orderBy('created_at', 'asc')->orderBy('id', 'asc');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getResolutionLabelAttribute(): ?string
    {
        if (! $this->resolution_type) {
            return null;
        }
        return self::RESOLUTION_TYPES[$this->resolution_type] ?? ucfirst(str_replace('_', ' ', $this->resolution_type));
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isResponded(): bool
    {
        return $this->status === 'responded';
    }

    public function isEscalated(): bool
    {
        return $this->status === 'escalated';
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['resolved', 'rejected', 'cancelled'], true);
    }

    /**
     * Catat audit history append-only.
     */
    public function recordHistory(int $userId, string $action, ?string $oldStatus, string $newStatus, ?string $notes = null): ComplaintHistory
    {
        return $this->histories()->create([
            'user_id' => $userId,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
