<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'listing_type')) {
                $table->string('listing_type', 20)->default('physical')->after('slug');
                $table->index('listing_type');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'listing_type')) {
                $table->string('listing_type', 20)->default('physical')->after('category_id');
                $table->index('listing_type');
            }
            if (! Schema::hasColumn('products', 'service_mode')) {
                $table->string('service_mode', 30)->nullable()->after('weight');
            }
            if (! Schema::hasColumn('products', 'pricing_unit')) {
                $table->string('pricing_unit', 30)->nullable()->after('service_mode');
            }
            if (! Schema::hasColumn('products', 'service_duration_min')) {
                $table->unsignedInteger('service_duration_min')->nullable()->after('pricing_unit');
            }
            if (! Schema::hasColumn('products', 'service_duration_max')) {
                $table->unsignedInteger('service_duration_max')->nullable()->after('service_duration_min');
            }
            if (! Schema::hasColumn('products', 'service_duration_unit')) {
                $table->string('service_duration_unit', 20)->nullable()->after('service_duration_max');
            }
            if (! Schema::hasColumn('products', 'service_scope')) {
                $table->text('service_scope')->nullable()->after('service_duration_unit');
            }
            if (! Schema::hasColumn('products', 'service_area')) {
                $table->string('service_area', 255)->nullable()->after('service_scope');
            }
            if (! Schema::hasColumn('products', 'service_terms')) {
                $table->text('service_terms')->nullable()->after('service_area');
            }
            if (! Schema::hasColumn('products', 'service_availability')) {
                $table->string('service_availability', 30)->nullable()->after('service_terms');
            }
            $table->integer('weight')->nullable()->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'order_type')) {
                $table->string('order_type', 20)->default('physical')->after('invoice_number');
                $table->index('order_type');
            }
            if (! Schema::hasColumn('orders', 'service_mode')) {
                $table->string('service_mode', 30)->nullable()->after('shipping_snapshot');
            }
            if (! Schema::hasColumn('orders', 'service_location')) {
                $table->text('service_location')->nullable()->after('service_mode');
            }
            if (! Schema::hasColumn('orders', 'service_started_at')) {
                $table->timestamp('service_started_at')->nullable()->after('seller_delivered_at');
            }
            if (! Schema::hasColumn('orders', 'service_completed_at')) {
                $table->timestamp('service_completed_at')->nullable()->after('service_started_at');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'listing_type')) {
                $table->string('listing_type', 20)->default('physical')->after('product_variant_id');
            }
            if (! Schema::hasColumn('order_items', 'item_snapshot')) {
                $table->json('item_snapshot')->nullable()->after('subtotal');
            }
        });

        // Idempotent: pastikan seluruh kategori jasa utama tersedia di database (termasuk saat auto-migrate Railway)
        $serviceCategories = [
            ['name' => 'Desain Grafis', 'slug' => 'desain-grafis', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['name' => 'Fotografi & Videografi', 'slug' => 'fotografi-videografi', 'icon' => 'M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z'],
            ['name' => 'Pembuatan Website', 'slug' => 'pembuatan-website', 'icon' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9'],
            ['name' => 'Jasa Pemrograman', 'slug' => 'jasa-pemrograman', 'icon' => 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4'],
            ['name' => 'Editing Foto & Video', 'slug' => 'editing-foto-video', 'icon' => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
            ['name' => 'Servis Komputer & Laptop', 'slug' => 'servis-komputer-laptop', 'icon' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            ['name' => 'Servis Elektronik', 'slug' => 'servis-elektronik', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
            ['name' => 'Pendidikan & Les Privat', 'slug' => 'pendidikan-les-privat', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
            ['name' => 'Jasa Kebersihan', 'slug' => 'jasa-kebersihan', 'icon' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z'],
            ['name' => 'Jasa Pengetikan', 'slug' => 'jasa-pengetikan', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['name' => 'Digital Marketing', 'slug' => 'digital-marketing', 'icon' => 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z'],
            ['name' => 'Jasa Kecantikan', 'slug' => 'jasa-kecantikan', 'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
            ['name' => 'Jasa Otomotif', 'slug' => 'jasa-otomotif', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
            ['name' => 'Jasa Digital Lainnya', 'slug' => 'jasa-digital-lainnya', 'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z'],
            ['name' => 'Jasa Umum Lainnya', 'slug' => 'jasa-umum-lainnya', 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ];

        $now = now();
        foreach ($serviceCategories as $cat) {
            $exists = DB::table('categories')->where('slug', $cat['slug'])->exists();
            if (! $exists) {
                DB::table('categories')->insert([
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'listing_type' => 'service',
                    'icon' => $cat['icon'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'item_snapshot')) {
                $table->dropColumn('item_snapshot');
            }
            if (Schema::hasColumn('order_items', 'listing_type')) {
                $table->dropColumn('listing_type');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            foreach (['service_completed_at', 'service_started_at', 'service_location', 'service_mode', 'order_type'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            foreach ([
                'service_availability',
                'service_terms',
                'service_area',
                'service_scope',
                'service_duration_unit',
                'service_duration_max',
                'service_duration_min',
                'pricing_unit',
                'service_mode',
                'listing_type',
            ] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
            $table->integer('weight')->default(500)->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'listing_type')) {
                $table->dropColumn('listing_type');
            }
        });
    }
};
