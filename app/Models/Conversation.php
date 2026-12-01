<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'store_id',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * Hitung pesan yang belum dibaca untuk user atau role tertentu ('buyer'/'seller').
     *
     * @param \App\Models\User|string $userOrRole
     */
    public function unreadCountFor($userOrRole): int
    {
        if ($userOrRole instanceof User) {
            return $this->messages()
                ->whereNull('read_at')
                ->where('sender_id', '!=', $userOrRole->id)
                ->count();
        }

        if ($userOrRole === 'buyer') {
            return $this->messages()
                ->whereNull('read_at')
                ->where('sender_id', '!=', $this->buyer_id)
                ->count();
        }

        if ($userOrRole === 'seller') {
            return $this->messages()
                ->whereNull('read_at')
                ->where('sender_id', '=', $this->buyer_id)
                ->count();
        }

        return 0;
    }

    /**
     * Periksa apakah pengguna yang login merupakan partisipan percakapan ini.
     */
    public function isParticipant(User $user): bool
    {
        if ($user->id === $this->buyer_id) {
            return true;
        }

        if ($user->store && $user->store->id === $this->store_id) {
            return true;
        }

        return false;
    }

    /**
     * Ambil nama lawan bicara berdasarkan user yang sedang melihat.
     */
    public function getInterlocutorName(User $user): string
    {
        if ($user->id === $this->buyer_id) {
            return $this->store?->name ?? 'Toko';
        }

        return $this->buyer?->name ?? 'Pembeli';
    }
}
