<?php

namespace App\Models;

use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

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
    ];

    protected $attributes = [
        'is_active' => true,
        'verification_status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
            'custom_commission_percent' => 'decimal:2',
        ];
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
