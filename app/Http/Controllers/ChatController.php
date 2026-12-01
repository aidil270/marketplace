<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Tampilkan halaman percakapan pembeli (dua panel pada desktop).
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = $user->buyerConversations()
            ->with(['store', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at');

        if ($search = $request->query('q')) {
            $query->whereHas('store', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
        }

        $conversations = $query->get();

        $activeConversation = null;
        $contextProduct = null;
        $contextOrder = null;

        // Jika ada parameter percakapan aktif yang dipilih
        $conversationId = $request->query('conversation_id') ?: $request->query('c');
        if ($conversationId) {
            $activeConversation = Conversation::where('id', (int) $conversationId)
                ->with(['store', 'latestMessage'])
                ->first();

            if ($activeConversation && !$activeConversation->isParticipant($user)) {
                abort(403, 'Anda tidak memiliki hak untuk melihat percakapan ini.');
            }
        } elseif ($conversations->isNotEmpty()) {
            $activeConversation = $conversations->first();
        }

        // Cek konteks produk jika ada
        if ($productId = $request->query('product_id')) {
            $contextProduct = Product::find($productId);
            if ($contextProduct && $activeConversation && $contextProduct->store_id !== $activeConversation->store_id) {
                $contextProduct = null;
            }
        }

        // Cek konteks pesanan jika ada
        if ($orderId = $request->query('order_id')) {
            $contextOrder = Order::with('items')->find($orderId);
            if ($contextOrder && ($contextOrder->user_id !== $user->id || ($activeConversation && $contextOrder->store_id !== $activeConversation->store_id))) {
                $contextOrder = null;
            }
        }

        // Ambil riwayat pesan untuk percakapan aktif
        $activeMessages = collect();
        if ($activeConversation) {
            $activeMessages = $activeConversation->messages()
                ->with(['sender', 'product', 'order'])
                ->orderBy('id', 'asc')
                ->take(100)
                ->get();

            // Tandai pesan dari toko sebagai telah dibaca
            $activeConversation->messages()
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return view('chat.index', compact(
            'conversations',
            'activeConversation',
            'activeMessages',
            'contextProduct',
            'contextOrder'
        ));
    }

    /**
     * Memulai percakapan dengan toko (dari halaman produk, toko, atau pesanan).
     */
    public function start(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'store_id' => 'required|integer',
            'product_id' => 'nullable|integer',
            'order_id' => 'nullable|integer',
        ]);

        $store = Store::where('is_active', true)
            ->where('verification_status', 'approved')
            ->find($validated['store_id']);
        if (!$store) {
            abort(404, 'Toko tidak ditemukan atau sedang tidak aktif.');
        }

        // Cegah chat toko milik sendiri
        if ($store->user_id === $user->id) {
            abort(403, 'Anda tidak dapat mengirim pesan ke toko milik Anda sendiri.');
        }

        // Validasi konteks produk bila dikirim
        $productId = null;
        if (! empty($validated['product_id'])) {
            $product = Product::find($validated['product_id']);
            if ($product && $product->store_id === $store->id) {
                $productId = $product->id;
            }
        }

        // Validasi konteks pesanan bila dikirim
        $orderId = null;
        if (! empty($validated['order_id'])) {
            $order = Order::find($validated['order_id']);
            if ($order && $order->user_id === $user->id && $order->store_id === $store->id) {
                $orderId = $order->id;
            }
        }

        // Ambil atau buat percakapan utama (unique buyer_id & store_id)
        $conversation = Conversation::firstOrCreate(
            ['buyer_id' => $user->id, 'store_id' => $store->id],
            ['last_message_at' => now()]
        );

        return redirect()->route('chat.index', array_filter([
            'conversation_id' => $conversation->id,
            'product_id' => $productId,
            'order_id' => $orderId,
        ]));
    }

    /**
     * Kirim pesan baru ke dalam percakapan.
     */
    public function sendMessage(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $conversation->isParticipant($user)) {
            abort(403, 'Anda tidak memiliki hak untuk mengirim pesan pada percakapan ini.');
        }

        $validated = $request->validate([
            'idempotency_key' => 'nullable|string|max:64',
            'message' => 'nullable|string|max:2000',
            'body' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp|mimetypes:image/jpeg,image/png,image/webp|max:2048',
            'product_id' => 'nullable|exists:products,id',
            'order_id' => 'nullable|exists:orders,id',
        ], [
            'message.max' => 'Pesan maksimal 2000 karakter.',
            'body.max' => 'Pesan maksimal 2000 karakter.',
            'attachment.mimes' => 'Format foto hanya mendukung JPG, JPEG, PNG, atau WEBP.',
            'attachment.max' => 'Ukuran foto maksimal 2 MB.',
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
                        'sender_type' => ($existingMessage->sender_id === $conversation->buyer_id) ? 'buyer' : 'seller',
                        'is_mine' => $existingMessage->sender_id === $user->id,
                        'message' => $existingMessage->body,
                        'attachment_url' => $existingMessage->attachment_path ? route('chat.attachment', $existingMessage->id) : null,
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
                            'url' => route('orders.show', $existingMessage->order->id),
                        ] : null,
                        'read_at' => $existingMessage->read_at ? $existingMessage->read_at->format('H:i') : null,
                        'created_at' => $existingMessage->created_at->format('H:i'),
                    ],
                ]);
            }
        }

        $body = trim($validated['message'] ?? $validated['body'] ?? '');
        $messageType = 'text';

        // Validasi isi pesan
        if ($request->hasFile('attachment')) {
            $messageType = 'image';
        } elseif (! empty($validated['product_id'])) {
            $messageType = 'product';
        } elseif (! empty($validated['order_id'])) {
            $messageType = 'order';
        } else {
            // Jika pesan teks biasa, tidak boleh kosong
            if (empty($body)) {
                return response()->json(['error' => 'Pesan atau lampiran tidak boleh kosong.'], 422);
            }
        }

        // Validasi konteks produk jika ada
        $productId = null;
        if (! empty($validated['product_id'])) {
            $product = Product::find($validated['product_id']);
            if (! $product || $product->store_id !== $conversation->store_id) {
                return response()->json(['error' => 'Produk tidak berasal dari toko ini.'], 422);
            }
            $productId = $product->id;
        }

        // Validasi konteks pesanan jika ada
        $orderId = null;
        if (! empty($validated['order_id'])) {
            $order = Order::find($validated['order_id']);
            if (! $order || $order->user_id !== $conversation->buyer_id || $order->store_id !== $conversation->store_id) {
                abort(403, 'Pesanan tidak valid untuk percakapan ini.');
            }
            $orderId = $order->id;
        }

        $attachmentPath = null;
        $attachmentMime = null;
        $attachmentSize = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentMime = $file->getClientMimeType() ?: $file->getMimeType();
            $attachmentSize = $file->getSize();
            $attachmentPath = $file->store("chat-attachments/{$conversation->id}", 'private');
        }

        $message = DB::transaction(function () use (
            $conversation,
            $user,
            $idempotencyKey,
            $messageType,
            $body,
            $attachmentPath,
            $attachmentMime,
            $attachmentSize,
            $productId,
            $orderId
        ) {
            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'idempotency_key' => $idempotencyKey,
                'sender_id' => $user->id,
                'message_type' => $messageType,
                'body' => $body ?: null,
                'attachment_path' => $attachmentPath,
                'attachment_mime_type' => $attachmentMime,
                'attachment_size' => $attachmentSize,
                'product_id' => $productId,
                'order_id' => $orderId,
                'read_at' => null,
            ]);

            $conversation->update(['last_message_at' => now()]);

            return $msg;
        });

        if ($request->wantsJson() || $request->ajax()) {
            $message->load(['sender', 'product', 'order']);
            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'type' => $message->message_type,
                    'sender_type' => ($message->sender_id === $conversation->buyer_id) ? 'buyer' : 'seller',
                    'is_mine' => $message->sender_id === $user->id,
                    'message' => $message->body,
                    'attachment_url' => $message->attachment_path ? route('chat.attachment', $message->id) : null,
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
                        'url' => route('orders.show', $message->order->id),
                    ] : null,
                    'read_at' => null,
                    'created_at' => $message->created_at->format('H:i'),
                ],
            ]);
        }

        return redirect()->route('chat.index', ['conversation_id' => $conversation->id]);
    }

    /**
     * Endpoint polling AJAX untuk mengambil pesan baru yang belum ada di layar.
     */
    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $conversation->isParticipant($user)) {
            abort(403, 'Akses ditolak.');
        }

        $query = $conversation->messages()
            ->with(['sender', 'product', 'order'])
            ->orderBy('id', 'asc');

        if ($afterId = $request->query('after_id')) {
            $query->where('id', '>', (int) $afterId);
        }

        $newMessages = $query->take(50)->get();

        // Tandai pesan dari lawan bicara sebagai read jika ada pesan baru yang diambil
        if ($newMessages->isNotEmpty()) {
            $conversation->messages()
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->whereIn('id', $newMessages->pluck('id'))
                ->update(['read_at' => now()]);
        }

        $formatted = $newMessages->map(function ($msg) use ($user, $conversation) {
            return [
                'id' => $msg->id,
                'type' => $msg->message_type,
                'sender_type' => ($msg->sender_id === $conversation->buyer_id) ? 'buyer' : 'seller',
                'is_mine' => $msg->sender_id === $user->id,
                'message' => $msg->body,
                'attachment_url' => $msg->attachment_path ? route('chat.attachment', $msg->id) : null,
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
                    'url' => route('orders.show', $msg->order->id),
                ] : null,
                'read_at' => $msg->read_at ? $msg->read_at->format('H:i') : null,
                'created_at' => $msg->created_at->format('H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'messages' => $formatted,
            'last_id' => $newMessages->last()?->id ?? (int) $request->query('after_id', 0),
        ]);
    }

    /**
     * Tandai seluruh pesan dalam percakapan yang ditujukan ke user sebagai telah dibaca.
     */
    public function markAsRead(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $conversation->isParticipant($user)) {
            abort(403, 'Akses ditolak.');
        }

        $affected = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true, 'marked' => $affected]);
    }

    /**
     * Streaming file foto lampiran percakapan secara terproteksi.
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
