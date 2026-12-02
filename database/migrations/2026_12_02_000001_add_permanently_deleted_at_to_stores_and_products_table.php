<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom permanently_deleted_at pada stores dan products
     * untuk membedakan soft-delete yang bisa dipulihkan dengan arsip permanen.
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'permanently_deleted_at')) {
                $table->timestamp('permanently_deleted_at')->nullable()->after('deleted_at');
                $table->index('permanently_deleted_at');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'permanently_deleted_at')) {
                $table->timestamp('permanently_deleted_at')->nullable()->after('deleted_at');
                $table->index('permanently_deleted_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'permanently_deleted_at')) {
                $table->dropIndex(['permanently_deleted_at']);
                $table->dropColumn('permanently_deleted_at');
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasColumn('stores', 'permanently_deleted_at')) {
                $table->dropIndex(['permanently_deleted_at']);
                $table->dropColumn('permanently_deleted_at');
            }
        });
    }
};
