<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\PaymentGroup;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\DokuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FinalRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Role $buyerRole;
    private Role $sellerRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $this->sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
    }

    public function test_seller_can_view_and_ship_order_with_slash_invoice_and_other_seller_blocked(): void
    {
        $seller1 = User::factory()->create(['role_id' => $this->sellerRole->id]);
        $store1 = Store::factory()->create(['user_id' => $seller1->id, 'verification_status' => 'approved']);

        $seller2 = User::factory()->create(['role_id' => $this->sellerRole->id]);
        Store::factory()->create(['user_id' => $seller2->id, 'verification_status' => 'approved']);

        $buyer = User::factory()->create(['role_id' => $this->buyerRole->id]);

        $order = Order::factory()->create([
            'invoice_number' => 'INV/20261201/SLASH1',
            'user_id' => $buyer->id,
            'store_id' => $store1->id,
            'status' => 'processing',
        ]);

        // Seller 1 can open detail page
        $this->actingAs($seller1)
            ->get(route('seller.orders.show', $order->invoice_number))
            ->assertOk()
            ->assertSee('INV/20261201/SLASH1');

        // Seller 2 cannot open or ship
        $this->actingAs($seller2)
            ->get(route('seller.orders.show', $order->invoice_number))
            ->assertNotFound();

        $this->actingAs($seller2)
            ->post(route('seller.orders.ship', $order->invoice_number), [
                'courier_name' => 'JNE Express',
                'tracking_number' => 'ILLEGAL123',
            ])
            ->assertNotFound();

        // Seller 1 can ship
        $this->actingAs($seller1)
            ->post(route('seller.orders.ship', $order->invoice_number), [
                'courier_name' => 'JNE Express',
                'tracking_number' => 'JNE-SLASH-001',
            ])
            ->assertRedirect(route('seller.orders.show', $order->invoice_number));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'shipped',
        ]);
    }

    public function test_complaint_views_link_to_orders_show_using_order_id(): void
    {
        $seller = User::factory()->create(['role_id' => $this->sellerRole->id]);
        $store = Store::factory()->create(['user_id' => $seller->id, 'verification_status' => 'approved']);
        $buyer = User::factory()->create(['role_id' => $this->buyerRole->id]);

        $order = Order::factory()->create([
            'invoice_number' => 'INV/20261201/CMP001',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->actingAs($buyer)
            ->get(route('complaints.create', $order->id))
            ->assertOk()
            ->assertSee(route('orders.show', $order->id), false)
            ->assertDontSee('/pesanan/INV/', false);

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261201-0001',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
            'category' => 'lainnya',
            'subject' => 'Test Komplain Link',
            'description' => 'Memastikan link order memakai ID.',
            'status' => 'open',
        ]);

        $this->actingAs($buyer)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee(route('orders.show', $order->id), false);

        $this->actingAs($buyer)
            ->get(route('complaints.show', $complaint->id))
            ->assertOk()
            ->assertSee(route('orders.show', $order->id), false);
    }

    public function test_chat_order_card_renders_invoice_number_without_url_generation_exception(): void
    {
        $seller = User::factory()->create(['role_id' => $this->sellerRole->id]);
        $store = Store::factory()->create(['user_id' => $seller->id, 'verification_status' => 'approved']);
        $buyer = User::factory()->create(['role_id' => $this->buyerRole->id]);

        $order = Order::factory()->create([
            'invoice_number' => 'INV/20261201/CHAT01',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'status' => 'processing',
        ]);

        $conv = Conversation::create([
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
            'last_message_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $conv->id,
            'sender_id' => $buyer->id,
            'message_type' => 'order',
            'body' => 'Tanya pesanan ini',
            'order_id' => $order->id,
        ]);

        $this->actingAs($buyer)
            ->get(route('chat.index', ['conversation_id' => $conv->id]))
            ->assertOk()
            ->assertSee('CHAT01')
            ->assertSee('buyerChatManager');

        $this->actingAs($buyer)
            ->getJson(route('chat.messages', $conv->id))
            ->assertOk()
            ->assertJsonPath('messages.0.order.order_number', 'INV/20261201/CHAT01');

        $this->actingAs($seller)
            ->get(route('seller.chat.index', ['conversation_id' => $conv->id]))
            ->assertOk()
            ->assertSee('CHAT01')
            ->assertSee('sellerChatManager');

        $this->actingAs($seller)
            ->getJson(route('seller.chat.messages', $conv->id))
            ->assertOk()
            ->assertJsonPath('messages.0.order.order_number', 'INV/20261201/CHAT01');
    }

    public function test_product_image_accessors_preserve_real_images_and_fallback_to_placeholder(): void
    {
        $seller = User::factory()->create(['role_id' => $this->sellerRole->id]);
        $store = Store::factory()->create(['user_id' => $seller->id, 'verification_status' => 'approved']);
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $productWithUrl = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produk Gambar Eksternal',
            'slug' => 'produk-gambar-eksternal',
            'description' => 'Desc',
            'price' => 100000,
            'stock' => 10,
            'is_active' => true,
        ]);
        ProductImage::create([
            'product_id' => $productWithUrl->id,
            'image_path' => 'https://example.com/keyboard.jpg',
            'is_primary' => true,
        ]);

        $productNoImg = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produk Tanpa Gambar',
            'slug' => 'produk-tanpa-gambar',
            'description' => 'Desc',
            'price' => 50000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->assertSame('https://example.com/keyboard.jpg', $productWithUrl->fresh()->primary_image_url);
        $this->assertSame('https://example.com/keyboard.jpg', $productWithUrl->fresh()->image_url);
        $this->assertStringEndsWith('/images/placeholder-product.png', $productNoImg->fresh()->primary_image_url);
    }

    public function test_doku_create_checkout_sends_exact_signed_body_and_extracts_nested_response_url(): void
    {
        config([
            'doku.client_id' => 'BRN-TEST-001',
            'doku.secret_key' => 'SK-TEST-SECRET',
            'doku.base_url' => 'https://api-sandbox.doku.com',
        ]);

        Http::fake([
            'https://api-sandbox.doku.com/checkout/v1/payment' => Http::response([
                'message' => ['SUCCESS'],
                'response' => [
                    'order' => ['invoice_number' => 'PAY/20261201/DOKUTEST'],
                    'payment' => ['url' => 'https://staging.doku.com/checkout-link-v2/test-token-123'],
                ],
            ], 200),
        ]);

        $buyer = User::factory()->create(['role_id' => $this->buyerRole->id]);
        $pg = PaymentGroup::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'PAY/20261201/DOKUTEST',
            'total_amount' => 150000,
            'status' => 'pending',
            'expired_at' => now()->addHours(24),
        ]);

        $result = app(DokuService::class)->createCheckout($pg);

        $this->assertTrue($result['success']);
        $this->assertSame('https://staging.doku.com/checkout-link-v2/test-token-123', $result['payment_url']);

        Http::assertSent(function ($request) {
            $body = $request->body();
            // Verify unescaped slashes in callback_url match the signed Digest
            return str_contains($body, '://') && ! str_contains($body, '\\/');
        });
    }

    public function test_orders_index_and_show_render_post_form_for_pay_now_and_reuse_existing_payment_url(): void
    {
        $seller = User::factory()->create(['role_id' => $this->sellerRole->id]);
        $store = Store::factory()->create(['user_id' => $seller->id, 'verification_status' => 'approved']);
        $buyer = User::factory()->create(['role_id' => $this->buyerRole->id]);

        $pg = PaymentGroup::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'PAY/20261201/PAYBTN1',
            'total_amount' => 120000,
            'status' => 'pending',
            'payment_url' => 'https://staging.doku.com/checkout-link-v2/existing-session-123',
            'expired_at' => now()->addHours(24),
        ]);

        $order = Order::factory()->create([
            'invoice_number' => 'INV/20261201/PAYBTN1',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'payment_group_id' => $pg->id,
            'status' => 'pending',
        ]);

        $payUrl = route('payment-groups.pay', $pg->id);

        // 1. Both /pesanan and /pesanan/{id} must use POST form, never GET anchor
        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('<form action="' . $payUrl . '" method="POST"', false)
            ->assertDontSee('href="' . $payUrl . '"', false);

        $this->actingAs($buyer)
            ->get(route('orders.show', $order->id))
            ->assertOk()
            ->assertSee('<form action="' . $payUrl . '" method="POST"', false)
            ->assertDontSee('href="' . $payUrl . '"', false);

        // 2. GET /pembayaran/{id}/bayar remains 405 Method Not Allowed
        $this->actingAs($buyer)
            ->get($payUrl)
            ->assertStatus(405);

        // 3. Repeated POST reuses existing payment_url without calling DOKU API again
        Http::fake();

        $this->actingAs($buyer)
            ->post($payUrl)
            ->assertRedirect('https://staging.doku.com/checkout-link-v2/existing-session-123');

        Http::assertNothingSent();
    }
}
