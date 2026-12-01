<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\PaymentGroup;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\DokuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): array
    {
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $seller = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $buyer = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);

        return compact('admin', 'seller', 'buyer');
    }

    private function createApprovedSellerStore(string $email = 'seller-svc@example.com'): array
    {
        $roles = $this->seedRoles();
        $user = User::factory()->create([
            'role_id' => $roles['seller']->id,
            'email' => $email,
            'is_active' => true,
        ]);

        $store = Store::factory()->create([
            'user_id' => $user->id,
            'city' => 'Jakarta Selatan',
            'phone' => '081234567890',
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        return [$user, $store];
    }

    public function test_seller_can_create_physical_product_and_service_with_conditional_validation(): void
    {
        Storage::fake('public');
        [$seller, $store] = $this->createApprovedSellerStore();

        $physicalCategory = Category::factory()->create(['listing_type' => 'physical', 'is_active' => true]);
        $serviceCategory = Category::where('slug', 'pembuatan-website')->firstOrFail();

        // 1. Buat produk fisik
        $this->actingAs($seller)->post(route('seller.products.store'), [
            'listing_type' => 'physical',
            'name' => 'Mouse Gaming Wireless',
            'category_id' => $physicalCategory->id,
            'description' => 'Mouse gaming presisi tinggi.',
            'price' => 199000,
            'stock' => 15,
            'weight' => 300,
            'is_active' => 1,
        ])->assertRedirect(route('seller.products.index'));

        $physical = Product::where('name', 'Mouse Gaming Wireless')->firstOrFail();
        $this->assertSame('physical', $physical->listing_type);
        $this->assertSame(15, $physical->stock);
        $this->assertSame(300, $physical->weight);

        // 2. Buat jasa tanpa berat & stok fisik, dengan foto portofolio
        $portfolio = UploadedFile::fake()->image('portfolio.png', 400, 300);
        $this->actingAs($seller)->post(route('seller.products.store'), [
            'listing_type' => 'service',
            'name' => 'Jasa Pembuatan Website TokoKu',
            'category_id' => $serviceCategory->id,
            'description' => 'Pembuatan website Laravel profesional.',
            'price' => 250000,
            'pricing_unit' => 'per_job',
            'service_mode' => 'online',
            'service_duration_min' => 3,
            'service_duration_max' => 5,
            'service_duration_unit' => 'hari',
            'service_scope' => 'Landing page + admin panel',
            'service_terms' => 'Materi disiapkan klien',
            'service_availability' => 'available',
            'is_active' => 1,
            'images' => [$portfolio],
        ])->assertRedirect(route('seller.products.index'));

        $service = Product::where('name', 'Jasa Pembuatan Website TokoKu')->firstOrFail();
        $this->assertSame('service', $service->listing_type);
        $this->assertSame(0, $service->stock);
        $this->assertNull($service->weight);
        $this->assertSame('per_job', $service->pricing_unit);
        $this->assertSame('online', $service->service_mode);
        $this->assertSame('3–5 hari', $service->service_estimate_label);
        $this->assertCount(1, $service->images);

        // 3. Validasi silang kategori: jasa tidak boleh pakai kategori produk fisik
        $this->actingAs($seller)->post(route('seller.products.store'), [
            'listing_type' => 'service',
            'name' => 'Jasa Salah Kategori',
            'category_id' => $physicalCategory->id,
            'description' => 'Harus ditolak.',
            'price' => 100000,
            'pricing_unit' => 'per_job',
            'service_mode' => 'online',
            'service_duration_min' => 1,
            'service_duration_max' => 2,
            'service_duration_unit' => 'hari',
            'service_availability' => 'available',
        ])->assertSessionHasErrors('category_id');

        // 4. Jenis pelayanan datang ke lokasi pelanggan wajib mengisi wilayah pelayanan
        $this->actingAs($seller)->post(route('seller.products.store'), [
            'listing_type' => 'service',
            'name' => 'Jasa Servis AC Rumah',
            'category_id' => $serviceCategory->id,
            'description' => 'Servis AC panggilan.',
            'price' => 120000,
            'pricing_unit' => 'per_session',
            'service_mode' => 'onsite_customer',
            'service_duration_min' => 1,
            'service_duration_max' => 2,
            'service_duration_unit' => 'jam',
            'service_availability' => 'available',
        ])->assertSessionHasErrors('service_area');
    }

    public function test_homepage_and_service_category_counts_are_dynamic_and_exclude_deleted_stores(): void
    {
        [$seller, $store] = $this->createApprovedSellerStore('seller-cat@example.com');
        $serviceCategory = Category::where('slug', 'desain-grafis')->firstOrFail();

        $activeService = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $serviceCategory->id,
            'listing_type' => 'service',
            'name' => 'Jasa Desain Logo Bisnis',
            'price' => 150000,
            'stock' => 0,
            'weight' => null,
            'pricing_unit' => 'per_job',
            'service_mode' => 'online',
            'service_duration_min' => 2,
            'service_duration_max' => 4,
            'service_duration_unit' => 'hari',
            'service_availability' => 'available',
            'is_active' => true,
        ]);

        // Jasa nonaktif tidak boleh dihitung
        Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $serviceCategory->id,
            'listing_type' => 'service',
            'name' => 'Jasa Nonaktif',
            'price' => 100000,
            'stock' => 0,
            'service_availability' => 'available',
            'is_active' => false,
        ]);

        $this->assertSame(1, Category::whereKey($serviceCategory->id)->withCount(['products' => fn ($q) => $q->available()->service()])->first()->products_count);

        $this->get(route('home', ['type' => 'service']))
            ->assertOk()
            ->assertSee('Kategori Jasa')
            ->assertSee('Jasa Desain Logo Bisnis')
            ->assertDontSee('Jasa Nonaktif');

        $this->get(route('products.show', $activeService->slug))
            ->assertOk()
            ->assertSee('Pesan Jasa')
            ->assertSee('Chat Penyedia Jasa')
            ->assertSee('2–4 hari');

        // Jika toko dihapus, jumlah kategori jasa menjadi 0
        $store->delete();
        $this->assertSame(0, Category::whereKey($serviceCategory->id)->withCount(['products' => fn ($q) => $q->available()->service()])->first()->products_count);
    }

    public function test_online_service_checkout_has_zero_shipping_and_mixed_cart_splits_orders_with_accurate_commission(): void
    {
        $roles = $this->seedRoles();
        [$seller, $store] = $this->createApprovedSellerStore('seller-mix@example.com');
        $buyer = User::factory()->create(['role_id' => $roles['buyer']->id, 'is_active' => true]);

        $address = Address::create([
            'user_id' => $buyer->id,
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'phone_number' => '081299998888',
            'full_address' => 'Jl. Sudirman No. 10',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);

        $physCat = Category::factory()->create(['listing_type' => 'physical', 'is_active' => true]);
        $svcCat = Category::where('slug', 'jasa-pemrograman')->firstOrFail();

        $physical = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $physCat->id,
            'listing_type' => 'physical',
            'name' => 'Keyboard Mekanikal',
            'price' => 300000,
            'stock' => 10,
            'weight' => 800,
            'is_active' => true,
        ]);

        $service = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $svcCat->id,
            'listing_type' => 'service',
            'name' => 'Jasa Bugfix Laravel',
            'price' => 200000,
            'stock' => 0,
            'weight' => null,
            'pricing_unit' => 'per_job',
            'service_mode' => 'online',
            'service_duration_min' => 1,
            'service_duration_max' => 2,
            'service_duration_unit' => 'hari',
            'service_availability' => 'available',
            'is_active' => true,
        ]);

        // 1. Checkout jasa online saja tanpa address_id -> berhasil dengan ongkir Rp0
        $this->actingAs($buyer)->post(route('cart.store'), [
            'product_id' => $service->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->actingAs($buyer)->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Tanpa Ongkos Kirim (Rp0)');

        // Tambah produk fisik ke keranjang yang sama (mixed cart)
        $this->actingAs($buyer)->post(route('cart.store'), [
            'product_id' => $physical->id,
            'quantity' => 1,
        ])->assertRedirect();

        // Mock DokuService::createCheckout agar tidak memanggil API eksternal
        $this->mock(DokuService::class, function ($mock) {
            $mock->shouldReceive('createCheckout')->andReturn(['payment_url' => 'https://sandbox.doku.com/test']);
            $mock->shouldReceive('markAsPaid')->passthru();
        });

        $this->actingAs($buyer)->post(route('checkout.process'), [
            'address_id' => $address->id,
            'courier' => 'jnt',
            'notes' => 'Mohon diproses segera',
        ])->assertRedirect();

        $paymentGroup = PaymentGroup::where('user_id', $buyer->id)->firstOrFail();
        $orders = Order::where('payment_group_id', $paymentGroup->id)->get();
        $this->assertCount(2, $orders);

        $physOrder = $orders->firstWhere('order_type', 'physical');
        $svcOrder = $orders->firstWhere('order_type', 'service');
        $this->assertNotNull($physOrder);
        $this->assertNotNull($svcOrder);

        // Produk fisik kena ongkir (Rp14.000), jasa Rp0
        $this->assertSame(14000.0, (float) $physOrder->shipping_cost);
        $this->assertSame(0.0, (float) $svcOrder->shipping_cost);
        $this->assertSame(314000.0 + 200000.0, (float) $paymentGroup->total_amount);

        // Komisi default 5%
        $this->assertSame(10000.0, (float) $svcOrder->commission_amount);
        $this->assertSame(190000.0, (float) $svcOrder->seller_net);

        // Simulasikan pembayaran sukses: stok fisik berkurang, stok jasa tetap 0 (tidak negatif)
        app(DokuService::class)->markAsPaid($paymentGroup, ['status' => 'SUCCESS']);
        $physical->refresh();
        $service->refresh();
        $this->assertSame(9, $physical->stock);
        $this->assertSame(0, $service->stock);
    }

    public function test_service_order_lifecycle_review_and_complaint(): void
    {
        $roles = $this->seedRoles();
        [$seller, $store] = $this->createApprovedSellerStore('seller-life@example.com');
        $buyer = User::factory()->create(['role_id' => $roles['buyer']->id, 'is_active' => true]);
        $outsider = User::factory()->create(['role_id' => $roles['buyer']->id, 'is_active' => true]);

        $svcCat = Category::where('slug', 'digital-marketing')->firstOrFail();
        $service = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $svcCat->id,
            'listing_type' => 'service',
            'name' => 'Jasa Iklan Sosmed',
            'price' => 400000,
            'stock' => 0,
            'pricing_unit' => 'per_package',
            'service_mode' => 'online',
            'service_duration_min' => 3,
            'service_duration_max' => 7,
            'service_duration_unit' => 'hari',
            'service_availability' => 'available',
            'is_active' => true,
        ]);

        $order = Order::create([
            'invoice_number' => 'INV/20261201/SVC001',
            'order_type' => 'service',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'total_amount' => 400000,
            'shipping_cost' => 0,
            'shipping_method' => 'service',
            'shipping_estimate' => '3–7 hari',
            'service_mode' => 'online',
            'service_location' => 'Layanan Online / Digital',
            'discount_amount' => 0,
            'final_amount' => 400000,
            'commission_percent' => 5,
            'commission_amount' => 20000,
            'seller_net' => 380000,
            'status' => 'pending',
        ]);

        $orderItem = $order->items()->create([
            'product_id' => $service->id,
            'listing_type' => 'service',
            'product_name' => $service->name,
            'product_price' => 400000,
            'quantity' => 1,
            'subtotal' => 400000,
        ]);

        // Belum dibayar -> tidak bisa mulai dikerjakan
        $this->actingAs($seller)
            ->post(route('seller.orders.start-service', $order->invoice_number))
            ->assertRedirect();
        $this->assertSame('pending', $order->fresh()->status);

        // Tandai sudah dibayar (processing)
        $order->update(['status' => 'processing']);

        // Tidak boleh lompat langsung ke selesai-jasa sebelum mulai-jasa
        $this->actingAs($seller)
            ->post(route('seller.orders.complete-service', $order->invoice_number))
            ->assertRedirect();
        $this->assertNull($order->fresh()->service_completed_at);

        // Resi pengiriman kurir ditolak untuk pesanan jasa
        $this->actingAs($seller)
            ->post(route('seller.orders.ship', $order->invoice_number), [
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE123',
            ])->assertRedirect();
        $this->assertSame('processing', $order->fresh()->status);

        // Mulai pengerjaan jasa
        $this->actingAs($seller)
            ->post(route('seller.orders.start-service', $order->invoice_number))
            ->assertRedirect(route('seller.orders.show', $order->invoice_number));
        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->service_started_at);

        // Pembeli belum boleh konfirmasi selesai sebelum penyedia menandai pekerjaan selesai
        $this->actingAs($buyer)
            ->post(route('orders.complete', $order->id))
            ->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->status);

        // Penyedia menandai pekerjaan selesai
        $this->actingAs($seller)
            ->post(route('seller.orders.complete-service', $order->invoice_number))
            ->assertRedirect(route('seller.orders.show', $order->invoice_number));
        $this->assertNotNull($order->fresh()->service_completed_at);

        // Pengguna lain ditolak mengakses detail pesanan jasa
        $this->actingAs($outsider)->get(route('orders.show', $order->id))->assertForbidden();

        // Pembeli mengonfirmasi jasa selesai
        $this->actingAs($buyer)
            ->post(route('orders.complete', $order->id))
            ->assertRedirect(route('orders.show', $order->id));
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);

        // Ulasan jasa berfungsi
        $this->actingAs($buyer)->post(route('reviews.store', ['order' => $order->id, 'orderItem' => $orderItem->id]), [
            'rating' => 5,
            'comment' => 'Pengerjaan jasa sangat memuaskan dan tepat waktu.',
        ])->assertRedirect(route('orders.show', $order->id));

        $this->assertDatabaseHas('reviews', [
            'order_item_id' => $orderItem->id,
            'rating' => 5,
        ]);

        // Komplain jasa dengan kategori khusus jasa berfungsi
        $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'hasil_tidak_sesuai',
            'subject' => 'Revisi laporan belum lengkap',
            'description' => 'Mohon lengkapi laporan performa iklan mingguan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints', [
            'order_id' => $order->id,
            'category' => 'hasil_tidak_sesuai',
        ]);
    }

    public function test_admin_can_manage_categories_and_cannot_delete_used_category(): void
    {
        $roles = $this->seedRoles();
        $admin = User::factory()->create(['role_id' => $roles['admin']->id, 'is_active' => true]);
        [, $store] = $this->createApprovedSellerStore('seller-admcat@example.com');

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Jasa Arsitektur',
            'listing_type' => 'service',
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $cat = Category::where('name', 'Jasa Arsitektur')->firstOrFail();
        $this->assertSame('service', $cat->listing_type);

        // Jika dipakai oleh jasa, tidak dapat dihapus
        Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $cat->id,
            'listing_type' => 'service',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $cat))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $cat->id]);
    }
}
