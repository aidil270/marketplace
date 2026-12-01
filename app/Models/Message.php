<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'idempotency_key',
        'sender_id',
        'message_type',
        'body',
        'attachment_path',
        'attachment_mime_type',
        'attachment_size',
        'product_id',
        'order_id',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isImage(): bool
    {
        return $this->message_type === 'image' || ! empty($this->attachment_path);
    }

    public function isProduct(): bool
    {
        return $this->message_type === 'product' && ! empty($this->product_id);
    }

    public function isOrder(): bool
    {
        return $this->message_type === 'order' && ! empty($this->order_id);
    }
}
