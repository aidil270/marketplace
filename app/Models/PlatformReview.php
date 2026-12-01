<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformReview extends Model
{
    use HasFactory;

    public const ALLOWED_TAGS = [
        'Website mudah digunakan',
        'Pembayaran mudah',
        'Pelayanan baik',
        'Tampilan menarik',
        'Proses cepat',
        'Perlu ditingkatkan',
    ];

    public const RATING_LABELS = [
        1 => 'Sangat tidak puas',
        2 => 'Tidak puas',
        3 => 'Cukup puas',
        4 => 'Puas',
        5 => 'Sangat puas',
    ];

    protected $fillable = [
        'user_id',
        'order_id',
        'rating',
        'feedback_tags',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'feedback_tags' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getRatingLabelAttribute(): string
    {
        return self::RATING_LABELS[$this->rating] ?? '';
    }
}
