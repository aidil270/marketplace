<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlatformReview;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $otherBuyer;
    private User $seller;
    private User $admin;
    private Store $store;
    private Product $productA;
    private Product $productB;

    protected function setUp(): void
    {
        parent::setUp();

        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);

        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id]);
        $this->otherBuyer = User::factory()->create(['role_id' => $buyerRole->id]);
        $this->seller = User::factory()->create(['role_id' => $sellerRole->id]);
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->store = Store::factory()->create([
            'user_id' => $this->seller->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $category = Category::factory()->create();

        $this->productA = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $category->id,
            'stock' => 20,
            'is_active' => true,
        ]);

        $this->productB = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $category->id,
            'stock' => 20,
            'is_active' => true,
        ]);
    }

    private function createCompletedOrderWithItems(User $buyer, array $products): Order
    {
        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $this->store->id,
            'status' => 'completed',
            'completed_at' => now(),
            'total_amount' => 100000,
            'final_amount' => 100000,
            'commission_percent' => 5.00,
            'commission_amount' => 5000,
            'seller_net' => 95000,
        ]);

        foreach ($products as $product) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_price' => 50000,
                'quantity' => 1,
                'subtotal' => 50000,
            ]);
        }

        return $order->load('items');
    }

    public function test_product_review_flow_flashes_platform_modal_only_after_all_items_reviewed(): void
    {
        $order = $this->createCompletedOrderWithItems($this->buyer, [$this->productA, $this->productB]);
        $item1 = $order->items[0];
        $item2 = $order->items[1];

        // Review first item: should NOT flash show_platform_review_modal yet
        $resp1 = $this->actingAs($this->buyer)->post(route('reviews.store', [$order->id, $item1->id]), [
            'rating' => 5,
            'comment' => 'Produk pertama bagus!',
        ]);
        $resp1->assertRedirect(route('orders.show', $order->id));
        $resp1->assertSessionMissing('show_platform_review_modal');

        // Review second (last) item: SHOULD flash show_platform_review_modal
        $resp2 = $this->actingAs($this->buyer)->post(route('reviews.store', [$order->id, $item2->id]), [
            'rating' => 4,
            'comment' => 'Produk kedua juga mantap!',
        ]);
        $resp2->assertRedirect(route('orders.show', $order->id));
        $resp2->assertSessionHas('show_platform_review_modal', true);

        $this->assertEquals(2, Review::where('order_id', $order->id)->count());
    }

    public function test_buyer_can_submit_platform_review_after_all_product_reviews(): void
    {
        $order = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        $item = $order->items[0];

        Review::create([
            'user_id' => $this->buyer->id,
            'product_id' => $this->productA->id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'rating' => 5,
            'comment' => 'Bagus',
        ]);

        $response = $this->actingAs($this->buyer)->postJson(route('platform-reviews.store', $order->id), [
            'rating' => 5,
            'feedback_tags' => ['Website mudah digunakan', 'Proses cepat'],
            'comment' => 'Belanja di TokoKu sangat nyaman!',
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('platform_reviews', [
            'user_id' => $this->buyer->id,
            'order_id' => $order->id,
            'rating' => 5,
            'comment' => 'Belanja di TokoKu sangat nyaman!',
        ]);
    }

    public function test_buyer_can_skip_platform_review_without_affecting_product_review_or_order(): void
    {
        $order = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        $item = $order->items[0];

        $this->actingAs($this->buyer)->post(route('reviews.store', [$order->id, $item->id]), [
            'rating' => 5,
            'comment' => 'Mantap',
        ])->assertRedirect();

        // Buyer skips modal (no POST to platform-reviews.store)
        $order->refresh();
        $this->assertEquals('completed', $order->status);
        $this->assertEquals(1, Review::where('order_id', $order->id)->count());
        $this->assertEquals(0, PlatformReview::where('order_id', $order->id)->count());
    }

    public function test_incomplete_order_or_unreviewed_items_cannot_submit_platform_review(): void
    {
        $pendingOrder = Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'status' => 'processing',
        ]);

        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $pendingOrder->id), ['rating' => 5])
            ->assertStatus(422);

        $completedUnreviewed = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $completedUnreviewed->id), ['rating' => 5])
            ->assertStatus(422);
    }

    public function test_buyer_cannot_submit_platform_review_for_other_buyers_order(): void
    {
        $order = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        Review::create([
            'user_id' => $this->buyer->id,
            'product_id' => $this->productA->id,
            'order_id' => $order->id,
            'order_item_id' => $order->items[0]->id,
            'rating' => 5,
        ]);

        $this->actingAs($this->otherBuyer)
            ->postJson(route('platform-reviews.store', $order->id), ['rating' => 5])
            ->assertStatus(403);
    }

    public function test_validation_rejects_invalid_rating_long_comment_invalid_tags_and_duplicates(): void
    {
        $order = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        Review::create([
            'user_id' => $this->buyer->id,
            'product_id' => $this->productA->id,
            'order_id' => $order->id,
            'order_item_id' => $order->items[0]->id,
            'rating' => 5,
        ]);

        // Rating 0 and 6 rejected
        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $order->id), ['rating' => 0])
            ->assertStatus(422);

        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $order->id), ['rating' => 6])
            ->assertStatus(422);

        // Comment > 1000 chars rejected
        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $order->id), [
                'rating' => 4,
                'comment' => str_repeat('a', 1001),
            ])
            ->assertStatus(422);

        // Invalid tag rejected
        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $order->id), [
                'rating' => 4,
                'feedback_tags' => ['Tag Palsu'],
            ])
            ->assertStatus(422);

        // Valid submit
        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $order->id), ['rating' => 4])
            ->assertOk();

        // Duplicate submit rejected
        $this->actingAs($this->buyer)
            ->postJson(route('platform-reviews.store', $order->id), ['rating' => 5])
            ->assertStatus(422);

        $this->assertEquals(1, PlatformReview::where('order_id', $order->id)->count());
    }

    public function test_admin_can_view_platform_reviews_and_statistics_are_accurate(): void
    {
        $order1 = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        $order2 = $this->createCompletedOrderWithItems($this->otherBuyer, [$this->productB]);

        PlatformReview::create([
            'user_id' => $this->buyer->id,
            'order_id' => $order1->id,
            'rating' => 5,
            'feedback_tags' => ['Website mudah digunakan'],
            'comment' => 'Sangat memuaskan!',
        ]);

        PlatformReview::create([
            'user_id' => $this->otherBuyer->id,
            'order_id' => $order2->id,
            'rating' => 3,
            'feedback_tags' => ['Perlu ditingkatkan'],
            'comment' => 'Cukup baik.',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.platform-reviews.index'));
        $response->assertOk()
            ->assertViewHas('totalReviews', 2)
            ->assertViewHas('averageRating', 4.0)
            ->assertViewHas('satisfiedPercentage', 50.0)
            ->assertSee('Sangat memuaskan!')
            ->assertSee($order1->invoice_number);

        $review = PlatformReview::first();
        $this->actingAs($this->admin)
            ->get(route('admin.platform-reviews.show', $review->id))
            ->assertOk()
            ->assertSee($review->comment);
    }

    public function test_seller_and_buyer_cannot_access_admin_platform_reviews(): void
    {
        $this->actingAs($this->buyer)
            ->get(route('admin.platform-reviews.index'))
            ->assertStatus(403);

        $this->actingAs($this->seller)
            ->get(route('admin.platform-reviews.index'))
            ->assertStatus(403);
    }

    public function test_platform_review_does_not_affect_product_rating_order_stock_or_commission(): void
    {
        $order = $this->createCompletedOrderWithItems($this->buyer, [$this->productA]);
        $item = $order->items[0];

        Review::create([
            'user_id' => $this->buyer->id,
            'product_id' => $this->productA->id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'rating' => 5,
        ]);

        $this->actingAs($this->buyer)->postJson(route('platform-reviews.store', $order->id), [
            'rating' => 1,
            'comment' => 'Testing isolasi rating',
        ])->assertOk();

        $this->productA->refresh();
        $order->refresh();

        // Product review rating remains 5.0, unaffected by platform rating 1
        $this->assertEquals(5.0, (float) $this->productA->reviews()->avg('rating'));
        $this->assertEquals(20, $this->productA->stock);
        $this->assertEquals('completed', $order->status);
        $this->assertEquals('5000.00', $order->commission_amount);
    }
}
