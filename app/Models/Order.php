<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'order_type',
        'user_id',
        'store_id',
        'payment_group_id',
        'voucher_id',
        'total_amount',
        'shipping_cost',
        'shipping_method',
        'shipping_estimate',
        'shipping_snapshot',
        'service_mode',
        'service_location',
        'discount_amount',
        'final_amount',
        'commission_percent',
        'commission_amount',
        'seller_net',
        'status',
        'completed_at',
        'delivery_started_at',
        'seller_delivered_at',
        'service_started_at',
        'service_completed_at',
        'shipping_address',
        'notes',
    ];

    protected $attributes = [
        'order_type' => 'physical',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'delivery_started_at' => 'datetime',
            'seller_delivered_at' => 'datetime',
            'service_started_at' => 'datetime',
            'service_completed_at' => 'datetime',
            'shipping_snapshot' => 'array',
            'total_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'seller_net' => 'decimal:2',
        ];
    }

    public function isServiceOrder(): bool
    {
        return $this->order_type === 'service';
    }

    public function isSellerDelivery(): bool
    {
        return ! $this->isServiceOrder() && $this->shipping_method === 'seller_delivery';
    }

    public function getServiceModeLabelAttribute(): ?string
    {
        if (! $this->isServiceOrder() || ! $this->service_mode) {
            return null;
        }

        return Product::SERVICE_MODES[$this->service_mode] ?? $this->service_mode;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isServiceOrder()) {
            return match ($this->status) {
                'pending' => 'Menunggu Pembayaran',
                'processing' => 'Jasa Sedang Diproses',
                'shipped' => $this->service_completed_at
                    ? 'Pekerjaan Selesai — Menunggu Konfirmasi Pelanggan'
                    : 'Jasa Sedang Dikerjakan',
                'completed' => 'Pesanan Selesai',
                'cancelled' => 'Dibatalkan',
                default => ucfirst($this->status),
            };
        }

        if ($this->isSellerDelivery()) {
            return match ($this->status) {
                'pending' => 'Menunggu Pembayaran',
                'processing' => 'Sedang Diproses',
                'shipped' => $this->seller_delivered_at
                    ? 'Telah Diantar — Menunggu Konfirmasi Pembeli'
                    : 'Sedang Diantar oleh Penjual',
                'completed' => 'Pesanan Selesai',
                'cancelled' => 'Dibatalkan',
                default => ucfirst($this->status),
            };
        }

        return match ($this->status) {
            'pending' => 'Menunggu Pembayaran',
            'processing' => 'Sedang Diproses',
            'shipped' => 'Sedang Dikirim',
            'completed' => 'Pesanan Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function paymentGroup(): BelongsTo
    {
        return $this->belongsTo(PaymentGroup::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function platformReview(): HasOne
    {
        return $this->hasOne(PlatformReview::class);
    }

    public function complaint(): HasOne
    {
        return $this->hasOne(Complaint::class);
    }

    /**
     * Cek apakah pesanan memenuhi syarat untuk diajukan komplain.
     */
    public function canBeComplained(): bool
    {
        if ($this->complaint()->exists()) {
            return false;
        }

        if (in_array($this->status, ['processing', 'shipped'], true)) {
            return true;
        }

        if ($this->status === 'completed') {
            $completionDate = $this->completed_at ?? $this->shipment?->delivered_at;
            return $completionDate && $completionDate->isAfter(now()->subDays(7));
        }

        return false;
    }
}
