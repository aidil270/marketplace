<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel Komplain Utama
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_number', 32)->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('category', 50); // barang_rusak, barang_tidak_sesuai, barang_kurang, belum_diterima, lainnya
            $table->string('subject', 150);
            $table->text('description');
            $table->string('status', 30)->default('open'); // open, responded, escalated, resolved, rejected, cancelled
            
            // Tanggapan Penjual
            $table->text('seller_response')->nullable();
            $table->timestamp('seller_responded_at')->nullable();
            
            // Keputusan & Resolusi
            $table->string('resolution_type', 50)->nullable(); // refund_recommended, replacement, repair, rejected, accepted_by_buyer, other
            $table->text('admin_decision')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            
            // Timeline timestamps
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('buyer_id');
            $table->index('store_id');
            $table->index('category');
            $table->index('created_at');
        });

        // 2. Tabel Bukti Pendukung (Private File Upload)
        Schema::create('complaint_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size'); // Dalam bytes
            $table->timestamps();

            $table->index('complaint_id');
        });

        // 3. Tabel Riwayat & Audit Trail Komplain (Append-only)
        Schema::create('complaint_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->string('action', 50); // submitted, seller_responded, solution_accepted, escalated, admin_resolved, admin_rejected, cancelled
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('complaint_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaint_histories');
        Schema::dropIfExists('complaint_evidences');
        Schema::dropIfExists('complaints');
    }
};
