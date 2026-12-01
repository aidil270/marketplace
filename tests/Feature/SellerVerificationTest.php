<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles yang dibutuhkan
        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Seller']);
        Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Buyer']);
    }

    public function test_store_create_without_specifying_status_defaults_to_pending(): void
    {
        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);

        $store = Store::create([
            'user_id' => $seller->id,
            'name' => 'Toko Default Baru',
            'slug' => 'toko-default-baru',
            'city' => 'Surabaya',
            'phone' => '081299887766',
            'is_active' => true,
        ]);

        $this->assertEquals('pending', $store->verification_status);
        $this->assertTrue($store->isPending());
        $this->assertFalse($store->isApproved());
    }

    public function test_seller_registration_via_register_and_via_penjual_daftar_both_result_in_pending_store(): void
    {
        // 1. Registrasi via /register pilihan role seller
        $this->post('/register', [
            'name' => 'Calon Penjual Register',
            'email' => 'calon_reg@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'seller',
            'store_name' => 'Toko Jalur Register',
            'city' => 'Jakarta Barat',
            'phone' => '08111222333',
        ])->assertRedirect('/penjual');

        $userReg = User::where('email', 'calon_reg@example.com')->first();
        $this->assertNotNull($userReg);
        $this->assertEquals('pending', $userReg->store->verification_status);

        // 2. Registrasi via /penjual/daftar untuk buyer yang sudah ada
        $buyer = User::factory()->create(['role_id' => Role::where('slug', 'buyer')->first()->id]);

        $this->actingAs($buyer)->post('/penjual/daftar', [
            'name' => 'Toko Jalur Onboarding',
            'city' => 'Bandung',
            'phone' => '08222333444',
            'address' => 'Jl. Braga No. 10',
            'description' => 'Toko baju berkualitas',
        ])->assertRedirect('/penjual');

        $buyer->refresh();
        $this->assertTrue($buyer->isSeller());
        $this->assertNotNull($buyer->store);
        $this->assertEquals('pending', $buyer->store->verification_status);
        $this->assertTrue($buyer->store->isPending());
    }

    public function test_pending_store_cannot_be_checked_out_and_products_hidden_from_public(): void
    {
        $category = Category::factory()->create();
        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $product = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'is_active' => true,
            'stock' => 10,
            'price' => 50000,
        ]);

        // Verifikasi produk tidak muncul di publik
        $this->get('/produk')->assertOk()->assertDontSee($product->name);
        $this->get('/toko/'.$store->slug)->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee($product->name);

        // Verifikasi checkout diblokir jika toko belum disetujui
        $buyer = User::factory()->create(['role_id' => Role::where('slug', 'buyer')->first()->id]);
        $address = \App\Models\Address::create([
            'user_id' => $buyer->id,
            'recipient_name' => 'Pembeli Uji',
            'phone_number' => '081234567890',
            'full_address' => 'Jl. Sudirman No. 12',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);

        $cart = \App\Models\Cart::firstOrCreate(['user_id' => $buyer->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 50000,
            'is_selected' => true,
        ]);

        $checkoutResponse = $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $address->id,
        ]);

        $checkoutResponse->assertRedirect('/keranjang');
        $checkoutResponse->assertSessionHas('error');
    }

    public function test_newly_registered_seller_has_pending_store_verification(): void
    {
        $response = $this->post('/register', [
            'name' => 'Calon Penjual',
            'email' => 'calon@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'seller',
            'store_name' => 'Toko Harapan Baru',
            'city' => 'Jakarta Selatan',
            'phone' => '081234567890',
        ]);

        $response->assertRedirect('/penjual');

        $user = User::where('email', 'calon@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isSeller());

        $store = $user->store;
        $this->assertNotNull($store);
        $this->assertEquals('pending', $store->verification_status);
        $this->assertFalse($store->isApproved());
        $this->assertTrue($store->isPending());
    }

    public function test_products_of_unapproved_store_do_not_appear_in_available_scope_or_public_pages(): void
    {
        $category = Category::factory()->create();
        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $product = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'is_active' => true,
            'stock' => 10,
        ]);

        // Tidak muncul di Product::available()
        $availableProducts = Product::available()->get();
        $this->assertFalse($availableProducts->contains('id', $product->id));

        // Tidak muncul di halaman katalog produk
        $response = $this->get('/produk');
        $response->assertOk();
        $response->assertDontSee($product->name);

        // Halaman toko publik mengembalikan 404 untuk toko yang belum approved
        $storeResponse = $this->get('/toko/'.$store->slug);
        $storeResponse->assertNotFound();
    }

    public function test_cannot_add_products_from_unapproved_store_to_cart(): void
    {
        $category = Category::factory()->create();
        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $product = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'is_active' => true,
            'stock' => 10,
        ]);

        $buyer = User::factory()->create(['role_id' => Role::where('slug', 'buyer')->first()->id]);

        $response = $this->actingAs($buyer)->post('/keranjang', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_admin_can_approve_pending_store(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'is_active' => true,
            'stock' => 10,
        ]);

        $response = $this->actingAs($admin)->patch('/admin/toko/'.$store->id.'/approve');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $store->refresh();
        $this->assertEquals('approved', $store->verification_status);
        $this->assertTrue($store->isApproved());
        $this->assertNotNull($store->verified_at);
        $this->assertEquals($admin->id, $store->verified_by);

        // Setelah disetujui, produk langsung tampil di scope available
        $this->assertTrue(Product::available()->where('products.id', $product->id)->exists());
    }

    public function test_admin_can_reject_store_with_reason(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $response = $this->actingAs($admin)->patch('/admin/toko/'.$store->id.'/reject', [
            'rejection_reason' => 'Nomor WhatsApp toko tidak aktif dan alamat palsu.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $store->refresh();
        $this->assertEquals('rejected', $store->verification_status);
        $this->assertTrue($store->isRejected());
        $this->assertEquals('Nomor WhatsApp toko tidak aktif dan alamat palsu.', $store->rejection_reason);
        $this->assertEquals($admin->id, $store->verified_by);
    }

    public function test_reject_store_requires_rejection_reason(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $response = $this->actingAs($admin)->patch('/admin/toko/'.$store->id.'/reject', [
            'rejection_reason' => '',
        ]);

        $response->assertSessionHasErrors(['rejection_reason']);
        $store->refresh();
        $this->assertEquals('pending', $store->verification_status);
    }

    public function test_seller_can_reapply_after_rejection(): void
    {
        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->rejected('Data alamat toko tidak lengkap')->create(['user_id' => $seller->id]);

        $this->assertTrue($store->isRejected());

        $response = $this->actingAs($seller)->patch('/penjual/toko/ajukan-ulang');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $store->refresh();
        $this->assertEquals('pending', $store->verification_status);
        $this->assertTrue($store->isPending());
        $this->assertNull($store->rejection_reason);
    }

    public function test_seller_dashboard_displays_proper_banner_according_to_status(): void
    {
        $seller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        $store = Store::factory()->pending()->create(['user_id' => $seller->id]);

        $response = $this->actingAs($seller)->get('/penjual');
        $response->assertOk();
        $response->assertSee('Menunggu Verifikasi Admin');

        $store->update([
            'verification_status' => 'rejected',
            'rejection_reason' => 'Perbaiki nomor WhatsApp toko',
        ]);

        $responseRejected = $this->actingAs($seller->fresh(['store']))->get('/penjual');
        $responseRejected->assertOk();
        $responseRejected->assertSee('Verifikasi Toko Ditolak');
        $responseRejected->assertSee('Perbaiki nomor WhatsApp toko');
        $responseRejected->assertSee('Ajukan Ulang Verifikasi');
    }
}
