<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SellerChatController extends Controller
{
    /**
     * Display seller conversations list and active conversation.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $store = $user->store;

        abort_if(!$store, 403, 'Anda belum memiliki toko terdaftar.');

        $conversations = Conversation::where('store_id', $store->id)
            ->with(['buyer', 'latestMessage'])
            ->latest('last_message_at')
            ->get();

        $activeConversation = null;
        $activeMessages = collect();

        $convId = $request->query('conversation_id') ?: $request->query('c');
        if ($convId) {
            $activeConversation = Conversation::where('id', $convId)
                ->where('store_id', $store->id)
                ->with(['buyer', 'store'])
                ->first();

            if ($activeConversation) {
                // Mark unread messages from buyer as read
                Message::where('conversation_id', $activeConversation->id)
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);

                $activeMessages = $activeConversation->messages()
                    ->with(['sender', 'product', 'order'])
                    ->oldest()
                    ->get();
            }
        } elseif ($conversations->isNotEmpty()) {
            $activeConversation = $conversations->first();
            
            // Mark unread messages as read
            Message::where('conversation_id', $activeConversation->id)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $activeMessages = $activeConversation->messages()
                ->with(['sender', 'product', 'order'])
                ->oldest()
                ->get();
        }

        return view('seller.chat.index', compact('store', 'conversations', 'activeConversation', 'activeMessages'));
    }

    /**
     * Send message from seller to buyer.
     */
    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $conversation->isParticipant($user)) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'idempotency_key' => 'nullable|string|max:64',
            'message' => 'nullable|string|max:2000',
            'body' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,webp|mimetypes:image/jpeg,image/png,image/webp|max:2048',
        ]);

        $idempotencyKey = $validated['idempotency_key'] ?? null;
        if ($idempotencyKey) {
            $existingMessage = Message::where('conversation_id', $conversation->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingMessage) {
                $existingMessage->load(['sender', 'product', 'order']);
                return response()->json([
                    'success' => true,
                    'message' => [
                        'id' => $existingMessage->id,
                        'type' => $existingMessage->message_type,
                        'sender_type' => 'seller',
                        'is_mine' => true,
                        'message' => $existingMessage->body,
                        'attachment_url' => $existingMessage->attachment_path ? route('seller.chat.attachment', $existingMessage->id) : null,
                        'attachment_name' => basename($existingMessage->attachment_path ?? ''),
                        'product' => $existingMessage->product ? [
                            'id' => $existingMessage->product->id,
                            'name' => $existingMessage->product->name,
                            'price' => $existingMessage->product->price,
                            'formatted_price' => 'Rp ' . number_format($existingMessage->product->price, 0, ',', '.'),
                            'image' => $existingMessage->product->primary_image_url ?? $existingMessage->product->image_url ?? asset('images/placeholder-product.png'),
                            'url' => route('products.show', $existingMessage->product->slug ?? $existingMessage->product->id),
                        ] : null,
                        'order' => $existingMessage->order ? [
                            'id' => $existingMessage->order->id,
                            'order_number' => $existingMessage->order->invoice_number,
                            'total_amount' => $existingMessage->order->total_amount,
                            'formatted_total' => 'Rp ' . number_format($existingMessage->order->total_amount, 0, ',', '.'),
                            'status' => $existingMessage->order->status,
                            'url' => route('seller.orders.show', $existingMessage->order->invoice_number),
                        ] : null,
                        'read_at' => $existingMessage->read_at ? $existingMessage->read_at->format('H:i') : null,
                        'created_at' => $existingMessage->created_at->format('H:i'),
                        'created_at_human' => $existingMessage->created_at->diffForHumans(),
                    ],
                ]);
            }
        }

        $body = trim($validated['message'] ?? $validated['body'] ?? '');

        if (empty($body) && !$request->hasFile('attachment')) {
            return response()->json([
                'success' => false,
                'message' => 'Pesan atau lampiran gambar tidak boleh kosong.'
            ], 422);
        }

        $attachmentPath = null;
        $attachmentMime = null;
        $attachmentSize = null;
        $type = 'text';

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = $file->store("chat-attachments/{$conversation->id}", 'private');
            $attachmentMime = $file->getClientMimeType() ?: $file->getMimeType();
            $attachmentSize = $file->getSize();
            $type = 'image';
        }

        $message = DB::transaction(function () use (
            $conversation,
            $user,
            $idempotencyKey,
            $type,
            $body,
            $attachmentPath,
            $attachmentMime,
            $attachmentSize
        ) {
            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'idempotency_key' => $idempotencyKey,
                'sender_id' => $user->id,
                'message_type' => $type,
                'body' => $body ?: null,
                'attachment_path' => $attachmentPath,
                'attachment_mime_type' => $attachmentMime,
                'attachment_size' => $attachmentSize,
            ]);

            $conversation->update([
                'last_message_at' => now(),
            ]);

            return $msg;
        });

        $message->load(['sender', 'product', 'order']);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'type' => $message->message_type,
                'sender_type' => 'seller',
                'is_mine' => true,
                'message' => $message->body,
                'attachment_url' => $message->attachment_path ? route('seller.chat.attachment', $message->id) : null,
                'attachment_name' => basename($message->attachment_path ?? ''),
                'product' => $message->product ? [
                    'id' => $message->product->id,
                    'name' => $message->product->name,
                    'price' => $message->product->price,
                    'formatted_price' => 'Rp ' . number_format($message->product->price, 0, ',', '.'),
                    'image' => $message->product->primary_image_url ?? $message->product->image_url ?? asset('images/placeholder-product.png'),
                    'url' => route('products.show', $message->product->slug ?? $message->product->id),
                ] : null,
                'order' => $message->order ? [
                    'id' => $message->order->id,
                    'order_number' => $message->order->invoice_number,
                    'total_amount' => $message->order->total_amount,
                    'formatted_total' => 'Rp ' . number_format($message->order->total_amount, 0, ',', '.'),
                    'status' => $message->order->status,
                    'url' => route('seller.orders.show', $message->order->invoice_number),
                ] : null,
                'read_at' => null,
                'created_at' => $message->created_at->format('H:i'),
                'created_at_human' => $message->created_at->diffForHumans(),
            ],
        ]);
    }

    /**
     * Poll messages for seller with after_id filter.
     */
    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $conversation->isParticipant($user)) {
            abort(403, 'Akses ditolak.');
        }

        $afterId = $request->query('after_id', 0);

        $messages = $conversation->messages()
            ->with(['sender', 'product', 'order'])
            ->when($afterId > 0, function ($query) use ($afterId) {
                $query->where('id', '>', $afterId);
            })
            ->oldest()
            ->get();

        // Mark incoming messages as read
        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $formatted = $messages->map(function ($msg) use ($user) {
            $isMine = ($msg->sender_id === $user->id);

            return [
                'id' => $msg->id,
                'type' => $msg->message_type,
                'sender_type' => $isMine ? 'seller' : 'buyer',
                'is_mine' => $isMine,
                'message' => $msg->body,
                'attachment_url' => $msg->attachment_path ? route('seller.chat.attachment', $msg->id) : null,
                'attachment_name' => basename($msg->attachment_path ?? ''),
                'product' => $msg->product ? [
                    'id' => $msg->product->id,
                    'name' => $msg->product->name,
                    'price' => $msg->product->price,
                    'formatted_price' => 'Rp ' . number_format($msg->product->price, 0, ',', '.'),
                    'image' => $msg->product->primary_image_url ?? $msg->product->image_url ?? asset('images/placeholder-product.png'),
                    'url' => route('products.show', $msg->product->slug ?? $msg->product->id),
                ] : null,
                'order' => $msg->order ? [
                    'id' => $msg->order->id,
                    'order_number' => $msg->order->invoice_number,
                    'total_amount' => $msg->order->total_amount,
                    'formatted_total' => 'Rp ' . number_format($msg->order->total_amount, 0, ',', '.'),
                    'status' => $msg->order->status,
                    'url' => route('seller.orders.show', $msg->order->invoice_number),
                ] : null,
                'read_at' => $msg->read_at ? $msg->read_at->format('H:i') : null,
                'created_at' => $msg->created_at->format('H:i'),
                'created_at_human' => $msg->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'success' => true,
            'messages' => $formatted,
        ]);
    }

    /**
     * Mark conversation messages as read.
     */
    public function markAsRead(Conversation $conversation): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $conversation->isParticipant($user)) {
            abort(403, 'Akses ditolak.');
        }

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    /**
     * Stream attachment securely.
     */
    public function attachment(Message $message)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user) {
            abort(401);
        }

        $conversation = $message->conversation;
        if (! $conversation || ! $conversation->isParticipant($user)) {
            abort(403, 'Anda tidak memiliki hak untuk melihat lampiran ini.');
        }

        if (! $message->attachment_path || ! Storage::disk('private')->exists($message->attachment_path)) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        $mime = $message->attachment_mime_type ?: (Storage::disk('private')->exists($message->attachment_path) ? Storage::disk('private')->mimeType($message->attachment_path) : 'image/jpeg');

        return Storage::disk('private')->response(
            $message->attachment_path,
            null,
            ['Content-Type' => $mime]
        );
    }
}
