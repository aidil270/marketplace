<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AdminAuditLog;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserCreateAndStoreDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $buyer;
    private User $seller;
    private Store $store;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);

        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id]);
        $this->seller = User::factory()->create(['role_id' => $sellerRole->id]);

        $this->store = Store::factory()->create([
            'user_id' => $this->seller->id,
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $category = Category::factory()->create();
        $this->product = Product::factory()->create([
            'store_id' => $this->store->id,
            'category_id' => $category->id,
            'is_active' => true,
            'stock' => 10,
            'price' => 50000,
        ]);
    }

    public function test_admin_can_create_active_buyer_account_with_hashed_password_and_audit_log(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Pembeli Baru QA',
            'email' => 'pembelibaru@tokoku.com',
            'phone' => '081234567890',
            'role' => 'buyer',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success', 'Pengguna berhasil ditambahkan.');

        $created = User::where('email', 'pembelibaru@tokoku.com')->firstOrFail();
        $this->assertTrue($created->isBuyer());
        $this->assertTrue($created->is_active);
        $this->assertNotEquals('Secret123!', $created->password);
        $this->assertTrue(Hash::check('Secret123!', $created->password));

        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $this->admin->id,
            'target_user_id' => $created->id,
            'action' => 'create_user',
            'status' => 'success',
        ]);

        // Akun aktif dapat login
        $this->post('/logout');
        $loginResponse = $this->post('/login', [
            'email' => 'pembelibaru@tokoku.com',
            'password' => 'Secret123!',
        ]);
        $loginResponse->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($created);
    }

    public function test_admin_can_create_seller_without_auto_approving_store_and_inactive_account_cannot_login(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Penjual Baru QA',
            'email' => 'penjualbaru@tokoku.com',
            'phone' => '081299887766',
            'role' => 'seller',
            'password' => 'Seller123!',
            'password_confirmation' => 'Seller123!',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $sellerUser = User::where('email', 'penjualbaru@tokoku.com')->firstOrFail();
        $this->assertTrue($sellerUser->isSeller());
        $this->assertNull($sellerUser->store);

        // Penjual baru diarahkan ke pendaftaran toko yang menghasilkan status pending
        $this->actingAs($sellerUser)->get(route('seller.dashboard'))
            ->assertRedirect(route('seller.register'));

        $this->actingAs($sellerUser)->post(route('seller.register.store'), [
            'name' => 'Toko Baru Penjual',
            'city' => 'Bandung',
            'phone' => '081299887766',
            'description' => 'Deskripsi toko baru',
        ])->assertRedirect(route('seller.dashboard'));

        $sellerUser->refresh();
        $this->assertNotNull($sellerUser->store);
        $this->assertSame('pending', $sellerUser->store->verification_status);

        // Buat akun nonaktif dan pastikan tidak bisa login
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Akun Nonaktif',
            'email' => 'nonaktif@tokoku.com',
            'phone' => '081200001111',
            'role' => 'buyer',
            'password' => 'Nonaktif123!',
            'password_confirmation' => 'Nonaktif123!',
            'is_active' => '0',
        ])->assertRedirect(route('admin.users.index'));

        $inactive = User::where('email', 'nonaktif@tokoku.com')->firstOrFail();
        $this->assertFalse($inactive->is_active);

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'nonaktif@tokoku.com',
            'password' => 'Nonaktif123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_duplicate_email_active_or_soft_deleted_and_admin_role_manipulation_are_rejected(): void
    {
        // Email aktif duplikat ditolak
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Duplikat Aktif',
            'email' => $this->buyer->email,
            'role' => 'buyer',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => '1',
        ])->assertSessionHasErrors('email');

        // Email soft-deleted duplikat ditolak
        $this->buyer->delete();
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Duplikat Terhapus',
            'email' => $this->buyer->email,
            'role' => 'buyer',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => '1',
        ])->assertSessionHasErrors('email');

        // Manipulasi role menjadi admin ditolak
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Admin Palsu',
            'email' => 'adminpalsu@tokoku.com',
            'role' => 'admin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'adminpalsu@tokoku.com']);
    }

    public function test_non_admin_and_guest_cannot_create_user_or_delete_restore_store(): void
    {
        $this->post(route('admin.users.store'), [])->assertRedirect(route('login'));
        $this->delete(route('admin.stores.destroy', $this->store->id))->assertRedirect(route('login'));
        $this->patch(route('admin.stores.restore', $this->store->id))->assertRedirect(route('login'));

        foreach ([$this->buyer, $this->seller] as $nonAdmin) {
            $this->actingAs($nonAdmin)->post(route('admin.users.store'), [
                'name' => 'Hack',
                'email' => 'hack@tokoku.com',
                'role' => 'buyer',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'is_active' => '1',
            ])->assertForbidden();

            $this->actingAs($nonAdmin)->delete(route('admin.stores.destroy', $this->store->id))
                ->assertForbidden();

            $this->actingAs($nonAdmin)->patch(route('admin.stores.restore', $this->store->id))
                ->assertForbidden();
        }
    }

    public function test_admin_can_soft_delete_and_restore_store_preserving_history_commission_and_owner(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'status' => 'completed',
            'total_amount' => 50000,
            'shipping_cost' => 10000,
            'final_amount' => 60000,
            'commission_percent' => 5.00,
            'commission_amount' => 2500.00,
            'seller_net' => 47500.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'product_price' => 50000,
            'quantity' => 1,
            'subtotal' => 50000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'transaction_id' => 'PAY/STORE/001',
            'amount' => 60000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.stores.destroy', $this->store->id));

        $response->assertRedirect(route('admin.stores.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('stores', ['id' => $this->store->id]);

        // Akun pemilik tidak ikut terhapus dan masih bisa login
        $this->seller->refresh();
        $this->assertNull($this->seller->deleted_at);

        // Produk toko terhapus tidak tampil di katalog & tidak dapat dibeli/di-checkout
        $this->assertFalse(Product::available()->whereKey($this->product->id)->exists());
        $this->get(route('stores.show', $this->store->slug))->assertNotFound();

        $this->actingAs($this->buyer)->post(route('cart.store'), [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ])->assertSessionHas('error');

        // Jika sudah ada di keranjang sebelumnya, checkout ditolak
        $cart = Cart::create(['user_id' => $this->buyer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'is_selected' => true,
        ]);
        $address = Address::create([
            'user_id' => $this->buyer->id,
            'recipient_name' => 'Pembeli',
            'phone_number' => '081234567890',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran',
            'postal_code' => '12180',
            'full_address' => 'Jl. Sudirman No. 1',
            'is_primary' => true,
        ]);

        $this->actingAs($this->buyer)->post(route('checkout.process'), [
            'address_id' => $address->id,
            'courier' => 'jne_reg',
        ])->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        // Seller center pengelolaan toko terhapus ditolak
        $this->actingAs($this->seller)->get(route('seller.dashboard'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        // Riwayat pesanan, pembayaran, komisi, dan relasi store historis tetap ada
        $order->refresh();
        $this->assertSame('5.00', $order->commission_percent);
        $this->assertSame('2500.00', $order->commission_amount);
        $this->assertSame($this->store->id, $order->store?->id);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'paid']);

        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $this->admin->id,
            'target_store_id' => $this->store->id,
            'action' => 'delete_store',
            'status' => 'success',
        ]);

        // Pulihkan toko
        $restoreResponse = $this->actingAs($this->admin)
            ->patch(route('admin.stores.restore', $this->store->id));

        $restoreResponse->assertRedirect(route('admin.stores.index', ['status' => 'trashed']));
        $restoreResponse->assertSessionHas('success');

        $this->store->refresh();
        $this->assertNull($this->store->deleted_at);
        $this->assertSame('approved', $this->store->verification_status);

        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $this->admin->id,
            'target_store_id' => $this->store->id,
            'action' => 'restore_store',
            'status' => 'success',
        ]);
    }

    public function test_store_with_active_order_or_complaint_cannot_be_deleted_and_pending_store_stays_inactive_on_restore(): void
    {
        Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'status' => 'processing',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.stores.destroy', $this->store->id))
            ->assertSessionHas('error', 'Toko tidak dapat dihapus karena masih memiliki transaksi atau komplain yang belum diselesaikan.');

        $this->assertNotSoftDeleted('stores', ['id' => $this->store->id]);

        // Toko pending yang dihapus dan dipulihkan tidak boleh otomatis aktif
        $pendingSeller = User::factory()->create([
            'role_id' => Role::where('slug', 'seller')->firstOrFail()->id,
        ]);
        $pendingStore = Store::factory()->create([
            'user_id' => $pendingSeller->id,
            'is_active' => false,
            'verification_status' => 'pending',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.stores.destroy', $pendingStore->id))
            ->assertRedirect(route('admin.stores.index'));
        $this->assertSoftDeleted('stores', ['id' => $pendingStore->id]);

        $this->actingAs($this->admin)->patch(route('admin.stores.restore', $pendingStore->id))
            ->assertRedirect(route('admin.stores.index', ['status' => 'trashed']));

        $pendingStore->refresh();
        $this->assertNull($pendingStore->deleted_at);
        $this->assertSame('pending', $pendingStore->verification_status);
        $this->assertFalse($pendingStore->is_active);
    }
}
