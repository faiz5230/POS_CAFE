<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_closings', function (Blueprint $table): void {
            $table->id();

            // Tanggal closing (boleh > 1 closing per hari kalau multi-shift)
            $table->date('closing_date')->index();

            // Kasir yang submit
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnDelete();

            // System aggregates (snapshot saat submit)
            $table->decimal('total_orders_count', 8, 0)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);

            // Breakdown per payment method (JSON: {cash: 2100000, qris: 2350000, debit: 1000000, ...})
            $table->json('payment_breakdown')->nullable();

            // Breakdown per kategori (JSON: {coffee: 1800000, food: 2500000, ...})
            $table->json('category_breakdown')->nullable();

            // Cash count (kasir input fisik)
            $table->decimal('cash_counted', 14, 2)->nullable();
            $table->decimal('cash_expected', 14, 2)->nullable();
            $table->decimal('cash_difference', 14, 2)->nullable(); // counted - expected

            // Catatan kasir
            $table->text('cashier_notes')->nullable();

            // Status: pending / approved / approved_with_notes / rejected
            $table->string('status', 30)->default('pending')->index();

            // Approval data
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();

            // Order IDs yang termasuk closing ini (untuk audit)
            // Ini supaya order yang sudah di-close tidak di-include closing berikutnya
            $table->json('order_ids')->nullable();

            $table->timestamps();
        });

        // Tambah kolom closing_id ke orders supaya tau order ini sudah di-close di mana
        Schema::table('orders', function (Blueprint $table): void {
            if (!Schema::hasColumn('orders', 'closing_id')) {
                $table->foreignId('closing_id')->nullable()->after('payment_method')
                    ->constrained('daily_closings')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'closing_id')) {
                $table->dropForeign(['closing_id']);
                $table->dropColumn('closing_id');
            }
        });

        Schema::dropIfExists('daily_closings');
    }
};
