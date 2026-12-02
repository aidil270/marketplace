<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StationeryCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stationery_category_exists_without_duplicates_and_integrates_across_marketplace(): void
    {
        // 1. Pastikan migration membuat kategori secara otomatis & seeder idempoten tanpa duplikasi
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $categories = Category::where('slug', 'alat-tulis-kantor')->get();
        $this->assertCount(1, $categories);

        $atk = $categories->first();
        $this->assertSame('Alat Tulis Kantor', $atk->name);
        $this->assertSame('physical', $atk->listing_type);
        $this->assertTrue($atk->is_active);
        $this->assertNotEmpty($atk->icon);

        // 2. Muncul di homepage dengan 0 item saat belum ada produk
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk()
            ->assertSee('Alat Tulis Kantor')
            ->assertSee('0 item');

        // 3. Tersedia pada form Tambah Produk, Filter Seller, dan Admin Kategori; bukan kategori Jasa
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $seller = User::factory()->create(['role_id' => $sellerRole->id]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $store = Store::factory()->create([
            'user_id' => $seller->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $createResponse = $this->actingAs($seller)->get(route('seller.products.create'));
        $createResponse->assertOk()->assertSee('Alat Tulis Kantor');

        // Tidak muncul pada daftar kategori Jasa
        $this->assertFalse(
            Category::where('is_active', true)->service()->where('slug', 'alat-tulis-kantor')->exists()
        );

        // Penjual mencoba membuat Jasa dengan kategori ATK harus ditolak
        $this->actingAs($seller)
            ->post(route('seller.products.store'), [
                'listing_type' => Product::LISTING_SERVICE,
                'name' => 'Jasa Salah Kategori',
                'category_id' => $atk->id,
                'price' => 50000,
                'description' => 'Tes validasi kategori fisik vs jasa',
                'service_mode' => 'online',
                'pricing_unit' => 'per_job',
                'service_availability' => 'available',
            ])
            ->assertSessionHasErrors('category_id');

        // 4. Tambah produk fisik pada kategori ATK -> masuk Produk Terbaru, bukan Produk Terlaris
        $product = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $atk->id,
            'listing_type' => Product::LISTING_PHYSICAL,
            'name' => 'Pulpen Gel Hitam 0.5mm',
            'is_active' => true,
            'stock' => 25,
        ]);

        // Edit produk menampilkan kategori ATK
        $this->actingAs($seller)
            ->get(route('seller.products.edit', $product))
            ->assertOk()
            ->assertSee('Alat Tulis Kantor');

        // Filter produk seller & filter katalog publik
        $this->actingAs($seller)
            ->get(route('seller.products.index', ['category_id' => $atk->id]))
            ->assertOk()
            ->assertSee('Pulpen Gel Hitam 0.5mm');

        $this->get(route('products.index', ['kategori' => 'alat-tulis-kantor']))
            ->assertOk()
            ->assertSee('Pulpen Gel Hitam 0.5mm');

        // Admin Kelola Kategori menampilkan ATK
        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Alat Tulis Kantor');

        // Homepage: jumlah item menjadi 1 item, produk masuk Produk Terbaru, tidak masuk Produk Terlaris (0 terjual)
        $homeAfter = $this->get(route('home'));
        $homeAfter->assertOk()
            ->assertSee('1 item')
            ->assertSee('Pulpen Gel Hitam 0.5mm');

        $latestProducts = $homeAfter->viewData('latestProducts');
        $topProducts = $homeAfter->viewData('topProducts');
        $this->assertTrue($latestProducts->contains('id', $product->id));
        $this->assertFalse($topProducts->contains('id', $product->id));
    }
}
