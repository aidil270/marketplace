<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected User $buyer;
    protected User $sellerUser;
    protected Store $store;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');

        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);

        $buyerRole = Role::where('slug', 'buyer')->first();
        $sellerRole = Role::where('slug', 'seller')->first();

        $this->buyer = User::factory()->create([
            'role_id' => $buyerRole->id,
            'is_active' => true,
        ]);

        $this->sellerUser = User::factory()->create([
            'role_id' => $sellerRole->id,
            'is_active' => true,
        ]);

        $this->store = Store::factory()->create([
            'user_id' => $this->sellerUser->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $this->product = Product::factory()->create([
            'store_id' => $this->store->id,
            'is_active' => true,
        ]);
    }

    /** Helper to create an order */
    protected function createOrder(User $buyer, Store $store, string $status = 'completed'): Order
    {
        $code = strtoupper(uniqid());
        $order = Order::create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'order_number' => 'ORD-' . $code,
            'invoice_number' => 'INV-' . $code,
            'status' => $status,
            'total_amount' => 150000,
            'shipping_cost' => 10000,
            'final_amount' => 160000,
            'grand_total' => 160000,
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'product_price' => 150000,
            'quantity' => 1,
            'subtotal' => 150000,
        ]);

        return $order;
    }

    // 1. Inisiasi & Navigasi
    public function test_guest_cannot_access_chat_index(): void
    {
        $response = $this->get(route('chat.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_buyer_can_start_chat_with_store(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('chat.start'), [
            'store_id' => $this->store->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('conversations', [
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
        ]);
    }

    public function test_message_sending_is_idempotent_with_same_key(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $key = 'idemp-test-' . uniqid();

        $response1 = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'idempotency_key' => $key,
            'message' => 'Pesan unik pertama',
        ]);
        $response1->assertOk()->assertJsonPath('success', true);

        $response2 = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'idempotency_key' => $key,
            'message' => 'Pesan unik pertama',
        ]);
        $response2->assertOk()->assertJsonPath('success', true);

        $this->assertEquals(1, Message::where('conversation_id', $conversation->id)->where('idempotency_key', $key)->count());
    }

    public function test_buyer_cannot_start_chat_with_their_own_store(): void
    {
        $response = $this->actingAs($this->sellerUser)->post(route('chat.start'), [
            'store_id' => $this->store->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_get_on_chat_start_is_method_not_allowed_and_does_not_create_conversation(): void
    {
        $response = $this->actingAs($this->buyer)->get(route('chat.start', [
            'store_id' => $this->store->id,
        ]));

        $response->assertStatus(405);
        $this->assertEquals(0, Conversation::where('buyer_id', $this->buyer->id)->where('store_id', $this->store->id)->count());
    }

    public function test_start_chat_with_same_store_reuses_existing_conversation(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->post(route('chat.start'), [
            'store_id' => $this->store->id,
        ]);

        $response->assertRedirect(route('chat.index', ['conversation_id' => $conversation->id]));
        $this->assertEquals(1, Conversation::where('buyer_id', $this->buyer->id)->where('store_id', $this->store->id)->count());
    }

    public function test_start_chat_with_product_context_redirects_with_product_parameter(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('chat.start'), [
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('product_id=' . $this->product->id, $response->headers->get('Location'));
    }

    public function test_start_chat_with_order_context_redirects_with_order_parameter(): void
    {
        $order = $this->createOrder($this->buyer, $this->store);

        $response = $this->actingAs($this->buyer)->post(route('chat.start'), [
            'store_id' => $this->store->id,
            'order_id' => $order->id,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('order_id=' . $order->id, $response->headers->get('Location'));
    }

    public function test_start_chat_with_invalid_store_returns_404(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('chat.start'), [
            'store_id' => 999999,
        ]);

        $response->assertStatus(404);
    }

    // 2. Pengiriman Pesan
    public function test_buyer_can_send_text_message(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'message' => 'Halo apakah barang ini ready?',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.message', 'Halo apakah barang ini ready?')
            ->assertJsonPath('message.sender_type', 'buyer');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'body' => 'Halo apakah barang ini ready?',
        ]);
    }

    public function test_seller_can_reply_text_message(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->sellerUser)->postJson(route('seller.chat.send', $conversation->id), [
            'message' => 'Ready kak, silakan diorder.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.message', 'Ready kak, silakan diorder.')
            ->assertJsonPath('message.sender_type', 'seller');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'body' => 'Ready kak, silakan diorder.',
        ]);
    }

    public function test_empty_message_without_attachment_or_context_is_rejected(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'message' => '   ',
        ]);

        $response->assertStatus(422);
    }

    public function test_message_exceeding_2000_characters_is_rejected(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'message' => str_repeat('A', 2001),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }

    public function test_sending_message_with_product_context_creates_product_type_message(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'product_id' => $this->product->id,
            'message' => 'Mau tanya produk ini',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.type', 'product');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'product_id' => $this->product->id,
            'message_type' => 'product',
        ]);
    }

    public function test_sending_message_with_order_context_creates_order_type_message(): void
    {
        $order = $this->createOrder($this->buyer, $this->store);
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'order_id' => $order->id,
            'message' => 'Kapan pesanan saya dikirim?',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.type', 'order');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'order_id' => $order->id,
            'message_type' => 'order',
        ]);
    }

    public function test_order_context_from_other_buyer_is_forbidden(): void
    {
        $buyerRole = Role::where('slug', 'buyer')->first();
        $otherBuyer = User::factory()->create(['role_id' => $buyerRole->id]);
        $otherOrder = $this->createOrder($otherBuyer, $this->store);

        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'order_id' => $otherOrder->id,
            'message' => 'Cek pesanan ini',
        ]);

        $response->assertStatus(403);
    }

    public function test_sending_message_updates_conversation_last_message_at(): void
    {
        $past = now()->subDays(2);
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => $past,
        ]);

        $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'message' => 'Tes timestamp update',
        ]);

        $conversation->refresh();
        $this->assertTrue($conversation->last_message_at->gt($past));
    }

    // 3. Lampiran Gambar
    public function test_can_upload_valid_jpg_attachment(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $file = UploadedFile::fake()->image('photo.jpg', 600, 600)->size(1500);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'attachment' => $file,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.type', 'image');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'message_type' => 'image',
        ]);
    }

    public function test_can_upload_valid_png_attachment(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $file = UploadedFile::fake()->image('screenshot.png', 800, 600)->size(1800);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'attachment' => $file,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'message_type' => 'image',
        ]);
    }

    public function test_pdf_attachment_is_rejected(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'attachment' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['attachment']);
    }

    public function test_attachment_exceeding_2mb_is_rejected(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $file = UploadedFile::fake()->image('large.jpg')->size(2049); // > 2048 KB

        $response = $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'attachment' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['attachment']);
    }

    public function test_attachment_saved_in_private_disk(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $file = UploadedFile::fake()->image('private_photo.png')->size(500);

        $this->actingAs($this->buyer)->postJson(route('chat.send', $conversation->id), [
            'attachment' => $file,
        ]);

        $message = Message::where('conversation_id', $conversation->id)->first();
        $this->assertNotNull($message->attachment_path);
        Storage::disk('private')->assertExists($message->attachment_path);
    }

    // 4. Polling & Status Baca
    public function test_polling_returns_new_messages_after_specified_id(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $msg1 = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'sender_type' => 'seller',
            'type' => 'text',
            'message' => 'Pesan 1',
        ]);

        $msg2 = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'sender_type' => 'seller',
            'type' => 'text',
            'message' => 'Pesan 2',
        ]);

        $response = $this->actingAs($this->buyer)->getJson(route('chat.messages', [
            'conversation' => $conversation->id,
            'after_id' => $msg1->id,
        ]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $msg2->id);
    }

    public function test_polling_marks_interlocutor_messages_as_read(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'sender_type' => 'seller',
            'type' => 'text',
            'message' => 'Pesan belum dibaca',
            'read_at' => null,
        ]);

        $this->actingAs($this->buyer)->getJson(route('chat.messages', $conversation->id));

        $message->refresh();
        $this->assertNotNull($message->read_at);
    }

    public function test_polling_does_not_mark_own_messages_as_read(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'sender_type' => 'buyer',
            'type' => 'text',
            'message' => 'Pesan saya sendiri',
            'read_at' => null,
        ]);

        $this->actingAs($this->buyer)->getJson(route('chat.messages', $conversation->id));

        $message->refresh();
        $this->assertNull($message->read_at);
    }

    public function test_manual_mark_as_read_endpoint_works(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'sender_type' => 'seller',
            'type' => 'text',
            'message' => 'Tandai sudah dibaca',
            'read_at' => null,
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('chat.read', $conversation->id));

        $response->assertOk()
            ->assertJsonPath('success', true);

        $message->refresh();
        $this->assertNotNull($message->read_at);
    }

    // 5. Otorisasi & Keamanan
    public function test_other_buyer_cannot_view_conversation(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $buyerRole = Role::where('slug', 'buyer')->first();
        $otherBuyer = User::factory()->create(['role_id' => $buyerRole->id]);

        $response = $this->actingAs($otherBuyer)->get(route('chat.index', [
            'conversation_id' => $conversation->id,
        ]));

        $response->assertStatus(403);
    }

    public function test_other_buyer_cannot_send_message_to_conversation(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $buyerRole = Role::where('slug', 'buyer')->first();
        $otherBuyer = User::factory()->create(['role_id' => $buyerRole->id]);

        $response = $this->actingAs($otherBuyer)->postJson(route('chat.send', $conversation->id), [
            'message' => 'Penyusup mencoba kirim pesan',
        ]);

        $response->assertStatus(403);
    }

    public function test_other_seller_cannot_view_or_send_message(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $sellerRole = Role::where('slug', 'seller')->first();
        $otherSellerUser = User::factory()->create(['role_id' => $sellerRole->id]);
        Store::factory()->create([
            'user_id' => $otherSellerUser->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $response = $this->actingAs($otherSellerUser)->postJson(route('seller.chat.send', $conversation->id), [
            'message' => 'Toko lain mencoba mengirim pesan',
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_cannot_access_private_chat(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('chat.index', [
            'conversation_id' => $conversation->id,
        ]));

        $response->assertStatus(403);
    }

    public function test_cannot_access_attachment_of_unauthorized_conversation(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $fakePath = 'chat-attachments/' . $conversation->id . '/test.jpg';
        Storage::disk('private')->put($fakePath, 'fake-image-bytes');

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'sender_type' => 'buyer',
            'type' => 'image',
            'attachment_path' => $fakePath,
            'attachment_name' => 'test.jpg',
            'attachment_type' => 'image/jpeg',
            'attachment_size' => 1024,
        ]);

        $buyerRole = Role::where('slug', 'buyer')->first();
        $otherBuyer = User::factory()->create(['role_id' => $buyerRole->id]);

        $response = $this->actingAs($otherBuyer)->get(route('chat.attachment', $message->id));
        $response->assertStatus(403);
    }

    // 6. UI & Badge Penghitung
    public function test_unread_count_badge_accurate_for_buyer(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'sender_type' => 'seller',
            'type' => 'text',
            'message' => 'Pesan 1',
            'read_at' => null,
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'sender_type' => 'seller',
            'type' => 'text',
            'message' => 'Pesan 2',
            'read_at' => null,
        ]);

        $this->assertEquals(2, $conversation->unreadCountFor('buyer'));
        $this->assertEquals(0, $conversation->unreadCountFor('seller'));
    }

    public function test_unread_count_badge_accurate_for_seller(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'sender_type' => 'buyer',
            'type' => 'text',
            'message' => 'Pesan dari pembeli',
            'read_at' => null,
        ]);

        $this->assertEquals(1, $conversation->unreadCountFor('seller'));
        $this->assertEquals(0, $conversation->unreadCountFor('buyer'));
    }

    public function test_chat_seller_requires_seller_role(): void
    {
        $response = $this->actingAs($this->buyer)->get(route('seller.chat.index'));
        $response->assertRedirect(route('seller.register'));
    }

    public function test_authorized_participant_can_download_attachment(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $fakePath = 'chat-attachments/' . $conversation->id . '/test.png';
        Storage::disk('private')->put($fakePath, 'png-bytes-content');

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'sender_type' => 'buyer',
            'type' => 'image',
            'attachment_path' => $fakePath,
            'attachment_name' => 'test.png',
            'attachment_type' => 'image/png',
            'attachment_size' => 1024,
        ]);

        $response = $this->actingAs($this->buyer)->get(route('chat.attachment', $message->id));
        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_attachment_not_found_returns_404(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'message_type' => 'image',
            'attachment_path' => 'chat-attachments/non-existent-photo.jpg',
            'attachment_mime_type' => 'image/jpeg',
            'attachment_size' => 1024,
        ]);

        $response = $this->actingAs($this->buyer)->get(route('chat.attachment', $message->id));
        $response->assertStatus(404);
    }

    public function test_conversations_ordered_by_last_message_at_descending(): void
    {
        $sellerRole = Role::where('slug', 'seller')->first();
        $otherStore = Store::factory()->create([
            'user_id' => User::factory()->create(['role_id' => $sellerRole->id])->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $conv1 = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now()->subDay(),
        ]);

        $conv2 = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $otherStore->id,
            'last_message_at' => now(),
        ]);

        $conversations = Conversation::where('buyer_id', $this->buyer->id)
            ->latest('last_message_at')
            ->get();

        $this->assertEquals($conv2->id, $conversations->first()->id);
        $this->assertEquals($conv1->id, $conversations->last()->id);
    }

    public function test_buyer_and_seller_initial_chat_load_renders_message_body_preview_and_is_mine(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'message_type' => 'text',
            'body' => 'Halo, apakah produk ini masih tersedia?',
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->sellerUser->id,
            'message_type' => 'text',
            'body' => 'Halo, produknya masih tersedia.',
        ]);

        $buyerResponse = $this->actingAs($this->buyer)
            ->get(route('chat.index', ['conversation_id' => $conversation->id]));

        $buyerResponse->assertOk()
            ->assertSee('Halo, apakah produk ini masih tersedia?')
            ->assertSee('Halo, produknya masih tersedia.')
            ->assertSee('\u0022is_mine\u0022:true', false)
            ->assertSee('\u0022is_mine\u0022:false', false);

        $sellerResponse = $this->actingAs($this->sellerUser)
            ->get(route('seller.chat.index', ['conversation_id' => $conversation->id]));

        $sellerResponse->assertOk()
            ->assertSee('Halo, apakah produk ini masih tersedia?')
            ->assertSee('Halo, produknya masih tersedia.')
            ->assertSee('\u0022is_mine\u0022:true', false)
            ->assertSee('\u0022is_mine\u0022:false', false);
    }

    public function test_chat_preview_handles_image_without_body_and_product_with_body(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'message_type' => 'image',
            'body' => null,
            'attachment_path' => 'chat-attachments/' . $conversation->id . '/foto.jpg',
        ]);

        $this->actingAs($this->buyer)
            ->get(route('chat.index', ['conversation_id' => $conversation->id]))
            ->assertOk()
            ->assertSee('Foto');

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->buyer->id,
            'message_type' => 'product',
            'product_id' => $this->product->id,
            'body' => 'Apakah varian ini ready stok?',
        ]);

        $this->actingAs($this->sellerUser)
            ->get(route('seller.chat.index', ['conversation_id' => $conversation->id]))
            ->assertOk()
            ->assertSee('Apakah varian ini ready stok?');
    }

    public function test_chat_polling_and_idempotency_return_consistent_message_body(): void
    {
        $conversation = Conversation::create([
            'buyer_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'last_message_at' => now(),
        ]);

        $key = 'idem-regression-123';

        $firstSend = $this->actingAs($this->buyer)
            ->postJson(route('chat.send', $conversation->id), [
                'message' => 'Teks uji polling',
                'idempotency_key' => $key,
            ]);

        $firstSend->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.message', 'Teks uji polling')
            ->assertJsonPath('message.is_mine', true);

        $firstId = $firstSend->json('message.id');

        $duplicateSend = $this->actingAs($this->buyer)
            ->postJson(route('chat.send', $conversation->id), [
                'message' => 'Teks uji polling',
                'idempotency_key' => $key,
            ]);

        $duplicateSend->assertOk()
            ->assertJsonPath('message.id', $firstId);

        $this->assertEquals(1, Message::where('conversation_id', $conversation->id)->count());

        $sellerPoll = $this->actingAs($this->sellerUser)
            ->getJson(route('seller.chat.messages', ['conversation' => $conversation->id, 'after_id' => 0]));

        $sellerPoll->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('messages.0.message', 'Teks uji polling')
            ->assertJsonPath('messages.0.is_mine', false);
    }
}
