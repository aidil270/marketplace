<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    public const LISTING_PHYSICAL = 'physical';
    public const LISTING_SERVICE = 'service';

    public const PRICING_UNITS = [
        'per_job' => 'Per pekerjaan',
        'per_hour' => 'Per jam',
        'per_day' => 'Per hari',
        'per_session' => 'Per sesi',
        'per_package' => 'Per paket',
    ];

    public const PRICING_UNIT_SHORT = [
        'per_job' => 'pekerjaan',
        'per_hour' => 'jam',
        'per_day' => 'hari',
        'per_session' => 'sesi',
        'per_package' => 'paket',
    ];

    public const SERVICE_MODES = [
        'online' => 'Online / Digital',
        'onsite_customer' => 'Datang ke lokasi pelanggan',
        'at_provider' => 'Pelanggan datang ke lokasi penyedia jasa',
    ];

    public const SERVICE_AVAILABILITIES = [
        'available' => 'Tersedia',
        'busy' => 'Penuh / Antrean',
        'unavailable' => 'Tidak Tersedia',
    ];

    protected $fillable = [
        'store_id',
        'category_id',
        'listing_type',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'weight',
        'service_mode',
        'pricing_unit',
        'service_duration_min',
        'service_duration_max',
        'service_duration_unit',
        'service_scope',
        'service_area',
        'service_terms',
        'service_availability',
        'is_active',
        'is_featured',
    ];

    protected $attributes = [
        'listing_type' => self::LISTING_PHYSICAL,
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'weight' => 'integer',
            'service_duration_min' => 'integer',
            'service_duration_max' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'permanently_deleted_at' => 'datetime',
        ];
    }

    public function isPermanentlyDeleted(): bool
    {
        return $this->permanently_deleted_at !== null;
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['is_primary' => 'max', 'id' => 'min'], function ($query) {
            $query->where('is_primary', true);
        });
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getAverageRatingAttribute(): float
    {
        if (array_key_exists('reviews_avg_rating', $this->attributes)) {
            $avg = $this->attributes['reviews_avg_rating'];
            return $avg !== null ? round((float) $avg, 1) : 5.0;
        }

        return round((float) $this->reviews()->avg('rating') ?: 5.0, 1);
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $path = $this->primaryImage?->image_path ?? $this->images->first()?->image_path;
        if (! $path) {
            return asset('images/placeholder-product.png');
        }

        return str_starts_with($path, 'http') ? $path : asset($path);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->primary_image_url;
    }

    public function isService(): bool
    {
        return $this->listing_type === self::LISTING_SERVICE;
    }

    public function isPhysical(): bool
    {
        return ! $this->isService();
    }

    public function isNewListing(): bool
    {
        return $this->created_at !== null && $this->created_at->gte(now()->subDays(7));
    }

    public function requiresServiceLocation(): bool
    {
        return $this->isService() && in_array($this->service_mode, ['onsite_customer', 'at_provider'], true);
    }

    public function getPricingUnitLabelAttribute(): ?string
    {
        if (! $this->isService() || ! $this->pricing_unit) {
            return null;
        }

        return self::PRICING_UNITS[$this->pricing_unit] ?? $this->pricing_unit;
    }

    public function getPricingUnitShortLabelAttribute(): ?string
    {
        if (! $this->isService() || ! $this->pricing_unit) {
            return null;
        }

        return self::PRICING_UNIT_SHORT[$this->pricing_unit] ?? $this->pricing_unit;
    }

    public function getServiceModeLabelAttribute(): ?string
    {
        if (! $this->isService() || ! $this->service_mode) {
            return null;
        }

        return self::SERVICE_MODES[$this->service_mode] ?? $this->service_mode;
    }

    public function getServiceEstimateLabelAttribute(): ?string
    {
        if (! $this->isService() || ! $this->service_duration_min || ! $this->service_duration_max) {
            return null;
        }

        $unit = $this->service_duration_unit ?: 'hari';
        if ($this->service_duration_min === $this->service_duration_max) {
            return "{$this->service_duration_min} {$unit}";
        }

        return "{$this->service_duration_min}–{$this->service_duration_max} {$unit}";
    }

    public function getServiceAvailabilityLabelAttribute(): string
    {
        $status = $this->service_availability ?: 'available';

        return self::SERVICE_AVAILABILITIES[$status] ?? 'Tersedia';
    }

    public function scopePhysical($query)
    {
        return $query->where('listing_type', '!=', self::LISTING_SERVICE);
    }

    public function scopeService($query)
    {
        return $query->where('listing_type', self::LISTING_SERVICE);
    }

    public function scopeWithCompletedSales($query)
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('products.*');
        }

        return $query->selectSub(function ($sub) {
            $sub->from('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereColumn('order_items.product_id', 'products.id')
                ->where('orders.status', 'completed')
                ->selectRaw("CASE WHEN products.listing_type = 'service' THEN COUNT(DISTINCT order_items.order_id) ELSE COALESCE(SUM(order_items.quantity), 0) END");
        }, 'completed_sales_count');
    }

    public function scopeHasCompletedSales($query)
    {
        return $query->whereHas('orderItems.order', function ($oq) {
            $oq->where('status', 'completed');
        });
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->whereNull('products.permanently_deleted_at')
            ->where(function ($q) {
                $q->where(function ($pq) {
                    $pq->where('listing_type', '!=', self::LISTING_SERVICE)
                        ->where(function ($sq) {
                            $sq->where('stock', '>', 0)
                                ->orWhereHas('variants', function ($vq) {
                                    $vq->where('stock', '>', 0);
                                });
                        });
                })->orWhere(function ($jq) {
                    $jq->where('listing_type', self::LISTING_SERVICE)
                        ->where(function ($aq) {
                            $aq->whereNull('service_availability')
                                ->orWhere('service_availability', 'available');
                        });
                });
            })
            ->whereHas('store', function ($sq) {
                $sq->where('is_active', true)
                    ->where('verification_status', 'approved')
                    ->whereHas('user', function ($uq) {
                        $uq->whereNull('deleted_at')
                            ->where('is_active', true);
                    });
            });
    }

    public function getReviewsCountAttribute(): int
    {
        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) $this->attributes['reviews_count'];
        }

        return $this->reviews()->count();
    }
}
