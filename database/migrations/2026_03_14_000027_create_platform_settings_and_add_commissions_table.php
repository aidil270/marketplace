<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel Pengaturan Platform
        if (! Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->string('description')->nullable();
                $table->timestamps();
            });

            // Isi nilai default persentase komisi global (5%)
            DB::table('platform_settings')->insert([
                'key' => 'commission_percent',
                'value' => '5',
                'description' => 'Persentase potongan komisi marketplace untuk setiap pesanan seller (0 - 50%)',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Tambah custom_commission_percent pada tabel stores (override toko)
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'custom_commission_percent')) {
                $table->decimal('custom_commission_percent', 5, 2)->nullable()->after('verification_status');
            }
        });

        // 3. Tambah snapshot komisi pada tabel orders
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'commission_percent')) {
                $table->decimal('commission_percent', 5, 2)->default(0)->after('final_amount');
            }
            if (! Schema::hasColumn('orders', 'commission_amount')) {
                $table->decimal('commission_amount', 12, 2)->default(0)->after('commission_percent');
            }
            if (! Schema::hasColumn('orders', 'seller_net')) {
                $table->decimal('seller_net', 12, 2)->default(0)->after('commission_amount');
            }
        });

        // 4. Update pesanan lama tanpa snapshot dianggap komisi 0 (seller_net = total_amount)
        DB::table('orders')->whereNull('seller_net')->orWhere('seller_net', 0)->update([
            'commission_percent' => 0,
            'commission_amount' => 0,
            'seller_net' => DB::raw('total_amount'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['commission_percent', 'commission_amount', 'seller_net']);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['custom_commission_percent']);
        });

        Schema::dropIfExists('platform_settings');
    }
};
