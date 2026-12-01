<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $seller1;
    protected Store $store1;
    protected User $seller2;
    protected Store $store2;
    protected User $buyer;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $sellerRole = Role::firstOrCreate(['slug' => 'seller'], ['name' => 'Seller']);
        $buyerRole = Role::firstOrCreate(['slug' => 'buyer'], ['name' => 'Buyer']);

        $this->seller1 = User::factory()->create(['role_id' => $sellerRole->id]);
        $this->store1 = Store::create([
            'user_id' => $this->seller1->id,
            'name' => 'Toko Laporan Satu',
            'slug' => 'toko-laporan-satu',
            'city' => 'Jakarta Selatan',
            'phone' => '081234567891',
            'is_active' => true,
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);

        $this->seller2 = User::factory()->create(['role_id' => $sellerRole->id]);
        $this->store2 = Store::create([
            'user_id' => $this->seller2->id,
            'name' => 'Toko Laporan Dua',
            'slug' => 'toko-laporan-dua',
            'city' => 'Bandung',
            'phone' => '081234567892',
            'is_active' => true,
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);

        $this->buyer = User::factory()->create(['role_id' => $buyerRole->id, 'name' => 'Pembeli Setia']);
        $this->category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
            'is_active' => true,
        ]);
    }

    public function test_summary_metrics_calculated_correctly_for_own_store_only(): void
    {
        $product1 = Product::factory()->create(['store_id' => $this->store1->id, 'category_id' => $this->category->id, 'price' => 50000]);

        // Order Toko 1: Processing (50.000, komisi 2.500, net 47.500)
        $order1 = Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 50000,
            'commission_percent' => 5.0,
            'commission_amount' => 2500,
            'seller_net' => 47500,
            'status' => 'processing',
            'created_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $product1->id,
            'product_name' => 'Kabel Data Type-C',
            'product_price' => 50000,
            'quantity' => 2,
            'subtotal' => 50000,
        ]);

        // Order Toko 1: Completed (100.000, komisi 5.000, net 95.000)
        $order2 = Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'completed',
            'created_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order2->id,
            'product_id' => $product1->id,
            'product_name' => 'Kabel Data Type-C',
            'product_price' => 50000,
            'quantity' => 2,
            'subtotal' => 100000,
        ]);

        // Order Toko 2 (Milik Seller Lain): Completed (500.000) - TIDAK BOLEH MASUK TOKO 1
        $orderOther = Order::factory()->create([
            'store_id' => $this->store2->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 500000,
            'commission_percent' => 5.0,
            'commission_amount' => 25000,
            'seller_net' => 475000,
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->seller1)->get('/penjual/laporan');
        $response->assertOk();

        // Verifikasi Total Pesanan = 2 (bukan 3)
        $response->assertSee('Total Pesanan');
        // Total Omzet Kotor = 150.000 (bukan 650.000)
        $response->assertSee('150.000');
        // Total Komisi = 7.500
        $response->assertSee('7.500');
        // Total Pendapatan Bersih = 142.500
        $response->assertSee('142.500');
        // Total Produk Terjual = 4 pcs
        $response->assertSee('4');
        $response->assertDontSee('475.000');
    }

    public function test_orders_with_pending_or_cancelled_status_are_excluded_from_report(): void
    {
        // Order pending
        Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'pending',
            'created_at' => now(),
        ]);

        // Order cancelled
        Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 200000,
            'commission_percent' => 5.0,
            'commission_amount' => 10000,
            'seller_net' => 190000,
            'status' => 'cancelled',
            'created_at' => now(),
        ]);

        // Order shipped (valid)
        Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 50000,
            'commission_percent' => 5.0,
            'commission_amount' => 2500,
            'seller_net' => 47500,
            'status' => 'shipped',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->seller1)->get('/penjual/laporan');
        $response->assertOk();

        // Hanya order shipped senilai 50.000 yang terhitung
        $response->assertSee('50.000');
        $response->assertSee('2.500');
        $response->assertSee('47.500');
        // Order pending (100k) dan cancelled (200k) tidak dihitung
        $response->assertDontSee('350.000');
        $response->assertDontSee('190.000');
    }

    public function test_date_filter_and_max_one_year_boundary_validation(): void
    {
        // 1. Tanggal mulai setelah tanggal selesai -> dinormalisasi tanpa error 500
        $responseInvalid = $this->actingAs($this->seller1)->get('/penjual/laporan?start_date=2026-11-20&end_date=2026-11-10');
        $responseInvalid->assertOk();

        // 2. Rentang tanggal lebih dari 1 tahun -> di-clamp maksimal 365 hari tanpa error 500
        $responseExceed = $this->actingAs($this->seller1)->get('/penjual/laporan?start_date=2024-01-01&end_date=2026-01-01');
        $responseExceed->assertOk();
    }

    public function test_daily_sales_grouping_respects_asia_jakarta_timezone(): void
    {
        // Order A dibuat pada 15 November 2026 pukul 23:30 WIB.
        // Dalam UTC, ini adalah 15 November 2026 pukul 16:30 UTC.
        $wibTimeA = Carbon::create(2026, 11, 15, 23, 30, 0, 'Asia/Jakarta');
        $utcTimeA = $wibTimeA->copy()->setTimezone('UTC');

        Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 75000,
            'commission_percent' => 5.0,
            'commission_amount' => 3750,
            'seller_net' => 71250,
            'status' => 'completed',
            'created_at' => $utcTimeA,
        ]);

        // Order B dibuat pada 16 November 2026 pukul 01:30 WIB.
        // Dalam UTC, ini adalah 15 November 2026 pukul 18:30 UTC.
        // Di sistem UTC, keduanya jatuh di tanggal 15 November. Tapi di Asia/Jakarta, Order B jatuh di tanggal 16 November!
        $wibTimeB = Carbon::create(2026, 11, 16, 1, 30, 0, 'Asia/Jakarta');
        $utcTimeB = $wibTimeB->copy()->setTimezone('UTC');

        Order::factory()->create([
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 125000,
            'commission_percent' => 5.0,
            'commission_amount' => 6250,
            'seller_net' => 118750,
            'status' => 'completed',
            'created_at' => $utcTimeB,
        ]);

        $response = $this->actingAs($this->seller1)->get('/penjual/laporan?start_date=2026-11-15&end_date=2026-11-16');
        $response->assertOk();

        // Kedua tanggal WIB harus tampil secara terpisah pada tabel harian
        $response->assertSee('15 Nov 2026');
        $response->assertSee('16 Nov 2026');
        $response->assertSee('75.000');
        $response->assertSee('125.000');
    }

    public function test_csv_export_has_correct_headers_bom_and_data_content(): void
    {
        $order = Order::factory()->create([
            'invoice_number' => 'INV/20261130/TESTCSV',
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->seller1)->get('/penjual/laporan/export-csv');
        $response->assertOk();

        // 1. Header Response
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));

        // 2. Streamed Content
        $content = $response->streamedContent();

        // Cek UTF-8 BOM
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        // Cek Header Kolom Bahasa Indonesia
        $this->assertStringContainsString('No. Invoice', $content);
        $this->assertStringContainsString('Tanggal Transaksi (WIB)', $content);
        $this->assertStringContainsString('Omzet Kotor (Rp)', $content);
        $this->assertStringContainsString('Potongan Komisi (Rp)', $content);
        $this->assertStringContainsString('Pendapatan Bersih (Rp)', $content);

        // Cek Isi Data
        $this->assertStringContainsString('INV/20261130/TESTCSV', $content);
        $this->assertStringContainsString('100000', $content);
        $this->assertStringContainsString('5000', $content);
        $this->assertStringContainsString('95000', $content);
    }

    public function test_csv_injection_protection_neutralizes_formula_prefixes(): void
    {
        // Invoice berbahaya dengan awalan formula injection
        $maliciousBuyer = User::factory()->create([
            'role_id' => Role::where('slug', 'buyer')->first()->id,
            'name' => '=CMD|\' /C calc\'!A0',
        ]);

        Order::factory()->create([
            'invoice_number' => '+628111222333',
            'store_id' => $this->store1->id,
            'user_id' => $maliciousBuyer->id,
            'total_amount' => 100000,
            'commission_percent' => 5.0,
            'commission_amount' => 5000,
            'seller_net' => 95000,
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->seller1)->get('/penjual/laporan/export-csv');
        $response->assertOk();

        $content = $response->streamedContent();

        // Karakter diawali tanda kutip tunggal agar aman dari eksekusi formula Excel
        $this->assertStringContainsString("'+628111222333", $content);
        $this->assertStringContainsString("'=CMD|", $content);
    }

    public function test_access_control_rejects_unauthorized_users(): void
    {
        // 1. Guest ditolak
        $this->get('/penjual/laporan')->assertRedirect('/login');
        $this->get('/penjual/laporan/export-csv')->assertRedirect('/login');

        // 2. Buyer ditolak
        $this->actingAs($this->buyer)->get('/penjual/laporan')->assertRedirect('/penjual/daftar');
        $this->actingAs($this->buyer)->get('/penjual/laporan/export-csv')->assertRedirect('/penjual/daftar');

        // 3. Penjual dengan toko berstatus pending/rejected TETAP BISA mengakses laporannya
        $pendingSeller = User::factory()->create(['role_id' => Role::where('slug', 'seller')->first()->id]);
        Store::factory()->pending()->create(['user_id' => $pendingSeller->id]);

        $this->actingAs($pendingSeller)->get('/penjual/laporan')->assertOk();
        $this->actingAs($pendingSeller)->get('/penjual/laporan/export-csv')->assertOk();
    }

    public function test_legacy_order_without_commission_snapshot_is_marked_properly(): void
    {
        // Order lama tanpa snapshot komisi (sebelum fitur komisi)
        $legacyOrder = Order::factory()->create([
            'invoice_number' => 'INV/LEGACY/001',
            'store_id' => $this->store1->id,
            'user_id' => $this->buyer->id,
            'total_amount' => 200000,
            'commission_percent' => 0.0,
            'commission_amount' => 0.0,
            'seller_net' => 200000,
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->seller1)->get('/penjual/laporan');
        $response->assertOk();
        $response->assertSee('0% (Lama)');
        $response->assertSee('Rp0 (sebelum fitur komisi)');

        $csvResponse = $this->actingAs($this->seller1)->get('/penjual/laporan/export-csv');
        $csvResponse->assertOk();
        $this->assertStringContainsString('Komisi 0 (Sebelum fitur komisi)', $csvResponse->streamedContent());
    }
}
