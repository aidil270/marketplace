<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CategoryCountAndPermanentUserDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $otherAdmin;
    private User $buyer;
    private User $seller;
    private Store $store;
    private Category $catElektronik;
    private Category $catKosong;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);

        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->otherAdmin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id, 'email' => 'pembeli.lama@tokoku.com']);
        $this->seller = User::factory()->create(['role_id' => $sellerRole->id, 'email' => 'penjual.lama@tokoku.com']);

        $this->store = Store::factory()->create([
            'user_id' => $this->seller->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $this->catElektronik = Category::factory()->create(['name' => 'Elektronik', 'slug' => 'elektronik', 'is_active' => true]);
        $this->catKosong = Category::factory()->create(['name' => 'Otomotif', 'slug' => 'otomotif', 'is_active' => true]);
    }

    public function test_category_product_counts_match_actual_visibility_rules_and_exclude_inactive_deleted_unverified_and_variants(): void
    {
        // 1. Produk valid (dihitung 1)
        $validProduct = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => true,
            'stock' => 5,
        ]);

        // 2. Produk valid dengan 3 varian (tetap dihitung 1, bukan 3)
        $variantProduct = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => true,
            'stock' => 0,
        ]);
        ProductVariant::create(['product_id' => $variantProduct->id, 'name' => 'Warna', 'value' => 'Hitam', 'stock' => 3]);
        ProductVariant::create(['product_id' => $variantProduct->id, 'name' => 'Warna', 'value' => 'Putih', 'stock' => 4]);
        ProductVariant::create(['product_id' => $variantProduct->id, 'name' => 'Warna', 'value' => 'Biru', 'stock' => 2]);

        // 3. Produk nonaktif (tidak dihitung)
        Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => false,
            'stock' => 10,
        ]);

        // 4. Produk soft-deleted (tidak dihitung)
        $deletedProd = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => true,
            'stock' => 10,
        ]);
        $deletedProd->delete();

        // 5. Produk toko belum terverifikasi (tidak dihitung)
        $pendingSeller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->firstOrFail()->id]);
        $pendingStore = Store::factory()->create(['user_id' => $pendingSeller->id, 'is_active' => true, 'verification_status' => 'pending']);
        Product::factory()->create([
            'store_id' => $pendingStore->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => true,
            'stock' => 10,
        ]);

        // 6. Produk toko terhapus (tidak dihitung)
        $trashedSeller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->firstOrFail()->id]);
        $trashedStore = Store::factory()->create(['user_id' => $trashedSeller->id, 'is_active' => true, 'verification_status' => 'approved']);
        Product::factory()->create([
            'store_id' => $trashedStore->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => true,
            'stock' => 10,
        ]);
        $trashedStore->delete();

        // 7. Produk penjual terhapus (tidak dihitung)
        $deletedSeller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->firstOrFail()->id]);
        $deletedSellerStore = Store::factory()->create(['user_id' => $deletedSeller->id, 'is_active' => true, 'verification_status' => 'approved']);
        Product::factory()->create([
            'store_id' => $deletedSellerStore->id,
            'category_id' => $this->catElektronik->id,
            'is_active' => true,
            'stock' => 10,
        ]);
        $deletedSeller->delete();

        // Homepage harus menampilkan Elektronik = 2 item dan Otomotif = 0 item
        $home = $this->get(route('home'));
        $home->assertOk();
        $categories = $home->viewData('categories');
        $elektronik = $categories->firstWhere('id', $this->catElektronik->id);
        $otomotif = $categories->firstWhere('id', $this->catKosong->id);

        $this->assertSame(2, (int) $elektronik->products_count);
        $this->assertSame(0, (int) $otomotif->products_count);
        $home->assertSee('2 item');
        $home->assertSee('0 item');

        // Katalog /produk harus konsisten menampilkan jumlah yang sama
        $catalog = $this->get(route('products.index'));
        $catalog->assertOk();
        $catalogCategories = $catalog->viewData('categories');
        $this->assertSame(2, (int) $catalogCategories->firstWhere('id', $this->catElektronik->id)->products_count);
        $this->assertSame(0, (int) $catalogCategories->firstWhere('id', $this->catKosong->id)->products_count);

        // Jika toko dihapus, kategori otomatis menjadi 0 item
        $this->store->delete();
        $homeAfter = $this->get(route('home'));
        $this->assertSame(0, (int) $homeAfter->viewData('categories')->firstWhere('id', $this->catElektronik->id)->products_count);
    }

    public function test_permanent_delete_without_history_hard_deletes_user_and_allows_email_reuse(): void
    {
        $oldEmail = $this->buyer->email;
        $oldId = $this->buyer->id;

        // Soft delete terlebih dahulu
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $oldId))
            ->assertRedirect(route('admin.users.index'));

        // Selama masih soft-deleted, registrasi dengan email yang sama masih ditolak
        $this->post('/logout');
        $this->post('/register', [
            'name' => 'Coba Duplikat',
            'email' => $oldEmail,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('email');

        // Konfirmasi selain HAPUS ditolak
        $this->actingAs($this->admin)->delete(route('admin.users.force-destroy', $oldId), [
            'confirm_text' => 'SALAH',
        ])->assertSessionHasErrors('confirm_text');

        // Hapus permanen oleh admin dengan ketik HAPUS
        $this->actingAs($this->admin)->delete(route('admin.users.force-destroy', $oldId), [
            'confirm_text' => 'HAPUS',
        ])->assertRedirect(route('admin.users.index', ['status' => 'trashed']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $oldId]);

        // Tidak dapat dipulihkan lagi
        $this->actingAs($this->admin)->patch(route('admin.users.restore', $oldId))
            ->assertSessionHas('error');

        // Registrasi ulang dengan email yang sama berhasil dan mendapat ID baru
        $this->post('/logout');
        $this->post('/register', [
            'name' => 'Pembeli Baru',
            'email' => $oldEmail,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])->assertRedirect(route('dashboard', absolute: false));

        $newUser = User::where('email', $oldEmail)->firstOrFail();
        $this->assertNotSame($oldId, $newUser->id);
        $this->assertTrue(Hash::check('PasswordBaru123!', $newUser->password));
    }

    public function test_permanent_delete_with_completed_transactions_anonymizes_user_preserves_history_and_releases_email(): void
    {
        $oldEmail = $this->buyer->email;
        $oldId = $this->buyer->id;

        $product = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $this->catElektronik->id,
            'price' => 75000,
            'stock' => 5,
        ]);

        $order = Order::factory()->create([
            'user_id' => $oldId,
            'store_id' => $this->store->id,
            'status' => 'completed',
            'total_amount' => 75000,
            'shipping_cost' => 10000,
            'final_amount' => 85000,
            'commission_percent' => 5.00,
            'commission_amount' => 3750.00,
            'seller_net' => 71250.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 75000,
            'quantity' => 1,
            'subtotal' => 75000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'transaction_id' => 'PAY/HIST/001',
            'amount' => 85000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Soft delete lalu hapus permanen
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $oldId));
        $this->actingAs($this->admin)->delete(route('admin.users.force-destroy', $oldId), [
            'confirm_text' => 'HAPUS',
        ])->assertRedirect(route('admin.users.index', ['status' => 'trashed']))
            ->assertSessionHas('success');

        $anonymized = User::withTrashed()->findOrFail($oldId);
        $this->assertSame('Pengguna Terhapus', $anonymized->name);
        $this->assertNotSame($oldEmail, $anonymized->email);
        $this->assertNotNull($anonymized->permanently_deleted_at);
        $this->assertFalse($anonymized->is_active);

        // Riwayat pesanan, pembayaran, dan komisi tetap utuh
        $order->refresh();
        $this->assertSame('85000.00', $order->final_amount);
        $this->assertSame('3750.00', $order->commission_amount);
        $this->assertSame('Pengguna Terhapus', $order->user->name);

        // Akun yang dianonimkan permanen tidak dapat dipulihkan atau login
        $this->actingAs($this->admin)->patch(route('admin.users.restore', $oldId))
            ->assertSessionHas('error');

        $this->post('/logout');
        $this->post('/login', [
            'email' => $anonymized->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        // Email lama dapat dipakai untuk Tambah Pengguna atau Registrasi baru tanpa mewarisi pesanan lama
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Pengguna Pengganti',
            'email' => $oldEmail,
            'role' => 'buyer',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $newUser = User::where('email', $oldEmail)->firstOrFail();
        $this->assertNotSame($oldId, $newUser->id);
        $this->assertSame(0, $newUser->orders()->count());
    }

    public function test_permanent_delete_security_and_active_transaction_guards(): void
    {
        // Guest & non-admin ditolak
        $this->delete(route('admin.users.force-destroy', $this->buyer->id), ['confirm_text' => 'HAPUS'])
            ->assertRedirect(route('login'));

        foreach ([$this->buyer, $this->seller] as $nonAdmin) {
            $this->actingAs($nonAdmin)->delete(route('admin.users.force-destroy', $this->buyer->id), ['confirm_text' => 'HAPUS'])
                ->assertForbidden();
        }

        // Admin tidak dapat menghapus permanen dirinya sendiri atau admin lain
        $this->otherAdmin->delete();
        $this->actingAs($this->admin)->delete(route('admin.users.force-destroy', $this->admin->id), ['confirm_text' => 'HAPUS'])
            ->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.users.force-destroy', $this->otherAdmin->id), ['confirm_text' => 'HAPUS'])
            ->assertSessionHas('error');

        // Akun dengan transaksi aktif tidak dapat dihapus permanen
        $this->buyer->delete();
        Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'status' => 'processing',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.users.force-destroy', $this->buyer->id), [
            'confirm_text' => 'HAPUS',
        ])->assertSessionHas('error', 'Akun tidak dapat dihapus permanen karena masih memiliki transaksi atau komplain yang belum diselesaikan.');
    }
}
