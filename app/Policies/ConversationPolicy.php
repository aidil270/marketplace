<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Hak melihat percakapan (Hanya pembeli atau penjual pemilik toko terkait).
     * Admin tidak memiliki akses membaca percakapan pribadi.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->isParticipant($user);
    }

    /**
     * Hak mengirim pesan ke percakapan.
     */
    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $conversation->isParticipant($user);
    }

    /**
     * Hak mengakses lampiran foto percakapan.
     */
    public function viewAttachment(User $user, Message $message): bool
    {
        $conversation = $message->conversation;
        if (! $conversation) {
            return false;
        }

        return $conversation->isParticipant($user);
    }
}
