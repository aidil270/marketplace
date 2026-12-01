<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $sellerA;
    private User $sellerB;
    private User $admin;
    private Store $storeA;
    private Store $storeB;
    private Product $productA;
    private Product $productB;
    private Address $addressJakartaSelatan;
    private Address $addressSurabaya;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);

        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id]);
        $this->sellerA = User::factory()->create(['role_id' => $sellerRole->id]);
        $this->sellerB = User::factory()->create(['role_id' => $sellerRole->id]);

        $this->storeA = Store::factory()->create([
            'user_id' => $this->sellerA->id,
            'name' => 'Toko A',
            'city' => 'Jakarta Selatan',
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $this->storeB = Store::factory()->create([
            'user_id' => $this->sellerB->id,
            'name' => 'Toko B',
            'city' => 'Bandung',
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $category = Category::factory()->create();

        $this->productA = Product::factory()->create([
            'store_id' => $this->storeA->id,
            'category_id' => $category->id,
            'price' => 100000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->productB = Product::factory()->create([
            'store_id' => $this->storeB->id,
            'category_id' => $category->id,
            'price' => 50000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->addressJakartaSelatan = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Ahmad Rizky',
            'phone_number' => '081234567890',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'postal_code' => '12180',
            'full_address' => 'Jl. Sudirman No. 45',
            'is_primary' => true,
        ]);

        $this->addressSurabaya = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Ahmad Surabaya',
            'phone_number' => '081234567891',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Gubeng',
            'postal_code' => '60281',
            'full_address' => 'Jl. Pemuda No. 10',
            'is_primary' => false,
        ]);
    }

    public function test_seller_can_configure_seller_delivery_including_free_fee_and_validation_enforced(): void
    {
        // Biaya negatif ditolak
        $this->actingAs($this->sellerA)->put(route('seller.store.delivery.update'), [
            'seller_delivery_enabled' => '1',
            'seller_delivery_fee' => -5000,
            'seller_delivery_areas' => ['Jakarta Selatan'],
            'seller_delivery_estimate_min' => 1,
            'seller_delivery_estimate_max' => 3,
            'seller_delivery_estimate_unit' => 'jam',
        ])->assertSessionHasErrors('seller_delivery_fee');

        // Pengantaran gratis (Rp 0) diperbolehkan
        $this->actingAs($this->sellerA)->put(route('seller.store.delivery.update'), [
            'seller_delivery_enabled' => '1',
            'seller_delivery_fee' => 0,
            'seller_delivery_areas' => ['Jakarta Selatan', 'Jakarta Pusat'],
            'seller_delivery_estimate_min' => 1,
            'seller_delivery_estimate_max' => 3,
            'seller_delivery_estimate_unit' => 'jam',
            'seller_delivery_note' => 'Diantar sore hari.',
        ])->assertRedirect(route('seller.store.edit'))
            ->assertSessionHas('success');

        $this->storeA->refresh();
        $this->assertTrue($this->storeA->seller_delivery_enabled);
        $this->assertSame('0.00', $this->storeA->seller_delivery_fee);
        $this->assertTrue($this->storeA->supportsSellerDeliveryForCity('Jakarta Selatan'));
        $this->assertFalse($this->storeA->supportsSellerDeliveryForCity('Surabaya'));
    }

    public function test_checkout_validates_area_and_calculates_multistore_shipping_commission_and_snapshot_server_side(): void
    {
        $this->storeA->update([
            'seller_delivery_enabled' => true,
            'seller_delivery_fee' => 5000,
            'seller_delivery_areas' => ['Jakarta Selatan'],
            'seller_delivery_estimate_min' => 1,
            'seller_delivery_estimate_max' => 2,
            'seller_delivery_estimate_unit' => 'jam',
            'seller_delivery_note' => 'Antar cepat',
        ]);

        // Toko B tetap nonaktif seller delivery
        $cart = Cart::create(['user_id' => $this->buyer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $this->productA->id, 'quantity' => 1, 'is_selected' => true]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $this->productB->id, 'quantity' => 1, 'is_selected' => true]);

        // 1. Alamat di luar wilayah harus ditolak jika memaksa seller_delivery
        $this->actingAs($this->buyer)->post(route('checkout.process'), [
            'address_id' => $this->addressSurabaya->id,
            'shipping_options' => [
                $this->storeA->id => 'seller_delivery',
                $this->storeB->id => 'jne',
            ],
        ])->assertSessionHas('error');

        // 2. Checkout multi-toko valid: Toko A (seller_delivery Rp 5.000) + Toko B (jne Rp 15.000)
        // Manipulasi shipping_cost dari frontend tidak dipakai
        $this->actingAs($this->buyer)->post(route('checkout.process'), [
            'address_id' => $this->addressJakartaSelatan->id,
            'shipping_cost' => 0, // percobaan manipulasi
            'shipping_options' => [
                $this->storeA->id => 'seller_delivery',
                $this->storeB->id => 'jne',
            ],
        ])->assertRedirect();

        $orderA = Order::where('store_id', $this->storeA->id)->firstOrFail();
        $orderB = Order::where('store_id', $this->storeB->id)->firstOrFail();

        $this->assertSame('seller_delivery', $orderA->shipping_method);
        $this->assertSame('5000.00', $orderA->shipping_cost);
        $this->assertSame('1-2 jam', $orderA->shipping_estimate);
        $this->assertSame('105000.00', $orderA->final_amount);
        // Komisi 5% dari subtotal produk (100.000) = 5.000 (ongkir tidak masuk komisi)
        $this->assertSame('5000.00', $orderA->commission_amount);

        $this->assertSame('courier', $orderB->shipping_method);
        $this->assertSame('15000.00', $orderB->shipping_cost);
        $this->assertSame('65000.00', $orderB->final_amount);

        // Total PaymentGroup konsisten: 105.000 + 65.000 = 170.000
        $this->assertSame('170000.00', $orderA->paymentGroup->total_amount);

        // Ubah biaya pengantaran toko setelah checkout tidak boleh mengubah pesanan lama
        $this->storeA->update(['seller_delivery_fee' => 25000]);
        $orderA->refresh();
        $this->assertSame('5000.00', $orderA->shipping_cost);
        $this->assertSame(5000, $orderA->shipping_snapshot['fee']);
    }

    public function test_seller_delivery_lifecycle_notifications_security_and_regular_courier_still_works(): void
    {
        $this->storeA->update([
            'seller_delivery_enabled' => true,
            'seller_delivery_fee' => 0,
            'seller_delivery_areas' => ['Jakarta Selatan'],
            'seller_delivery_estimate_min' => 1,
            'seller_delivery_estimate_max' => 3,
            'seller_delivery_estimate_unit' => 'jam',
        ]);

        $order = Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->storeA->id,
            'status' => 'pending',
            'shipping_method' => 'seller_delivery',
            'shipping_cost' => 0,
            'shipping_estimate' => '1-3 jam',
            'total_amount' => 100000,
            'final_amount' => 100000,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'product_price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'transaction_id' => 'PAY/SD/001',
            'amount' => 100000,
            'status' => 'pending',
        ]);

        // Pesanan belum dibayar tidak dapat mulai diantar
        $this->actingAs($this->sellerA)
            ->post(route('seller.orders.start-delivery', $order->invoice_number))
            ->assertSessionHas('error');

        // Tandai sudah diantar sebelum mulai diantar ditolak (tidak boleh lompat status)
        $this->actingAs($this->sellerA)
            ->post(route('seller.orders.mark-delivered', $order->invoice_number))
            ->assertSessionHas('error');

        // Simulasikan pembayaran lunas
        $payment->update(['status' => 'paid', 'paid_at' => now()]);
        $order->update(['status' => 'processing']);

        // Penjual lain tidak dapat mengubah status pesanan ini (404 karena scoped ke $store->orders())
        $this->actingAs($this->sellerB)
            ->post(route('seller.orders.start-delivery', $order->invoice_number))
            ->assertNotFound();

        // Resi ekspedisi ditolak pada order seller_delivery
        $this->actingAs($this->sellerA)
            ->post(route('seller.orders.ship', $order->invoice_number), [
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE123',
            ])->assertSessionHas('error');

        // Penjual A mulai pengantaran tanpa nomor resi
        $this->actingAs($this->sellerA)
            ->post(route('seller.orders.start-delivery', $order->invoice_number))
            ->assertRedirect(route('seller.orders.show', $order->invoice_number));

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertNotNull($order->delivery_started_at);
        $this->assertSame('Sedang Diantar oleh Penjual', $order->status_label);
        $this->assertSame(1, $this->buyer->notifications()->count());

        // Request ulang start-delivery tidak menduplikasi notifikasi
        $this->actingAs($this->sellerA)
            ->post(route('seller.orders.start-delivery', $order->invoice_number))
            ->assertSessionHas('error');
        $this->assertSame(1, $this->buyer->notifications()->count());

        // Penjual tandai sudah diantar (status masih shipped sampai pembeli konfirmasi)
        $this->actingAs($this->sellerA)
            ->post(route('seller.orders.mark-delivered', $order->invoice_number))
            ->assertRedirect(route('seller.orders.show', $order->invoice_number));

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertNotNull($order->seller_delivered_at);
        $this->assertSame('Telah Diantar — Menunggu Konfirmasi Pembeli', $order->status_label);
        $this->assertSame(2, $this->buyer->notifications()->count());

        // Pembeli konfirmasi penerimaan
        $this->actingAs($this->buyer)
            ->post(route('orders.complete', $order->id))
            ->assertRedirect(route('orders.show', $order->id));

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(1, $this->sellerA->notifications()->count());

        // Ulasan & komplain tetap berfungsi setelah pesanan selesai
        $this->assertTrue($order->canBeComplained());
        $this->actingAs($this->buyer)->post(route('reviews.store', ['order' => $order->id, 'orderItem' => $orderItem->id]), [
            'rating' => 5,
            'comment' => 'Pengantaran langsung sangat cepat dan aman!',
        ])->assertRedirect();

        // Admin dapat melihat detail order
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Diantar Langsung oleh Penjual');

        // Pengiriman reguler tetap berfungsi dan wajib resi
        $courierOrder = Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->storeB->id,
            'status' => 'processing',
            'shipping_method' => 'courier',
        ]);

        $this->actingAs($this->sellerB)
            ->post(route('seller.orders.ship', $courierOrder->invoice_number), [
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE998877',
            ])->assertRedirect(route('seller.orders.show', $courierOrder->invoice_number));

        $courierOrder->refresh();
        $this->assertSame('shipped', $courierOrder->status);
        $this->assertSame('JNE998877', $courierOrder->shipment->tracking_number);
    }
}
