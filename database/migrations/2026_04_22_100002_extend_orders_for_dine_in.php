<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            // Relasi ke meja (nullable karena ada order takeaway)
            $table->foreignId('table_id')
                  ->nullable()
                  ->after('customer_id')
                  ->constrained('tables')
                  ->nullOnDelete();

            // Jenis pesanan
            $table->enum('order_type', ['dine_in', 'takeaway', 'self_order'])
                  ->default('dine_in')
                  ->after('table_id');

            // Status dapur
            $table->enum('kitchen_status', ['pending', 'preparing', 'ready', 'served', 'cancelled'])
                  ->default('pending')
                  ->after('order_type');

            // Waktu tracking
            $table->timestamp('kitchen_started_at')->nullable()->after('kitchen_status');
            $table->timestamp('kitchen_ready_at')->nullable()->after('kitchen_started_at');
            $table->timestamp('served_at')->nullable()->after('kitchen_ready_at');
        });

        // Tambah kolom catatan di order_items
        Schema::table('order_items', function (Blueprint $table): void {
            $table->text('notes')->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['table_id']);
            $table->dropColumn([
                'table_id', 'order_type', 'kitchen_status',
                'kitchen_started_at', 'kitchen_ready_at', 'served_at'
            ]);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('notes');
        });
    }
};
