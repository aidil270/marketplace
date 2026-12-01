<?php

namespace App\Models;

use App\Services\PublicMediaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'review_id',
        'image_path',
    ];

    public function getImagePathAttribute(?string $value): ?string
    {
        return PublicMediaService::url($value);
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
