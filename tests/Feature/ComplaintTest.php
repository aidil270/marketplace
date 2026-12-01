<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use App\Notifications\ComplaintCancelledNotification;
use App\Notifications\ComplaintEscalatedNotification;
use App\Notifications\ComplaintRejectedNotification;
use App\Notifications\ComplaintRespondedNotification;
use App\Notifications\ComplaintResolvedNotification;
use App\Notifications\ComplaintSolutionAcceptedNotification;
use App\Notifications\ComplaintSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Penjual']);
        Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Pembeli']);

        Storage::fake('local');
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

    protected function createOrder(User $buyer, Store $store, string $status = 'processing', ?string $deliveredAt = null): Order
    {
        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'store_id' => $store->id,
            'status' => $status,
            'total_amount' => 150000,
            'final_amount' => 165000,
        ]);

        $product = Product::factory()->create(['store_id' => $store->id, 'price' => 150000]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 150000,
            'quantity' => 1,
            'subtotal' => 150000,
        ]);

        Shipment::create([
            'order_id' => $order->id,
            'courier_name' => 'JNE',
            'service_type' => 'REG',
            'tracking_number' => 'JNE' . rand(100000, 999999),
            'shipment_status' => $status === 'completed' ? 'delivered' : ($status === 'shipped' ? 'shipped' : 'pending'),
            'delivered_at' => $deliveredAt ? \Carbon\Carbon::parse($deliveredAt) : ($status === 'completed' ? now() : null),
            'recipient_address' => 'Jl. Kebon Jeruk No. 12, Jakarta',
        ]);

        return $order;
    }

    /**
     * 1. Buyer berhasil mengajukan komplain pada pesanan status processing.
     */
    public function test_order_can_be_complained_strictly_within_7_days_of_completion(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();

        // Pesanan selesai 8 hari lalu
        $orderOld = $this->createOrder($buyer, $seller->store, 'completed');
        $orderOld->update([
            'completed_at' => now()->subDays(8),
            'updated_at' => now(), // updated_at sengaja baru saja berubah
        ]);
        if ($orderOld->shipment) {
            $orderOld->shipment->update(['delivered_at' => now()->subDays(8)]);
        }

        $this->assertFalse($orderOld->canBeComplained(), 'Pesanan yang selesai lebih dari 7 hari lalu tidak boleh bisa dikomplain walaupun updated_at berubah.');

        // Pesanan selesai 3 hari lalu
        $orderRecent = $this->createOrder($buyer, $seller->store, 'completed');
        $orderRecent->update([
            'completed_at' => now()->subDays(3),
        ]);
        $this->assertTrue($orderRecent->canBeComplained(), 'Pesanan yang selesai dalam 7 hari harus bisa dikomplain.');

        // Tepat sebelum 7 hari (6 hari 23 jam lalu)
        $orderJustBefore = $this->createOrder($buyer, $seller->store, 'completed');
        $orderJustBefore->update(['completed_at' => now()->subDays(7)->addHour()]);
        $this->assertTrue($orderJustBefore->canBeComplained(), 'Pesanan tepat sebelum 7 hari harus bisa dikomplain.');

        // Lewat 7 hari (7 hari 1 jam lalu)
        $orderJustAfter = $this->createOrder($buyer, $seller->store, 'completed');
        $orderJustAfter->update(['completed_at' => now()->subDays(7)->subHour()]);
        $this->assertFalse($orderJustAfter->canBeComplained(), 'Pesanan lewat 7 hari tidak boleh bisa dikomplain.');

        // Pesanan completed tanpa completed_at dan tanpa delivered_at
        $orderNoCompletion = $this->createOrder($buyer, $seller->store, 'completed');
        $orderNoCompletion->update(['completed_at' => null]);
        if ($orderNoCompletion->shipment) {
            $orderNoCompletion->shipment->update(['delivered_at' => null]);
        }
        $this->assertFalse($orderNoCompletion->canBeComplained(), 'Pesanan completed tanpa timestamp penyelesaian valid tidak boleh lolos otomatis.');
    }

    public function test_buyer_can_submit_complaint_on_processing_order(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Layar perangkat retak saat diterima',
            'description' => 'Paket dibuka dan kaca layar sudah dalam kondisi pecah retak.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('complaints', [
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'status' => 'open',
        ]);
    }

    /**
     * 2. Buyer berhasil mengajukan komplain pada pesanan status shipped.
     */
    public function test_buyer_can_submit_complaint_on_shipped_order(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'shipped');

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'belum_diterima',
            'subject' => 'Resi tertahan dan barang belum sampai',
            'description' => 'Sudah lewat estimasi waktu pengiriman namun paket belum ada kabar.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('complaints', [
            'order_id' => $order->id,
            'status' => 'open',
            'category' => 'belum_diterima',
        ]);
    }

    /**
     * 3. Buyer berhasil mengajukan komplain pada pesanan status completed <= 7 hari.
     */
    public function test_buyer_can_submit_complaint_on_completed_order_within_7_days(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'completed', now()->subDays(3)->toDateTimeString());

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_tidak_sesuai',
            'subject' => 'Varian warna salah',
            'description' => 'Saya pesan warna hitam tetapi yang dikirim warna putih.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('complaints', [
            'order_id' => $order->id,
            'status' => 'open',
        ]);
    }

    /**
     * 4. Pengajuan komplain pada pesanan completed > 7 hari ditolak.
     */
    public function test_buyer_cannot_submit_complaint_on_completed_order_after_7_days(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'completed', now()->subDays(8)->toDateTimeString());

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Barang mati total',
            'description' => 'Barang baru dibuka hari ini dan tidak mau menyala.',
        ]);

        $response->assertRedirect(route('orders.show', $order->invoice_number));
        $this->assertDatabaseMissing('complaints', ['order_id' => $order->id]);
    }

    /**
     * 5. Pengajuan komplain pada pesanan pending ditolak.
     */
    public function test_buyer_cannot_submit_complaint_on_pending_order(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'pending');

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'lainnya',
            'subject' => 'Ingin komplain',
            'description' => 'Mencoba komplain pesanan yang belum dibayar.',
        ]);

        $response->assertRedirect(route('orders.show', $order->invoice_number));
        $this->assertDatabaseMissing('complaints', ['order_id' => $order->id]);
    }

    /**
     * 6. Pengajuan komplain pada pesanan cancelled ditolak.
     */
    public function test_buyer_cannot_submit_complaint_on_cancelled_order(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'cancelled');

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'lainnya',
            'subject' => 'Komplain pesanan batal',
            'description' => 'Pesanan sudah batal.',
        ]);

        $response->assertRedirect(route('orders.show', $order->invoice_number));
        $this->assertDatabaseMissing('complaints', ['order_id' => $order->id]);
    }

    /**
     * 7. Buyer tidak bisa mengajukan komplain pada pesanan milik user lain (403).
     */
    public function test_buyer_cannot_submit_complaint_on_other_users_order(): void
    {
        $buyerA = $this->createBuyer();
        $buyerB = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyerA, $seller->store, 'processing');

        $response = $this->actingAs($buyerB)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Komplain ilegal',
            'description' => 'Mencoba komplain pesanan milik user lain.',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('complaints', ['order_id' => $order->id]);
    }

    /**
     * 8. Validasi form: kategori, judul (max 150), deskripsi (max 2000) wajib diisi.
     */
    public function test_complaint_submission_requires_mandatory_fields(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $response = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => '',
            'subject' => '',
            'description' => '',
        ]);

        $response->assertSessionHasErrors(['category', 'subject', 'description']);

        // Uji batas maksimal karakter
        $longSubject = str_repeat('A', 151);
        $longDescription = str_repeat('B', 2001);

        $responseLong = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => $longSubject,
            'description' => $longDescription,
        ]);

        $responseLong->assertSessionHasErrors(['subject', 'description']);
    }

    /**
     * 9. Upload bukti: jenis file valid (jpg, png, webp), ukuran max 2MB, max 5 file (PDF ditolak).
     */
    public function test_complaint_evidence_upload_validations(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        // Uji file ekstensi tidak valid (exe)
        $invalidFile = UploadedFile::fake()->create('script.exe', 100);
        $resInvalid = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Bukti salah format',
            'description' => 'Mencoba upload file exe',
            'evidences' => [$invalidFile],
        ]);
        $resInvalid->assertSessionHasErrors(['evidences.0']);

        // Uji file PDF DITOLAK (PDF tidak diperbolehkan lagi)
        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 300, 'application/pdf');
        $resPdf = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Upload berkas pdf',
            'description' => 'Mencoba upload pdf',
            'evidences' => [$pdfFile],
        ]);
        $resPdf->assertSessionHasErrors(['evidences.0']);

        // Uji ukuran lebih dari 2MB (2100 KB)
        $oversizedFile = UploadedFile::fake()->image('besar.jpg', 1200, 1200)->size(2100);
        $resOversized = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'File terlalu besar',
            'description' => 'Mencoba upload foto lebih dari 2MB',
            'evidences' => [$oversizedFile],
        ]);
        $resOversized->assertSessionHasErrors(['evidences.0']);

        // Uji jumlah file lebih dari 5
        $sixFiles = [];
        for ($i = 0; $i < 6; $i++) {
            $sixFiles[] = UploadedFile::fake()->image("foto_{$i}.jpg", 100, 100)->size(100);
        }
        $resTooMany = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Terlalu banyak file',
            'description' => 'Upload 6 file',
            'evidences' => $sixFiles,
        ]);
        $resTooMany->assertSessionHasErrors(['evidences']);

        // Uji upload valid dengan file gambar JPG dan PNG (maksimal 2MB)
        $validJpg = UploadedFile::fake()->image('bukti_rusak.jpg', 600, 600)->size(500);
        $validPng = UploadedFile::fake()->image('bukti_unboxing.png', 500, 500)->size(800);

        $resValid = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Bukti sah',
            'description' => 'Bukti foto terlampir',
            'evidences' => [$validJpg, $validPng],
        ]);
        $resValid->assertRedirect();

        $complaint = Complaint::where('order_id', $order->id)->first();
        $this->assertNotNull($complaint);
        $this->assertCount(2, $complaint->evidences);
    }

    /**
     * 10. Pengajuan komplain kedua pada order yang sama ditolak.
     */
    public function test_duplicate_complaint_on_same_order_is_rejected(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        // Ajukan komplain pertama
        $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Komplain pertama',
            'description' => 'Deskripsi pertama',
        ])->assertRedirect();

        $this->assertEquals(1, Complaint::where('order_id', $order->id)->count());

        // Coba ajukan komplain kedua
        $resSecond = $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_kurang',
            'subject' => 'Komplain kedua',
            'description' => 'Deskripsi kedua',
        ]);

        $resSecond->assertRedirect();
        $this->assertEquals(1, Complaint::where('order_id', $order->id)->count());
    }

    /**
     * 11. Nomor komplain terbuat otomatis dengan format CMP-YYYYMMDD-XXXX.
     */
    public function test_complaint_number_generated_in_correct_format(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_kurang',
            'subject' => 'Aksesoris kurang lengkap',
            'description' => 'Kabel charger tidak ada di dalam kotak.',
        ]);

        $complaint = Complaint::where('order_id', $order->id)->first();
        $this->assertNotNull($complaint);

        $today = now()->format('Ymd');
        $this->assertMatchesRegularExpression("/^CMP-{$today}-\d{4}$/", $complaint->complaint_number);
    }

    /**
     * 12. Penjual menerima notifikasi saat komplain baru diajukan.
     */
    public function test_seller_receives_notification_when_complaint_submitted(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Paket retak',
            'description' => 'Barang retak pada bagian penutup.',
        ]);

        $seller->refresh();
        $notification = $seller->notifications()->where('type', ComplaintSubmittedNotification::class)->first();

        $this->assertNotNull($notification);
        $this->assertStringContainsString('Komplain baru', $notification->data['message']);
    }

    /**
     * 13. Penjual bisa melihat dan merespon komplain status open (status jadi responded).
     */
    public function test_seller_can_view_and_respond_to_open_complaint(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0010',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Barang cacat pabrik',
            'description' => 'Terdapat goresan pada bodi produk.',
            'status' => 'open',
        ]);

        // Penjual buka detail
        $this->actingAs($seller)->get(route('seller.complaints.show', $complaint->id))->assertOk();

        // Penjual menanggapi
        $response = $this->actingAs($seller)->post(route('seller.complaints.respond', $complaint->id), [
            'seller_response' => 'Kami mohon maaf atas kendala tersebut. Kami bersedia mengirimkan unit pengganti baru.',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        $this->assertEquals('responded', $complaint->status);
        $this->assertNotNull($complaint->seller_responded_at);
        $this->assertStringContainsString('unit pengganti baru', $complaint->seller_response);
    }

    /**
     * 14. Penjual toko lain tidak bisa merespon komplain (403).
     */
    public function test_seller_cannot_respond_to_complaint_of_other_store(): void
    {
        $buyer = $this->createBuyer();
        $sellerA = $this->createSeller();
        $sellerB = $this->createSeller();
        $order = $this->createOrder($buyer, $sellerA->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0014',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $sellerA->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Komplain Toko A',
            'description' => 'Masalah pada toko A',
            'status' => 'open',
        ]);

        // Seller B mencoba melihat dan merespon komplain milik Toko A
        $this->actingAs($sellerB)->get(route('seller.complaints.show', $complaint->id))->assertStatus(403);

        $response = $this->actingAs($sellerB)->post(route('seller.complaints.respond', $complaint->id), [
            'seller_response' => 'Respon dari penyusup',
        ]);
        $response->assertStatus(403);

        $complaint->refresh();
        $this->assertEquals('open', $complaint->status);
    }

    /**
     * 15. Pembeli menerima notifikasi saat penjual merespon.
     */
    public function test_buyer_receives_notification_when_seller_responds(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0015',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_kurang',
            'subject' => 'Kurang baut perakitan',
            'description' => 'Baut tidak lengkap di bungkus',
            'status' => 'open',
        ]);

        $this->actingAs($seller)->post(route('seller.complaints.respond', $complaint->id), [
            'seller_response' => 'Baut tambahan segera kami kirimkan hari ini.',
        ]);

        $buyer->refresh();
        $notification = $buyer->notifications()->where('type', ComplaintRespondedNotification::class)->first();

        $this->assertNotNull($notification);
        $this->assertStringContainsString('telah menanggapi komplain', $notification->data['message']);
    }

    /**
     * 16. Pembeli bisa menerima solusi penjual (status jadi resolved).
     */
    public function test_buyer_can_accept_seller_solution(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0016',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Kabel lecet',
            'description' => 'Kabel lecet sedikit',
            'status' => 'responded',
            'seller_response' => 'Kami kirimkan kabel pengganti gratis.',
            'seller_responded_at' => now(),
        ]);

        $response = $this->actingAs($buyer)->post(route('complaints.accept-solution', $complaint->id));
        $response->assertRedirect();

        $complaint->refresh();
        $this->assertEquals('resolved', $complaint->status);
        $this->assertEquals('accepted_by_buyer', $complaint->resolution_type);
        $this->assertNotNull($complaint->resolved_at);

        // Penjual menerima notifikasi solusi diterima
        $seller->refresh();
        $this->assertNotNull($seller->notifications()->where('type', ComplaintSolutionAcceptedNotification::class)->first());
    }

    /**
     * 17. Pembeli bisa eskalasi ke admin jika status responded (status jadi escalated).
     */
    public function test_buyer_can_escalate_complaint_to_admin(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0017',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Mesin berasap',
            'description' => 'Mesin rusak berat',
            'status' => 'responded',
            'seller_response' => 'Penjual menolak mengganti karena alasan segel toko rusak.',
            'seller_responded_at' => now(),
        ]);

        $response = $this->actingAs($buyer)->post(route('complaints.escalate', $complaint->id), [
            'escalation_reason' => 'Segel toko tidak pernah saya buka. Penjual menolak tanggung jawab secara sepihak.',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        $this->assertEquals('escalated', $complaint->status);
        $this->assertNotNull($complaint->escalated_at);
    }

    /**
     * 18. Semua admin aktif (dan penjual) menerima notifikasi saat komplain dieskalasi.
     */
    public function test_all_active_admins_receive_notification_on_escalation(): void
    {
        $admin1 = $this->createAdmin(true);
        $admin2 = $this->createAdmin(true);
        $inactiveAdmin = $this->createAdmin(false);

        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0018',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Eskalasi ke Admin',
            'description' => 'Butuh penengah admin',
            'status' => 'responded',
            'seller_response' => 'Respon penjual tidak memuaskan',
            'seller_responded_at' => now(),
        ]);

        $this->actingAs($buyer)->post(route('complaints.escalate', $complaint->id), [
            'escalation_reason' => 'Memohon penengahan admin marketplace.',
        ]);

        $this->assertEquals(1, $admin1->notifications()->where('type', ComplaintEscalatedNotification::class)->count());
        $this->assertEquals(1, $admin2->notifications()->where('type', ComplaintEscalatedNotification::class)->count());
        $this->assertEquals(0, $inactiveAdmin->notifications()->where('type', ComplaintEscalatedNotification::class)->count());

        $seller->refresh();
        $this->assertEquals(1, $seller->notifications()->where('type', ComplaintEscalatedNotification::class)->count());
    }

    /**
     * 19. Admin bisa menyelesaikan komplain eskalasi (status resolved) dengan jenis resolusi dan catatan.
     */
    public function test_admin_can_resolve_escalated_complaint(): void
    {
        $admin = $this->createAdmin(true);
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0019',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Sengketa layar',
            'description' => 'Layar retak dari unboxing',
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint->id), [
            'resolution_type' => 'replacement',
            'admin_decision' => 'Berdasarkan rekaman video unboxing yang valid, kerusakan terjadi sebelum diterima pembeli. Penjual diwajibkan mengirimkan unit baru.',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        $this->assertEquals('resolved', $complaint->status);
        $this->assertEquals('replacement', $complaint->resolution_type);
        $this->assertEquals($admin->id, $complaint->resolved_by);
        $this->assertNotNull($complaint->resolved_at);
        $this->assertStringContainsString('unit baru', $complaint->admin_decision);
    }

    /**
     * 20. Admin bisa menolak komplain eskalasi (status rejected) dengan alasan.
     */
    public function test_admin_can_reject_escalated_complaint(): void
    {
        $admin = $this->createAdmin(true);
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0020',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_tidak_sesuai',
            'subject' => 'Komplain tanpa bukti',
            'description' => 'Barang tidak sesuai',
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('admin.complaints.reject', $complaint->id), [
            'admin_decision' => 'Bukti yang dilampirkan tidak sesuai dengan nomor seri unit pesanan. Komplain ditolak.',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        $this->assertEquals('rejected', $complaint->status);
        $this->assertEquals('rejected', $complaint->resolution_type);
        $this->assertEquals($admin->id, $complaint->resolved_by);
        $this->assertNotNull($complaint->resolved_at);
        $this->assertStringContainsString('Komplain ditolak', $complaint->admin_decision);
    }

    /**
     * 21. Pembeli dan penjual menerima notifikasi saat admin memutuskan resolusi / penolakan.
     */
    public function test_buyer_and_seller_receive_notification_on_admin_decision(): void
    {
        $admin = $this->createAdmin(true);
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0021',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Keputusan mediasi',
            'description' => 'Mohon keputusan',
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        // Admin memutuskan selesai (resolve)
        $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint->id), [
            'resolution_type' => 'refund_recommended',
            'admin_decision' => 'Rekomendasi refund penuh',
        ]);

        $buyer->refresh();
        $seller->refresh();

        $this->assertNotNull($buyer->notifications()->where('type', ComplaintResolvedNotification::class)->first());
        $this->assertNotNull($seller->notifications()->where('type', ComplaintResolvedNotification::class)->first());
    }

    /**
     * 22. Pembeli bisa membatalkan komplain selama status open atau responded (status jadi cancelled).
     */
    public function test_buyer_can_cancel_complaint_before_escalation(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0022',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'lainnya',
            'subject' => 'Batal komplain',
            'description' => 'Ternyata barang ditemukan di pos satpam',
            'status' => 'open',
        ]);

        $response = $this->actingAs($buyer)->post(route('complaints.cancel', $complaint->id), [
            'cancel_reason' => 'Barang sudah ditemukan di pos satpam, keluhan dicabut.',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        $this->assertEquals('cancelled', $complaint->status);

        // Penjual menerima notifikasi pembatalan
        $seller->refresh();
        $this->assertNotNull($seller->notifications()->where('type', ComplaintCancelledNotification::class)->first());
    }

    /**
     * 23. Pembeli tidak bisa membatalkan komplain setelah dieskalasi atau selesai.
     */
    public function test_buyer_cannot_cancel_complaint_after_escalation_or_closure(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0023',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Sudah dieskalasi',
            'description' => 'Dalam proses mediasi',
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        $response = $this->actingAs($buyer)->post(route('complaints.cancel', $complaint->id));
        $response->assertRedirect();

        $complaint->refresh();
        $this->assertEquals('escalated', $complaint->status);
    }

    /**
     * 24. Akses file bukti via route privat hanya bisa oleh buyer, seller toko terkait, dan admin.
     */
    public function test_evidence_file_access_is_strictly_authorized(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $otherBuyer = $this->createBuyer();
        $admin = $this->createAdmin();

        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0024',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Bukti privat',
            'description' => 'File bukti',
            'status' => 'open',
        ]);

        // Simpan file privat tiruan
        $filePath = "complaints/{$complaint->id}/foto_rusak.jpg";
        Storage::disk('local')->put($filePath, 'dummy-image-binary-content');

        $evidence = $complaint->evidences()->create([
            'uploaded_by' => $buyer->id,
            'file_path' => $filePath,
            'original_filename' => 'foto_rusak.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
        ]);

        // Buyer pemilik bisa akses -> 200
        $this->actingAs($buyer)->get(route('complaints.evidence', $evidence->id))->assertOk();

        // Seller toko terkait bisa akses -> 200
        $this->actingAs($seller)->get(route('complaints.evidence', $evidence->id))->assertOk();

        // Admin bisa akses -> 200
        $this->actingAs($admin)->get(route('complaints.evidence', $evidence->id))->assertOk();

        // Buyer lain tidak berhak -> 403
        $this->actingAs($otherBuyer)->get(route('complaints.evidence', $evidence->id))->assertStatus(403);

        // Guest tanpa login -> 302 (redirect login)
        auth()->logout();
        $this->get(route('complaints.evidence', $evidence->id))->assertRedirect(route('login'));
    }

    /**
     * 25. Riwayat komplain (histories) tercatat di setiap transisi status dan tersimpan append-only.
     */
    public function test_complaint_audit_history_is_append_only(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $admin = $this->createAdmin();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        // Transisi 1: Buyer Submit
        $this->actingAs($buyer)->post(route('complaints.store', $order->id), [
            'category' => 'barang_rusak',
            'subject' => 'Riwayat audit',
            'description' => 'Test riwayat lengkap',
        ]);

        $complaint = Complaint::where('order_id', $order->id)->first();
        $this->assertEquals(1, $complaint->histories()->count());
        $this->assertEquals('submitted', $complaint->histories()->first()->action);

        // Transisi 2: Seller Respond
        $this->actingAs($seller)->post(route('seller.complaints.respond', $complaint->id), [
            'seller_response' => 'Kami tawarkan ganti unit.',
        ]);
        $this->assertEquals(2, $complaint->histories()->count());

        // Transisi 3: Buyer Escalate
        $this->actingAs($buyer)->post(route('complaints.escalate', $complaint->id), [
            'escalation_reason' => 'Saya tolak ganti unit, mohon admin menengahi.',
        ]);
        $this->assertEquals(3, $complaint->histories()->count());

        // Transisi 4: Admin Resolve
        $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint->id), [
            'resolution_type' => 'refund_recommended',
            'admin_decision' => 'Admin memutuskan rekomendasi refund.',
        ]);
        $this->assertEquals(4, $complaint->histories()->count());

        $actions = $complaint->histories()->pluck('action')->all();
        $this->assertEquals(['submitted', 'seller_responded', 'escalated', 'admin_resolved'], $actions);
    }

    /**
     * 26. Penetapan resolusi admin tidak memicu perubahan saldo otomatis atau eksekusi refund otomatis.
     */
    public function test_admin_decision_does_not_mutate_balance_or_auto_refund(): void
    {
        $admin = $this->createAdmin(true);
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0026',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Uji non-mutasi saldo',
            'description' => 'Uji ketiadaan auto-refund saldo DOKU',
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        $initialFinalAmount = $order->final_amount;
        $initialSellerNet = $order->seller_net;
        $initialCommissionAmount = $order->commission_amount;

        // Admin menetapkan resolusi refund_recommended
        $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint->id), [
            'resolution_type' => 'refund_recommended',
            'admin_decision' => 'Rekomendasi refund manual tanpa auto-debet sistem.',
        ]);

        $order->refresh();

        // Pastikan tidak ada perubahan otomatis pada nominal keuangan pesanan
        $this->assertEquals($initialFinalAmount, $order->final_amount);
        $this->assertEquals($initialSellerNet, $order->seller_net);
        $this->assertEquals($initialCommissionAmount, $order->commission_amount);
    }

    /**
     * 27. Pembeli dapat melakukan eskalasi langsung dari status open.
     */
    public function test_buyer_can_escalate_directly_from_open_status(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0027',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Eskalasi langsung open',
            'description' => 'Penjual lambat merespon',
            'status' => 'open',
        ]);

        $response = $this->actingAs($buyer)->post(route('complaints.escalate', $complaint->id), [
            'escalation_reason' => 'Penjual tidak kunjung membalas, mohon admin menengahi.',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        $this->assertEquals('escalated', $complaint->status);
        $this->assertNotNull($complaint->escalated_at);
    }

    /**
     * 28. Pembeli TIDAK DAPAT membatalkan komplain setelah penjual merespons (responded -> cancelled ditolak).
     */
    public function test_buyer_cannot_cancel_after_seller_responds(): void
    {
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0028',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Sudah direspon toko',
            'description' => 'Toko sudah membalas',
            'status' => 'responded',
            'seller_response' => 'Kami tawarkan unit ganti.',
            'seller_responded_at' => now(),
        ]);

        $response = $this->actingAs($buyer)->post(route('complaints.cancel', $complaint->id), [
            'cancel_reason' => 'Mau membatalkan',
        ]);

        $response->assertRedirect();
        $complaint->refresh();

        // Status harus tetap responded, tidak boleh menjadi cancelled
        $this->assertEquals('responded', $complaint->status);
    }

    /**
     * 29. Transisi status ilegal lainnya ditolak oleh sistem.
     */
    public function test_illegal_status_transitions_are_rejected(): void
    {
        $admin = $this->createAdmin();
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        // Komplain yang sudah selesai (resolved) tidak bisa di-resolve atau di-reject lagi
        $closedComplaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0029',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Sudah selesai',
            'description' => 'Telah ditutup',
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.complaints.resolve', $closedComplaint->id), [
            'resolution_type' => 'replacement',
            'admin_decision' => 'Ubah resolusi',
        ])->assertRedirect();

        $closedComplaint->refresh();
        $this->assertEquals('resolved', $closedComplaint->status);

        // Komplain yang belum dieskalasi (status open) tidak bisa langsung di-resolve oleh admin
        $openOrder = $this->createOrder($buyer, $seller->store, 'shipped');
        $openComplaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0030',
            'order_id' => $openOrder->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Masih open',
            'description' => 'Belum eskalasi',
            'status' => 'open',
        ]);

        $this->actingAs($admin)->post(route('admin.complaints.resolve', $openComplaint->id), [
            'resolution_type' => 'replacement',
            'admin_decision' => 'Admin bypass',
        ])->assertRedirect();

        $openComplaint->refresh();
        $this->assertEquals('open', $openComplaint->status);
    }

    /**
     * 30. Validasi keputusan admin: admin_decision dan resolution_type wajib diisi dan sesuai daftar resmi.
     */
    public function test_admin_decision_validation_requires_decision_note_and_valid_type(): void
    {
        $admin = $this->createAdmin();
        $buyer = $this->createBuyer();
        $seller = $this->createSeller();
        $order = $this->createOrder($buyer, $seller->store, 'processing');

        $complaint = Complaint::create([
            'complaint_number' => 'CMP-20261130-0031',
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'store_id' => $seller->store->id,
            'category' => 'barang_rusak',
            'subject' => 'Mediasi admin',
            'description' => 'Siap diputuskan',
            'status' => 'escalated',
            'escalated_at' => now(),
        ]);

        // Resolusi tanpa catatan alasan keputusan
        $resNoDecision = $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint->id), [
            'resolution_type' => 'replacement',
            'admin_decision' => '',
        ]);
        $resNoDecision->assertSessionHasErrors(['admin_decision']);

        // Resolusi dengan jenis tidak valid (misal 'repair' yang sudah dihapus)
        $resInvalidType = $this->actingAs($admin)->post(route('admin.complaints.resolve', $complaint->id), [
            'resolution_type' => 'repair',
            'admin_decision' => 'Perbaikan barang',
        ]);
        $resInvalidType->assertSessionHasErrors(['resolution_type']);
    }
}
