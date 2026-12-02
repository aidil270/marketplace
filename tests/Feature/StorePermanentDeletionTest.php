<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorePermanentDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function createRoleUser(string $slug, string $name): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_admin_can_permanently_hard_delete_trashed_store_without_history_and_owner_can_register_new_store(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('stores/logos/test-logo.jpg', 'logo');
        Storage::disk('public')->put('products/test-prod.jpg', 'prod');

        $admin = $this->createRoleUser('admin', 'Administrator');
        $seller = $this->createRoleUser('seller', 'Penjual');
        $buyer = $this->createRoleUser('buyer', 'Pembeli');
        $otherSeller = $this->createRoleUser('seller', 'Penjual Lain');

        $category = Category::create(['name' => 'Makanan & Minuman', 'slug' => 'makanan-minuman', 'is_active' => true]);

        $store = Store::factory()->create([
            'user_id' => $seller->id,
            'name' => 'Toko Uji Hapus',
            'slug' => 'toko-uji-hapus',
            'logo' => '/media/stores/logos/test-logo.jpg',
            'is_active' => false,
            'verification_status' => 'approved',
        ]);
        $store->delete();

        $otherStore = Store::factory()->create([
            'user_id' => $otherSeller->id,
            'name' => 'Toko Lain Aman',
            'slug' => 'toko-lain-aman',
            'is_active' => true,
            'verification_status' => 'approved',
        ]);

        $physical = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'listing_type' => 'physical',
            'name' => 'Ayam Pecak Test',
            'slug' => 'ayam-pecak-test',
            'description' => 'Desc',
            'price' => 25000,
            'stock' => 10,
            'weight' => 400,
            'is_active' => true,
        ]);
        ProductImage::create(['product_id' => $physical->id, 'image_path' => '/media/products/test-prod.jpg', 'is_primary' => true]);
        ProductVariant::create(['product_id' => $physical->id, 'name' => 'Level', 'value' => 'Pedas', 'additional_price' => 0, 'stock' => 5]);

        $service = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'listing_type' => 'service',
            'name' => 'Jasa Masak Test',
            'slug' => 'jasa-masak-test',
            'description' => 'Desc',
            'price' => 50000,
            'stock' => 1,
            'weight' => 0,
            'is_active' => true,
        ]);

        $otherProduct = Product::create([
            'store_id' => $otherStore->id,
            'category_id' => $category->id,
            'listing_type' => 'physical',
            'name' => 'Produk Toko Lain',
            'slug' => 'produk-toko-lain',
            'description' => 'Desc',
            'price' => 15000,
            'stock' => 10,
            'weight' => 300,
            'is_active' => true,
        ]);

        $cart = Cart::create(['user_id' => $buyer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $physical->id, 'quantity' => 1]);
        Wishlist::create(['user_id' => $buyer->id, 'product_id' => $service->id]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.stores.force-destroy', $store->id), [
                'confirm_text' => 'HAPUS',
            ]);

        $response->assertRedirect(route('admin.stores.index', ['status' => 'trashed']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stores', ['id' => $store->id]);
        $this->assertDatabaseMissing('products', ['id' => $physical->id]);
        $this->assertDatabaseMissing('products', ['id' => $service->id]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $physical->id]);
        $this->assertDatabaseMissing('wishlists', ['product_id' => $service->id]);

        Storage::disk('public')->assertMissing('stores/logos/test-logo.jpg');
        Storage::disk('public')->assertMissing('products/test-prod.jpg');

        // Toko & produk lain tetap aman
        $this->assertDatabaseHas('stores', ['id' => $otherStore->id]);
        $this->assertDatabaseHas('products', ['id' => $otherProduct->id]);

        // Akun pemilik tetap ada & bisa daftar toko baru tanpa error 500 di Seller Center
        $this->assertDatabaseHas('users', ['id' => $seller->id, 'deleted_at' => null]);
        $this->actingAs($seller)->get(route('seller.dashboard'))->assertRedirect(route('seller.register'));
        $this->actingAs($seller)->get(route('seller.register'))->assertOk();
    }

    public function test_permanent_delete_preserves_completed_transaction_history_while_removing_offerings_from_marketplace(): void
    {
        $admin = $this->createRoleUser('admin', 'Administrator');
        $seller = $this->createRoleUser('seller', 'Penjual');
        $buyer = $this->createRoleUser('buyer', 'Pembeli');
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik', 'is_active' => true]);

        $store = Store::factory()->create([
            'user_id' => $seller->id,
            'name' => 'Toko Riwayat',
            'slug' => 'toko-riwayat',
            'is_active' => false,
            'verification_status' => 'approved',
        ]);

        $soldProduct = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'listing_type' => 'physical',
            'name' => 'Mouse Gaming',
            'slug' => 'mouse-gaming',
            'description' => 'Desc',
            'price' => 150000,
            'stock' => 5,
            'weight' => 200,
            'is_active' => true,
        ]);

        $unsoldService = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'listing_type' => 'service',
            'name' => 'Jasa Rakit PC',
            'slug' => 'jasa-rakit-pc',
            'description' => 'Desc',
            'price' => 200000,
            'stock' => 1,
            'weight' => 0,
            'is_active' => true,
        ]);

        $order = Order::create([
            'invoice_number' => 'INV-HIST-001',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'total_amount' => 150000,
            'shipping_cost' => 10000,
            'discount_amount' => 0,
            'final_amount' => 160000,
            'commission_percent' => 5,
            'commission_amount' => 7500,
            'seller_net' => 142500,
            'status' => 'completed',
            'completed_at' => now(),
            'shipping_address' => 'Jl. Merdeka No. 1',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $soldProduct->id,
            'listing_type' => 'physical',
            'product_name' => 'Mouse Gaming',
            'product_price' => 150000,
            'quantity' => 1,
            'subtotal' => 150000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'doku',
            'amount' => 160000,
            'status' => 'paid',
        ]);

        $store->delete();

        $this->actingAs($admin)
            ->delete(route('admin.stores.force-destroy', $store->id), ['confirm_text' => 'HAPUS'])
            ->assertRedirect(route('admin.stores.index', ['status' => 'trashed']))
            ->assertSessionHas('success');

        // Jasa tanpa histori di-hard-delete
        $this->assertDatabaseMissing('products', ['id' => $unsoldService->id]);

        // Produk dengan histori diarsipkan permanen & tidak tersedia di marketplace
        $archivedProduct = Product::withTrashed()->find($soldProduct->id);
        $this->assertNotNull($archivedProduct);
        $this->assertNotNull($archivedProduct->permanently_deleted_at);
        $this->assertFalse($archivedProduct->is_active);
        $this->assertSame(0, $archivedProduct->stock);
        $this->assertSame(0, Product::available()->where('id', $soldProduct->id)->count());

        // URL produk lama tidak bisa diakses/dibeli lagi
        $this->get('/produk/mouse-gaming')->assertNotFound();

        // Toko diarsipkan permanen & tidak bisa dipulihkan
        $archivedStore = Store::withTrashed()->find($store->id);
        $this->assertNotNull($archivedStore->permanently_deleted_at);
        $this->actingAs($admin)->patch(route('admin.stores.restore', $store->id))->assertSessionHas('error');

        // Histori transaksi, item, pembayaran, dan komisi tetap utuh
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'final_amount' => 160000,
            'commission_amount' => 7500,
            'seller_net' => 142500,
        ]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_name' => 'Mouse Gaming']);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'paid']);

        // Kategori sinkron menjadi 0
        $activeInCategory = Product::available()->where('category_id', $category->id)->count();
        $this->assertSame(0, $activeInCategory);

        // Pemilik tetap bisa mendaftar toko baru dengan ID baru tanpa mewarisi produk lama
        $this->actingAs($seller)->post(route('seller.register.store'), [
            'name' => 'Toko Baru Pemilik',
            'city' => 'Jakarta',
            'phone' => '081234567890',
        ])->assertRedirect(route('seller.dashboard'));

        $newStore = $seller->fresh()->store;
        $this->assertNotNull($newStore);
        $this->assertNotSame($store->id, $newStore->id);
        $this->assertSame(0, $newStore->products()->count());
    }

    public function test_permanent_delete_is_blocked_for_active_orders_active_service_orders_active_complaints_wrong_confirm_and_non_admin(): void
    {
        $admin = $this->createRoleUser('admin', 'Administrator');
        $seller = $this->createRoleUser('seller', 'Penjual');
        $buyer = $this->createRoleUser('buyer', 'Pembeli');

        $store = Store::factory()->create(['user_id' => $seller->id, 'is_active' => false]);
        $store->delete();

        // Non-admin ditolak (403)
        $this->actingAs($buyer)->delete(route('admin.stores.force-destroy', $store->id), ['confirm_text' => 'HAPUS'])->assertForbidden();

        // Wrong confirmation text
        $this->actingAs($admin)->delete(route('admin.stores.force-destroy', $store->id), ['confirm_text' => 'SALAH'])->assertSessionHasErrors('confirm_text');

        // Active service order blocks permanent deletion
        $order = Order::create([
            'invoice_number' => 'INV-ACT-001',
            'order_type' => 'service',
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'total_amount' => 100000,
            'shipping_cost' => 0,
            'discount_amount' => 0,
            'final_amount' => 100000,
            'status' => 'processing',
            'shipping_address' => '-',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.stores.force-destroy', $store->id), ['confirm_text' => 'HAPUS'])
            ->assertSessionHas('error', 'Toko tidak dapat dihapus permanen karena masih memiliki transaksi atau komplain yang belum diselesaikan.');

        // Complete order, then create active complaint
        $order->update(['status' => 'completed']);
        Complaint::create([
            'complaint_number' => 'CMP-TEST-001',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
            'category' => 'layanan',
            'subject' => 'Kendala layanan',
            'description' => 'Butuh mediasi',
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.stores.force-destroy', $store->id), ['confirm_text' => 'HAPUS'])
            ->assertSessionHas('error', 'Toko tidak dapat dihapus permanen karena masih memiliki transaksi atau komplain yang belum diselesaikan.');
    }
}
