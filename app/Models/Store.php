<?php

namespace App\Models;

use App\Services\PublicMediaService;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo',
        'banner',
        'city',
        'phone',
        'address',
        'is_active',
        'suspension_reason',
        'verification_status',
        'custom_commission_percent',
        'verified_at',
        'verified_by',
        'rejection_reason',
        'seller_delivery_enabled',
        'seller_delivery_fee',
        'seller_delivery_areas',
        'seller_delivery_estimate_min',
        'seller_delivery_estimate_max',
        'seller_delivery_estimate_unit',
        'seller_delivery_note',
    ];

    protected $attributes = [
        'is_active' => true,
        'verification_status' => 'pending',
        'seller_delivery_enabled' => false,
        'seller_delivery_fee' => 0,
        'seller_delivery_estimate_unit' => 'jam',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
            'permanently_deleted_at' => 'datetime',
            'custom_commission_percent' => 'decimal:2',
            'seller_delivery_enabled' => 'boolean',
            'seller_delivery_fee' => 'decimal:2',
            'seller_delivery_areas' => 'array',
            'seller_delivery_estimate_min' => 'integer',
            'seller_delivery_estimate_max' => 'integer',
        ];
    }

    public function isPermanentlyDeleted(): bool
    {
        return $this->permanently_deleted_at !== null;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return PublicMediaService::url($this->logo);
    }

    public function getBannerUrlAttribute(): ?string
    {
        return PublicMediaService::url($this->banner);
    }

    /**
     * Dapatkan persentase komisi efektif toko (override jika ada, jika tidak persentase global).
     */
    public function getEffectiveCommissionPercentAttribute(): float
    {
        if ($this->custom_commission_percent !== null) {
            return (float) $this->custom_commission_percent;
        }

        return (float) PlatformSetting::get('commission_percent', 5.0);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->verification_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->verification_status === 'rejected';
    }

    public function supportsSellerDelivery(): bool
    {
        return ! $this->trashed()
            && $this->is_active
            && $this->isApproved()
            && (bool) $this->seller_delivery_enabled;
    }

    public function supportsSellerDeliveryForCity(?string $city): bool
    {
        if (! $this->supportsSellerDelivery() || ! $city) {
            return false;
        }

        $normalizedTarget = mb_strtolower(trim($city));
        if ($normalizedTarget === '') {
            return false;
        }

        $areas = is_array($this->seller_delivery_areas) ? $this->seller_delivery_areas : [];

        foreach ($areas as $area) {
            if (mb_strtolower(trim((string) $area)) === $normalizedTarget) {
                return true;
            }
        }

        return false;
    }

    public function getSellerDeliveryEstimateLabelAttribute(): ?string
    {
        if (! $this->seller_delivery_estimate_min || ! $this->seller_delivery_estimate_max) {
            return null;
        }

        $unit = $this->seller_delivery_estimate_unit ?: 'jam';

        if ($this->seller_delivery_estimate_min === $this->seller_delivery_estimate_max) {
            return "{$this->seller_delivery_estimate_min} {$unit}";
        }

        return "{$this->seller_delivery_estimate_min}-{$this->seller_delivery_estimate_max} {$unit}";
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }
}
