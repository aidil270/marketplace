<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('permanently_deleted_at')->nullable()->after('deleted_at');
            $table->index('permanently_deleted_at');
        });

        Schema::table('admin_audit_logs', function (Blueprint $table) {
            $table->dropForeign(['target_user_id']);
            $table->unsignedBigInteger('target_user_id')->nullable()->change();
            $table->foreign('target_user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('admin_audit_logs', function (Blueprint $table) {
            $table->dropForeign(['target_user_id']);
            $table->unsignedBigInteger('target_user_id')->nullable(false)->change();
            $table->foreign('target_user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['permanently_deleted_at']);
            $table->dropColumn('permanently_deleted_at');
        });
    }
};
