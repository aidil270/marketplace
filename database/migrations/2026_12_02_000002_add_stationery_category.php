<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambahkan kategori produk fisik Alat Tulis Kantor (ATK) secara idempoten.
     */
    public function up(): void
    {
        $exists = DB::table('categories')->where('slug', 'alat-tulis-kantor')->exists();

        if (! $exists) {
            $now = now();
            DB::table('categories')->insert([
                'name' => 'Alat Tulis Kantor',
                'slug' => 'alat-tulis-kantor',
                'listing_type' => 'physical',
                'icon' => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $category = DB::table('categories')->where('slug', 'alat-tulis-kantor')->first();

        if ($category && ! DB::table('products')->where('category_id', $category->id)->exists()) {
            DB::table('categories')->where('id', $category->id)->delete();
        }
    }
};
