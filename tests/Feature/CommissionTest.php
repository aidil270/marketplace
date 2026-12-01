<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $seller;
    protected Store $store;
    protected User $buyer;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Seller']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Buyer']);

        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->seller = User::factory()->create(['role_id' => $sellerRole->id]);
        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id]);

        $this->store = Store::create([
            'user_id' => $this->seller->id,
            'name' => 'Toko Komisi Uji',
            'slug' => 'toko-komisi-uji',
            'city' => 'Jakarta Selatan',
            'phone' => '081234567890',
            'is_active' => true,
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);

        $this->category = Category::create([
            'name' => 'Kategori Uji',
            'slug' => 'kategori-uji',
            'is_active' => true,
        ]);

        // Default setting komisi platform 5%
        PlatformSetting::set('commission_percent', 5.0);
    }

    public function test_order_creation_captures_global_commission_snapshot(): void
    {
        $product = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'price' => 100000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $address = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'full_address' => 'Jl. Sudirman No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $this->buyer->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 100000,
            'is_selected' => true,
        ]);

        $response = $this->actingAs($this->buyer)->post('/checkout', [
            'address_id' => $address->id,
        ]);

        $response->assertRedirect();

        $order = Order::where('user_id', $this->buyer->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals(100000, (float) $order->total_amount);
        $this->assertEquals(5.00, (float) $order->commission_percent);
        $this->assertEquals(5000, (float) $order->commission_amount);
        $this->assertEquals(95000, (float) $order->seller_net);
    }

    public function test_order_creation_captures_store_override_commission_snapshot(): void
    {
        // Berikan tarif komisi override khusus toko (misal 10%)
        $this->store->update(['custom_commission_percent' => 10.0]);

        $product = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'price' => 200000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $address = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'full_address' => 'Jl. Sudirman No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $this->buyer->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 200000,
            'is_selected' => true,
        ]);

        $this->actingAs($this->buyer)->post('/checkout', [
            'address_id' => $address->id,
        ]);

        $order = Order::where('user_id', $this->buyer->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals(200000, (float) $order->total_amount);
        $this->assertEquals(10.00, (float) $order->commission_percent);
        $this->assertEquals(20000, (float) $order->commission_amount);
        $this->assertEquals(180000, (float) $order->seller_net);
    }

    public function test_commission_snapshot_does_not_change_when_platform_rate_is_updated_later(): void
    {
        // 1. Buat pesanan dengan rate saat ini (5%)
        $order = Order::factory()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'processing',
        ]);

        // 2. Admin mengubah rate komisi global menjadi 15%
        $this->actingAs($this->admin)->put('/admin/komisi/global', [
            'commission_percent' => 15.0,
        ])->assertRedirect();

        $this->assertEquals(15.0, (float) PlatformSetting::get('commission_percent'));

        // 3. Verifikasi pesanan lama tetap memiliki snapshot 5%, 5000, 95000
        $order->refresh();
        $this->assertEquals(5.00, (float) $order->commission_percent);
        $this->assertEquals(5000, (float) $order->commission_amount);
        $this->assertEquals(95000, (float) $order->seller_net);
    }

    public function test_only_processing_shipped_completed_orders_are_included_in_commission_reports(): void
    {
        // Order pending - tidak boleh dihitung
        Order::factory()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'pending',
        ]);

        // Order cancelled - tidak boleh dihitung
        Order::factory()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'cancelled',
        ]);

        // Order completed - dihitung
        Order::factory()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 200000,
            'commission_percent' => 5.0,
            'commission_amount' => 10000,
            'seller_net' => 190000,
            'status' => 'completed',
        ]);

        // Order processing - dihitung
        Order::factory()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'processing',
        ]);

        // Cek halaman laporan komisi admin
        $adminResponse = $this->actingAs($this->admin)->get('/admin/komisi');
        $adminResponse->assertOk();
        // Total komisi yang terhitung harus 10.000 + 5.000 = 15.000 (bukan 25.000)
        $adminResponse->assertSee('15.000');
        $adminResponse->assertSee('285.000'); // Total seller net: 190k + 95k

        // Cek dashboard seller
        $sellerResponse = $this->actingAs($this->seller)->get('/penjual');
        $sellerResponse->assertOk();
        $sellerResponse->assertSee('15.000');
        $sellerResponse->assertSee('285.000');
    }

    public function test_seller_cannot_change_commission_rate(): void
    {
        // Seller mencoba mengubah rate global
        $responseGlobal = $this->actingAs($this->seller)->put('/admin/komisi/global', [
            'commission_percent' => 1.0,
        ]);
        $responseGlobal->assertForbidden();

        // Seller mencoba mengubah override komisi toko
        $responseStore = $this->actingAs($this->seller)->patch('/admin/toko/'.$this->store->id.'/commission', [
            'custom_commission_percent' => 0.0,
        ]);
        $responseStore->assertForbidden();

        $this->assertEquals(5.0, (float) PlatformSetting::get('commission_percent'));
        $this->assertNull($this->store->fresh()->custom_commission_percent);
    }

    public function test_commission_percentage_validation_between_0_and_50(): void
    {
        // Di bawah 0 (negatif) ditolak
        $this->actingAs($this->admin)->put('/admin/komisi/global', [
            'commission_percent' => -5,
        ])->assertSessionHasErrors(['commission_percent']);

        // Di atas 50 ditolak
        $this->actingAs($this->admin)->put('/admin/komisi/global', [
            'commission_percent' => 55,
        ])->assertSessionHasErrors(['commission_percent']);

        // 0% diperbolehkan (bebas komisi)
        $this->actingAs($this->admin)->put('/admin/komisi/global', [
            'commission_percent' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0.0, (float) PlatformSetting::get('commission_percent'));

        // 50% diperbolehkan
        $this->actingAs($this->admin)->put('/admin/komisi/global', [
            'commission_percent' => 50,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(50.0, (float) PlatformSetting::get('commission_percent'));

        // Validasi pada override toko
        $this->actingAs($this->admin)->patch('/admin/toko/'.$this->store->id.'/commission', [
            'custom_commission_percent' => 60,
        ])->assertSessionHasErrors(['custom_commission_percent']);

        $this->actingAs($this->admin)->patch('/admin/toko/'.$this->store->id.'/commission', [
            'custom_commission_percent' => 12.5,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(12.5, (float) $this->store->fresh()->custom_commission_percent);
    }

    public function test_seller_order_detail_displays_commission_and_net_income(): void
    {
        $order = Order::factory()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 150000,
            'commission_percent' => 5.0,
            'commission_amount' => 7500,
            'seller_net' => 142500,
            'status' => 'processing',
        ]);

        $response = $this->actingAs($this->seller)->get('/penjual/pesanan/'.$order->invoice_number);
        $response->assertOk();
        $response->assertSee('Potongan Komisi Platform (5.0%)');
        $response->assertSee('7.500');
        $response->assertSee('Penghasilan Bersih Toko');
        $response->assertSee('142.500');
    }

    public function test_commission_calculation_with_fractional_numbers_and_exact_sum_rule(): void
    {
        // Atur persentase komisi toko menjadi 7.5%
        $this->store->update(['custom_commission_percent' => 7.5]);

        $product = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'price' => 33333,
            'stock' => 10,
            'is_active' => true,
        ]);

        $address = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'full_address' => 'Jl. Sudirman No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $this->buyer->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 33333,
            'is_selected' => true,
        ]);

        $this->actingAs($this->buyer)->post('/checkout', [
            'address_id' => $address->id,
        ])->assertRedirect();

        $order = Order::where('user_id', $this->buyer->id)->latest()->first();
        $this->assertNotNull($order);

        // 33333 * 0.075 = 2499.975 -> round 2 desimal = 2499.98
        $this->assertEquals(33333.00, (float) $order->total_amount);
        $this->assertEquals(7.50, (float) $order->commission_percent);
        $this->assertEquals(2499.98, (float) $order->commission_amount);
        // seller_net = 33333 - 2499.98 = 30833.02
        $this->assertEquals(30833.02, (float) $order->seller_net);
        // Penjumlahan komisi + seller_net HARUS sama persis dengan total_amount
        $this->assertEquals(
            (float) $order->total_amount,
            round((float) $order->commission_amount + (float) $order->seller_net, 2)
        );
    }

    public function test_order_with_voucher_calculates_commission_from_subtotal_before_discount(): void
    {
        // Komisi platform global 5%
        PlatformSetting::set('commission_percent', 5.0);

        $product = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'price' => 100000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $address = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'full_address' => 'Jl. Sudirman No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);

        // Buat voucher diskon Rp 20.000
        $voucher = \App\Models\Voucher::create([
            'code' => 'DISKON20K',
            'name' => 'Diskon 20 Ribu',
            'type' => 'fixed',
            'discount_amount' => 20000,
            'min_spend' => 50000,
            'is_active' => true,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(5),
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $this->buyer->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 100000,
            'is_selected' => true,
        ]);

        // Terapkan voucher di session
        $this->actingAs($this->buyer)->withSession(['checkout_voucher' => 'DISKON20K'])->post('/checkout', [
            'address_id' => $address->id,
        ])->assertRedirect();

        $order = Order::where('user_id', $this->buyer->id)->latest()->first();
        $this->assertNotNull($order);

        // Subtotal kotor sebelum diskon: 100.000
        $this->assertEquals(100000.00, (float) $order->total_amount);
        $this->assertEquals(20000.00, (float) $order->discount_amount);
        // Komisi 5% dihitung dari 100.000 (bukan dari 80.000)
        $this->assertEquals(5000.00, (float) $order->commission_amount);
        // Pendapatan bersih penjual: 100.000 - 5.000 = 95.000
        $this->assertEquals(95000.00, (float) $order->seller_net);
    }
}
