<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->boolean('seller_delivery_enabled')->default(false)->after('rejection_reason');
            $table->decimal('seller_delivery_fee', 12, 2)->default(0)->after('seller_delivery_enabled');
            $table->json('seller_delivery_areas')->nullable()->after('seller_delivery_fee');
            $table->unsignedSmallInteger('seller_delivery_estimate_min')->nullable()->after('seller_delivery_areas');
            $table->unsignedSmallInteger('seller_delivery_estimate_max')->nullable()->after('seller_delivery_estimate_min');
            $table->string('seller_delivery_estimate_unit', 20)->default('jam')->after('seller_delivery_estimate_max');
            $table->text('seller_delivery_note')->nullable()->after('seller_delivery_estimate_unit');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_method', 50)->default('courier')->after('shipping_cost');
            $table->string('shipping_estimate', 100)->nullable()->after('shipping_method');
            $table->json('shipping_snapshot')->nullable()->after('shipping_estimate');
            $table->timestamp('delivery_started_at')->nullable()->after('completed_at');
            $table->timestamp('seller_delivered_at')->nullable()->after('delivery_started_at');

            $table->index('shipping_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['shipping_method']);
            $table->dropColumn([
                'shipping_method',
                'shipping_estimate',
                'shipping_snapshot',
                'delivery_started_at',
                'seller_delivered_at',
            ]);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'seller_delivery_enabled',
                'seller_delivery_fee',
                'seller_delivery_areas',
                'seller_delivery_estimate_min',
                'seller_delivery_estimate_max',
                'seller_delivery_estimate_unit',
                'seller_delivery_note',
            ]);
        });
    }
};
