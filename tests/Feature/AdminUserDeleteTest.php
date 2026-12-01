<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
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
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUserDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $otherAdmin;
    private User $buyer;
    private User $seller;
    private Store $store;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);

        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->otherAdmin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id, 'remember_token' => 'secret-token']);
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
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_soft_delete_buyer_preserving_completed_transactions_and_audit_log(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'status' => 'completed',
            'total_amount' => 100000,
            'final_amount' => 100000,
            'commission_amount' => 5000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'DOKU',
            'amount' => 100000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->buyer->id));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Akun pengguna berhasil dihapus.');

        $this->assertSoftDeleted('users', ['id' => $this->buyer->id]);

        $deletedBuyer = User::withTrashed()->find($this->buyer->id);
        $this->assertFalse($deletedBuyer->is_active);
        $this->assertNull($deletedBuyer->remember_token);

        // Historical order & payment remain intact and can read deleted user
        $order->refresh();
        $this->assertEquals('100000.00', $order->final_amount);
        $this->assertEquals('5000.00', $order->commission_amount);
        $this->assertEquals($this->buyer->email, $order->user->email);

        // Audit log recorded
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $this->admin->id,
            'target_user_id' => $this->buyer->id,
            'action' => 'delete_user',
            'status' => 'success',
        ]);
    }

    public function test_admin_can_soft_delete_seller_deactivating_store_and_blocking_product_purchase(): void
    {
        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->seller->id));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Akun pengguna berhasil dihapus.');

        $this->assertSoftDeleted('users', ['id' => $this->seller->id]);
        $this->store->refresh();
        $this->assertFalse($this->store->is_active);

        // Deleted seller's product cannot be added to cart by buyer
        $cartResponse = $this->actingAs($this->buyer)
            ->post(route('cart.store'), [
                'product_id' => $this->product->id,
                'quantity' => 1,
            ]);
        $cartResponse->assertSessionHas('error');
    }

    public function test_admin_cannot_delete_self_or_other_admin(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin->id))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->otherAdmin->id))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $this->otherAdmin->id]);
    }

    public function test_buyer_and_seller_cannot_access_admin_delete_or_restore_endpoints(): void
    {
        $this->actingAs($this->buyer)
            ->delete(route('admin.users.destroy', $this->seller->id))
            ->assertStatus(403);

        $this->actingAs($this->seller)
            ->delete(route('admin.users.destroy', $this->buyer->id))
            ->assertStatus(403);

        $this->actingAs($this->buyer)
            ->patch(route('admin.users.restore', $this->seller->id))
            ->assertStatus(403);
    }

    public function test_user_with_active_transaction_or_complaint_cannot_be_deleted(): void
    {
        Order::factory()->create([
            'user_id' => $this->buyer->id,
            'store_id' => $this->store->id,
            'status' => 'processing',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->buyer->id))
            ->assertSessionHas('error', 'Akun tidak dapat dihapus karena masih memiliki transaksi atau komplain yang belum diselesaikan.');

        $this->assertNotSoftDeleted('users', ['id' => $this->buyer->id]);

        // Also test seller with active order
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->seller->id))
            ->assertSessionHas('error', 'Akun tidak dapat dihapus karena masih memiliki transaksi atau komplain yang belum diselesaikan.');

        $this->assertNotSoftDeleted('users', ['id' => $this->seller->id]);

        // Test user with active complaint on a completed order
        $buyerRole = Role::where('slug', 'buyer')->first();
        $buyerWithComplaint = User::factory()->create(['role_id' => $buyerRole->id]);
        $completedOrder = Order::factory()->create([
            'user_id' => $buyerWithComplaint->id,
            'store_id' => $this->store->id,
            'status' => 'completed',
        ]);
        Complaint::create([
            'complaint_number' => 'CMP-TEST-001',
            'order_id' => $completedOrder->id,
            'buyer_id' => $buyerWithComplaint->id,
            'store_id' => $this->store->id,
            'category' => 'damaged_item',
            'subject' => 'Barang rusak',
            'description' => 'Barang rusak saat diterima',
            'status' => 'open',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $buyerWithComplaint->id))
            ->assertSessionHas('error', 'Akun tidak dapat dihapus karena masih memiliki transaksi atau komplain yang belum diselesaikan.');

        $this->assertNotSoftDeleted('users', ['id' => $buyerWithComplaint->id]);
    }

    public function test_deleted_user_cannot_login_and_active_session_is_invalidated(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->buyer->id))
            ->assertRedirect(route('admin.users.index'));

        auth()->logout();
        $this->flushSession();

        // Attempt login
        $loginResponse = $this->post('/login', [
            'email' => $this->buyer->email,
            'password' => 'password',
        ]);
        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active session on deleted user is rejected by EnsureUserIsActive
        $deletedUser = User::withTrashed()->find($this->buyer->id);
        $this->actingAs($deletedUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_restore_deleted_account_without_auto_activating_store(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->seller->id))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $this->seller->id]);
        $this->assertFalse($this->store->fresh()->is_active);

        $restoreResponse = $this->actingAs($this->admin)
            ->patch(route('admin.users.restore', $this->seller->id));

        $restoreResponse->assertRedirect(route('admin.users.index', ['status' => 'trashed']))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted('users', ['id' => $this->seller->id]);
        $this->assertTrue($this->seller->fresh()->is_active);

        // Store remains inactive until verified/activated explicitly
        $this->assertFalse($this->store->fresh()->is_active);

        // Audit log recorded
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $this->admin->id,
            'target_user_id' => $this->seller->id,
            'action' => 'restore_user',
            'status' => 'success',
        ]);
    }
}
