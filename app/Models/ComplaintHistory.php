<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'complaint_histories';

    protected $fillable = [
        'complaint_id',
        'user_id',
        'old_status',
        'new_status',
        'action',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public const ACTION_LABELS = [
        'submitted' => 'Komplain Diajukan',
        'seller_responded' => 'Penjual Menanggapi',
        'solution_accepted' => 'Solusi Diterima Pembeli',
        'escalated' => 'Dieskalasi ke Admin',
        'admin_resolved' => 'Diselesaikan oleh Admin',
        'admin_rejected' => 'Ditolak oleh Admin',
        'cancelled' => 'Dibatalkan oleh Pembeli',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? ucfirst(str_replace('_', ' ', $this->action));
    }
}
