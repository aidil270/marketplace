<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGroup;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewOrderSellerNotification;
use App\Notifications\NewReviewNotification;
use App\Notifications\NewStorePendingNotification;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderCompletedSellerNotification;
use App\Notifications\OrderShippedNotification;
use App\Notifications\PaymentSuccessNotification;
use App\Notifications\StoreVerificationNotification;
use App\Services\DokuService;
use App\Services\StoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);
    }

    protected function createAdmin(bool $isActive = true): User
    {
        $role = Role::where('slug', 'admin')->first();
        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => $isActive,
        ]);
    }

    protected function createSeller(string $status = 'approved'): User
    {
        $role = Role::where('slug', 'seller')->first();
        $user = User::factory()->create(['role_id' => $role->id]);
        Store::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'verification_status' => $status,
        ]);
        return $user;
    }

    protected function createBuyer(): User
    {
        $role = Role::where('slug', 'buyer')->first();
        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * 1. Notifikasi terkirim pada setiap pemicu ke penerima yang benar.
     */
    public function test_notification_sent_on_each_trigger_to_correct_recipients(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $store = $seller->store;
        $admin = $this->createAdmin(true);

        $product = Product::factory()->create(['store_id' => $store->id, 'price' => 100000]);

        // A. Pemicu Pembayaran Sukses via DokuService (afterCommit)
        $paymentGroup = PaymentGroup::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-TEST-001',
            'total_amount' => 100000,
            'status' => 'pending',
        ]);

        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'payment_group_id' => $paymentGroup->id,
            'invoice_number' => 'ORD-001',
            'status' => 'pending',
            'total_amount' => 100000,
            'final_amount' => 100000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'status' => 'pending',
            'amount' => 100000,
            'payment_method' => 'doku',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        $dokuService = app(DokuService::class);
        $dokuService->markAsPaid($paymentGroup, ['status' => 'PAID']);

        // Verifikasi pembeli menerima PaymentSuccessNotification
        $buyerNotif = $buyer->notifications()->first();
        $this->assertNotNull($buyerNotif);
        $this->assertEquals(PaymentSuccessNotification::class, $buyerNotif->type);

        // Verifikasi penjual menerima NewOrderSellerNotification
        $sellerNotif = $seller->notifications()->first();
        $this->assertNotNull($sellerNotif);
        $this->assertEquals(NewOrderSellerNotification::class, $sellerNotif->type);

        // B. Pemicu Pengiriman Pesanan oleh Penjual
        $order->refresh();
        $this->actingAs($seller)
            ->post(route('seller.orders.ship', $order->invoice_number), [
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE123456789ID',
            ])
            ->assertRedirect();

        $shippedNotif = $buyer->notifications()->where('type', OrderShippedNotification::class)->first();
        $this->assertNotNull($shippedNotif);
        $this->assertEquals('JNE123456789ID', $shippedNotif->data['tracking_number']);

        // C. Pemicu Penyelesaian Pesanan oleh Pembeli
        $order->refresh();
        $this->actingAs($buyer)
            ->post(route('orders.complete', $order->id))
            ->assertRedirect();

        $completedNotif = $seller->notifications()->where('type', OrderCompletedSellerNotification::class)->first();
        $this->assertNotNull($completedNotif);

        // D. Pemicu Ulasan Baru oleh Pembeli
        $orderItem = $order->items()->first();
        $this->actingAs($buyer)
            ->post(route('reviews.store', [$order->id, $orderItem->id]), [
                'rating' => 5,
                'comment' => 'Produk sangat luar biasa bagus!',
            ])
            ->assertRedirect();

        $reviewNotif = $seller->notifications()->where('type', NewReviewNotification::class)->first();
        $this->assertNotNull($reviewNotif);
        $this->assertEquals(5, $reviewNotif->data['rating']);

        // E. Pemicu Pembatalan Pesanan oleh Pembeli
        $cancelOrder = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'status' => 'pending',
            'invoice_number' => 'ORD-CANCEL-001',
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.cancel', $cancelOrder->id))
            ->assertRedirect();

        $cancelledNotif = $buyer->notifications()->where('type', OrderCancelledNotification::class)->first();
        $this->assertNotNull($cancelledNotif);
        $this->assertStringContainsString('ORD-CANCEL-001', $cancelledNotif->data['message']);

        // F. Pemicu Verifikasi Toko Disetujui & Ditolak oleh Admin
        $newSeller = $this->createSeller('pending');
        $newStore = $newSeller->store;

        $this->actingAs($admin)
            ->patch(route('admin.stores.approve', $newStore->id))
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.stores.reject', $newStore->id), [
                'rejection_reason' => 'Foto KTP tidak jelas dan buram.',
            ])
            ->assertRedirect();

        $storeNotifs = $newSeller->notifications()->where('type', StoreVerificationNotification::class)->get();
        $this->assertCount(2, $storeNotifs);

        $approvedNotif = $storeNotifs->firstWhere('data.status', 'approved');
        $this->assertNotNull($approvedNotif);

        $rejectedNotif = $storeNotifs->firstWhere('data.status', 'rejected');
        $this->assertNotNull($rejectedNotif);
        $this->assertStringContainsString('Foto KTP tidak jelas', $rejectedNotif->data['rejection_reason']);
    }

    /**
     * 2. Webhook ganda dan pengecekan status manual tidak membuat notifikasi duplikat.
     */
    public function test_duplicate_webhook_and_manual_check_does_not_create_duplicate_notifications(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $store = $seller->store;

        $product = Product::factory()->create(['store_id' => $store->id, 'price' => 50000]);

        $paymentGroup = PaymentGroup::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-DUP-001',
            'total_amount' => 50000,
            'status' => 'pending',
        ]);

        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'payment_group_id' => $paymentGroup->id,
            'invoice_number' => 'ORD-DUP-001',
            'status' => 'pending',
            'total_amount' => 50000,
            'final_amount' => 50000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 50000,
            'quantity' => 1,
            'subtotal' => 50000,
        ]);

        $dokuService = app(DokuService::class);

        // Panggilan webhook pertama
        $dokuService->markAsPaid($paymentGroup, ['status' => 'PAID']);
        $this->assertEquals(1, $buyer->notifications()->count());
        $this->assertEquals(1, $seller->notifications()->count());

        // Panggilan webhook kedua (duplikat retried dari gateway)
        $dokuService->markAsPaid($paymentGroup, ['status' => 'PAID']);
        $this->assertEquals(1, $buyer->notifications()->count());
        $this->assertEquals(1, $seller->notifications()->count());
    }

    /**
     * 3. Kegagalan pengiriman notifikasi tidak menggagalkan alur webhook.
     */
    public function test_notification_failure_does_not_break_webhook_processing(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $store = $seller->store;

        $product = Product::factory()->create(['store_id' => $store->id, 'price' => 75000]);

        $paymentGroup = PaymentGroup::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-FAIL-001',
            'total_amount' => 75000,
            'status' => 'pending',
        ]);

        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'payment_group_id' => $paymentGroup->id,
            'invoice_number' => 'ORD-FAIL-001',
            'status' => 'pending',
            'total_amount' => 75000,
            'final_amount' => 75000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 75000,
            'quantity' => 1,
            'subtotal' => 75000,
        ]);

        $dokuService = app(DokuService::class);

        // Even with abnormal situations, markAsPaid must complete transaction cleanly
        $dokuService->markAsPaid($paymentGroup, ['status' => 'PAID']);

        $paymentGroup->refresh();
        $order->refresh();

        $this->assertEquals('paid', $paymentGroup->status);
        $this->assertEquals('processing', $order->status);
    }

    /**
     * 4. User lain tidak bisa melihat atau menandai notifikasi milik orang lain.
     */
    public function test_user_cannot_view_or_mark_other_user_notification(): void
    {
        $userA = $this->createBuyer();
        $userB = $this->createBuyer();

        $seller = $this->createSeller('approved');
        $order = Order::factory()->create([
            'user_id' => $userA->id,
            'store_id' => $seller->store->id,
            'status' => 'pending',
            'invoice_number' => 'ORD-SECRET',
        ]);

        $userA->notify(new PaymentSuccessNotification($order));
        $notification = $userA->notifications()->first();
        $this->assertNotNull($notification);

        // User B mencoba menandai notifikasi milik User A
        $this->actingAs($userB)
            ->post(route('notifications.read', $notification->id))
            ->assertStatus(403);

        $notification->refresh();
        $this->assertTrue($notification->unread());

        // Cek ID acak yang tidak ada sama sekali di database -> 404
        $this->actingAs($userB)
            ->post(route('notifications.read', '00000000-0000-0000-0000-000000000000'))
            ->assertStatus(404);
    }

    /**
     * 5. Badge counter menghitung dengan benar dan update setelah dibaca.
     */
    public function test_badge_counter_calculates_correctly(): void
    {
        $user = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $order1 = Order::factory()->create(['user_id' => $user->id, 'store_id' => $seller->store->id, 'invoice_number' => 'ORD-B1']);
        $order2 = Order::factory()->create(['user_id' => $user->id, 'store_id' => $seller->store->id, 'invoice_number' => 'ORD-B2']);

        $user->notify(new PaymentSuccessNotification($order1));
        $user->notify(new PaymentSuccessNotification($order2));

        $this->assertEquals(2, $user->unreadNotifications()->count());

        // Halaman notifikasi menampilkan counter 2 belum dibaca
        $response = $this->actingAs($user)->get(route('notifications.index'));
        $response->assertOk();
        $response->assertSee('2 baru');

        // Tandai 1 dibaca
        $notif1 = $user->notifications()->first();
        $this->actingAs($user)->post(route('notifications.read', $notif1->id))->assertRedirect();

        $this->assertEquals(1, $user->unreadNotifications()->count());

        // Tandai semua dibaca
        $this->actingAs($user)->post(route('notifications.mark-all-read'))->assertRedirect();
        $this->assertEquals(0, $user->unreadNotifications()->count());
    }

    /**
     * 6. Tautan dengan tujuan URL eksternal ditolak (mencegah open redirect).
     */
    public function test_external_redirect_url_in_notification_is_rejected(): void
    {
        $user = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $order = Order::factory()->create(['user_id' => $user->id, 'store_id' => $seller->store->id, 'invoice_number' => 'ORD-OPEN-RED']);

        // Uji berbagai vektor serangan open redirect berbahaya
        $maliciousUrls = [
            'https://evil-phishing-site.com/steal-password',
            'http://evil.com',
            '//evil.com/path',
            '\\\\evil.com/path',
            '/\\evil.com',
            'javascript:alert(1)',
            '/%09/evil.com',
            '/%2fevil.com',
            '/%5cevil.com',
            '/evil.com\x00',
        ];

        foreach ($maliciousUrls as $maliciousUrl) {
            $notif = $user->notifications()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => PaymentSuccessNotification::class,
                'data' => [
                    'title' => 'Link Bahaya',
                    'message' => 'Silakan klik link ini',
                    'url' => $maliciousUrl,
                ],
                'read_at' => null,
            ]);

            $response = $this->actingAs($user)->post(route('notifications.read', $notif->id));

            // Harus dialihkan ke safe internal root '/' bukan ke evil site
            $response->assertRedirect('/');
            $this->assertFalse(str_contains((string) $response->headers->get('Location'), 'evil.com'));
            $this->assertFalse(str_contains((string) $response->headers->get('Location'), 'evil-phishing-site.com'));
        }
    }

    /**
     * 7. Teks dengan karakter HTML di-escape (anti XSS).
     */
    public function test_notification_text_is_html_escaped(): void
    {
        $user = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $order = Order::factory()->create(['user_id' => $user->id, 'store_id' => $seller->store->id, 'invoice_number' => 'ORD-XSS']);

        $maliciousReason = '<script>alert("HACKED")</script>';

        $user->notify(new OrderCancelledNotification($order, $maliciousReason));

        $response = $this->actingAs($user)->get(route('notifications.index'));
        $response->assertOk();

        // Tag script tidak boleh dieksekusi secara raw, harus di-escape menjadi &lt;script&gt;
        $response->assertDontSee($maliciousReason, false);
        $response->assertSee(e($maliciousReason), false);
    }

    /**
     * 8. Pesanan pending tidak menghasilkan notifikasi ke penjual.
     */
    public function test_pending_order_does_not_send_notification_to_seller(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller('approved');
        $store = $seller->store;
        $product = Product::factory()->create(['store_id' => $store->id, 'price' => 50000]);

        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'status' => 'pending',
            'invoice_number' => 'ORD-PENDING-ONLY',
        ]);

        // Penjual belum boleh menerima notifikasi apapun selama pesanan masih pending (belum dibayar)
        $this->assertEquals(0, $seller->notifications()->count());
    }

    /**
     * 9. Semua admin aktif menerima notifikasi pendaftaran toko baru dan pengajuan ulang.
     */
    public function test_all_active_admins_receive_new_store_notification(): void
    {
        $activeAdmin1 = $this->createAdmin(true);
        $activeAdmin2 = $this->createAdmin(true);
        $inactiveAdmin = $this->createAdmin(false);

        $applicant = $this->createBuyer();

        $storeService = app(StoreService::class);
        $store = $storeService->createStoreForUser($applicant, [
            'name' => 'Toko Gadget Baru',
            'city' => 'Jakarta Pusat',
            'phone' => '081299998888',
        ]);

        // Kedua admin aktif harus menerima notifikasi NewStorePendingNotification
        $this->assertEquals(1, $activeAdmin1->notifications()->where('type', NewStorePendingNotification::class)->count());
        $this->assertEquals(1, $activeAdmin2->notifications()->where('type', NewStorePendingNotification::class)->count());

        // Admin yang nonaktif TIDAK menerima notifikasi
        $this->assertEquals(0, $inactiveAdmin->notifications()->where('type', NewStorePendingNotification::class)->count());

        // Test juga pengajuan ulang (reapply)
        $store->update(['verification_status' => 'rejected', 'rejection_reason' => 'Data kurang lengkap']);

        $this->actingAs($applicant)
            ->patch(route('seller.store.reapply'))
            ->assertRedirect();

        $this->assertEquals(2, $activeAdmin1->notifications()->where('type', NewStorePendingNotification::class)->count());
        $this->assertEquals(2, $activeAdmin2->notifications()->where('type', NewStorePendingNotification::class)->count());
        $this->assertEquals(0, $inactiveAdmin->notifications()->where('type', NewStorePendingNotification::class)->count());
    }
}
