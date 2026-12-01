<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\PlatformReview;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontAndRankingTest extends TestCase
{
    use RefreshDatabase;

    private function createSellerStore(string $email = 'seller-sf@example.com'): array
    {
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);

        $seller = User::factory()->create([
            'role_id' => $sellerRole->id,
            'email' => $email,
            'is_active' => true,
        ]);

        $store = Store::factory()->create([
            'user_id' => $seller->id,
            'name' => 'Toko Profil UI QA',
            'slug' => 'toko-profil-ui-qa',
            'description' => "Paragraf pertama toko.\n\nParagraf kedua dengan emoji 🚀.",
            'logo' => '/media/stores/logos/sample-logo.png',
            'banner' => '/media/stores/banners/sample-banner.png',
            'city' => 'Jakarta Selatan',
            'phone' => '081234567890',
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $buyer = User::factory()->create([
            'role_id' => $buyerRole->id,
            'is_active' => true,
        ]);

        return [$seller, $store, $buyer];
    }

    public function test_storefront_ui_stats_tabs_description_and_no_default_five_rating(): void
    {
        [$seller, $store, $buyer] = $this->createSellerStore();

        $physCat = Category::factory()->create(['listing_type' => 'physical', 'is_active' => true]);
        $svcCat = Category::where('slug', 'pembuatan-website')->firstOrFail();

        $phys = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $physCat->id,
            'listing_type' => 'physical',
            'name' => 'Produk Fisik Toko A',
            'price' => 100000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $svc = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $svcCat->id,
            'listing_type' => 'service',
            'name' => 'Jasa Web Toko A',
            'price' => 250000,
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

        // Produk nonaktif tidak boleh tampil atau dihitung
        Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $physCat->id,
            'listing_type' => 'physical',
            'name' => 'Produk Nonaktif Rahasia',
            'stock' => 5,
            'is_active' => false,
        ]);

        // PlatformReview tidak boleh memengaruhi rating toko
        $order = Order::create([
            'invoice_number' => 'INV/20261201/PRV01',
            'order_type' => 'physical',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'total_amount' => 100000,
            'shipping_cost' => 10000,
            'final_amount' => 110000,
            'status' => 'completed',
        ]);
        PlatformReview::create([
            'user_id' => $buyer->id,
            'order_id' => $order->id,
            'rating' => 5,
            'comment' => 'Platform bagus',
        ]);

        // Tanpa ulasan produk/jasa -> tampilkan "Belum ada penilaian", bukan 5.0
        $res = $this->get(route('stores.show', $store->slug));
        $res->assertOk()
            ->assertSee($store->logo_url, false)
            ->assertSee($store->banner_url, false)
            ->assertSee('Toko Terverifikasi')
            ->assertDontSee('Official Seller')
            ->assertSee('Belum ada penilaian')
            ->assertSee('Paragraf pertama toko.')
            ->assertSee('Paragraf kedua dengan emoji 🚀.')
            ->assertSee('Produk &amp; Jasa Toko', false)
            ->assertSee('Semua (2)')
            ->assertSee('Produk (1)')
            ->assertSee('Jasa (1)')
            ->assertSee('Ulasan (0)')
            ->assertDontSee('Produk Nonaktif Rahasia');

        // Tab Produk hanya produk fisik
        $this->get(route('stores.show', [$store->slug, 'tab' => 'physical']))
            ->assertOk()
            ->assertSee('Produk Fisik Toko A')
            ->assertDontSee('Jasa Web Toko A');

        // Tab Jasa hanya jasa
        $this->get(route('stores.show', [$store->slug, 'tab' => 'service']))
            ->assertOk()
            ->assertSee('Jasa Web Toko A')
            ->assertDontSee('Produk Fisik Toko A');

        // Tab Ulasan kosong
        $this->get(route('stores.show', [$store->slug, 'tab' => 'reviews']))
            ->assertOk()
            ->assertSee('Belum ada ulasan dari pelanggan.');

        // Tambah ulasan asli rating 4 -> rating toko menjadi 4.0
        $item = $order->items()->create([
            'product_id' => $phys->id,
            'product_name' => $phys->name,
            'product_price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);
        Review::create([
            'user_id' => $buyer->id,
            'product_id' => $phys->id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'rating' => 4,
            'comment' => 'Barang bagus dan sesuai.',
        ]);

        $this->get(route('stores.show', [$store->slug, 'tab' => 'reviews']))
            ->assertOk()
            ->assertSee('4.0')
            ->assertSee('Ulasan (1)')
            ->assertSee('Barang bagus dan sesuai.');

        // Pemilik toko melihat "Kelola Toko", bukan "Chat Toko"
        $this->actingAs($seller)->get(route('stores.show', $store->slug))
            ->assertOk()
            ->assertSee('Kelola Toko')
            ->assertDontSee('Chat Toko');

        // Pencarian dalam toko
        $this->get(route('stores.show', [$store->slug, 'q' => 'TidakAdaItem123']))
            ->assertOk()
            ->assertSee('Tidak ada hasil yang sesuai dengan pencarian Anda.');
    }

    public function test_homepage_latest_and_bestseller_sections_and_badges_use_completed_orders_only(): void
    {
        [, $store, $buyer] = $this->createSellerStore('seller-rank@example.com');
        $physCat = Category::factory()->create(['listing_type' => 'physical', 'is_active' => true]);
        $svcCat = Category::where('slug', 'desain-grafis')->firstOrFail();

        $newPhys = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $physCat->id,
            'listing_type' => 'physical',
            'name' => 'Produk Baru Tanpa Penjualan',
            'price' => 50000,
            'stock' => 100,
            'created_at' => now(),
            'is_active' => true,
        ]);

        $oldPhys = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $physCat->id,
            'listing_type' => 'physical',
            'name' => 'Produk Lama Terjual',
            'price' => 75000,
            'stock' => 20,
            'created_at' => now()->subDays(10),
            'updated_at' => now(),
            'is_active' => true,
        ]);

        $newSvc = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $svcCat->id,
            'listing_type' => 'service',
            'name' => 'Jasa Baru Tanpa Order',
            'price' => 120000,
            'stock' => 0,
            'pricing_unit' => 'per_job',
            'service_mode' => 'online',
            'service_duration_min' => 1,
            'service_duration_max' => 2,
            'service_duration_unit' => 'hari',
            'service_availability' => 'available',
            'created_at' => now(),
            'is_active' => true,
        ]);

        // Pesanan pending/processing/cancelled TIDAK dihitung sebagai terlaris
        foreach (['pending', 'processing', 'cancelled'] as $idx => $status) {
            $o = Order::create([
                'invoice_number' => "INV/20261201/NON{$idx}",
                'order_type' => 'physical',
                'user_id' => $buyer->id,
                'store_id' => $store->id,
                'total_amount' => 50000,
                'shipping_cost' => 10000,
                'final_amount' => 60000,
                'status' => $status,
            ]);
            $o->items()->create([
                'product_id' => $newPhys->id,
                'listing_type' => 'physical',
                'product_name' => $newPhys->name,
                'product_price' => 50000,
                'quantity' => 10,
                'subtotal' => 500000,
            ]);
        }

        // Saat belum ada penjualan selesai: Produk Terlaris & Jasa Terlaris DISEMBUNYIKAN
        $homeBefore = $this->get(route('home'));
        $homeBefore->assertOk()
            ->assertSee('Produk Terbaru')
            ->assertSee('Jasa Terbaru')
            ->assertSee('Produk Baru Tanpa Penjualan')
            ->assertSee('Jasa Baru Tanpa Order')
            ->assertDontSee('Produk Terlaris')
            ->assertDontSee('Jasa Terlaris');

        // Cek rule badge Baru (7 hari dari created_at, bukan updated_at)
        $this->assertTrue($newPhys->isNewListing());
        $this->assertFalse($oldPhys->isNewListing());

        // Buat pesanan COMPLETED untuk oldPhys (qty 3) dan newSvc (1 order)
        $completedPhysOrder = Order::create([
            'invoice_number' => 'INV/20261201/CMP01',
            'order_type' => 'physical',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'total_amount' => 225000,
            'shipping_cost' => 10000,
            'final_amount' => 235000,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        $completedPhysOrder->items()->create([
            'product_id' => $oldPhys->id,
            'listing_type' => 'physical',
            'product_name' => $oldPhys->name,
            'product_price' => 75000,
            'quantity' => 3,
            'subtotal' => 225000,
        ]);

        $completedSvcOrder = Order::create([
            'invoice_number' => 'INV/20261201/CMP02',
            'order_type' => 'service',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'total_amount' => 120000,
            'shipping_cost' => 0,
            'final_amount' => 120000,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        $completedSvcOrder->items()->create([
            'product_id' => $newSvc->id,
            'listing_type' => 'service',
            'product_name' => $newSvc->name,
            'product_price' => 120000,
            'quantity' => 1,
            'subtotal' => 120000,
        ]);

        $homeAfter = $this->get(route('home'));
        $homeAfter->assertOk()
            ->assertSee('Produk Terlaris')
            ->assertSee('Jasa Terlaris')
            ->assertSee('3 terjual')
            ->assertSee('1 selesai');
    }
}
