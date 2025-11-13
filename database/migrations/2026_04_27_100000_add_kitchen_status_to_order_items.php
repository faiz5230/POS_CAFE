<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            if (!Schema::hasColumn('order_items', 'kitchen_status')) {
                $table->string('kitchen_status', 20)
                    ->default('pending')
                    ->after('notes')
                    ->index();
            }
            if (!Schema::hasColumn('order_items', 'kitchen_started_at')) {
                $table->timestamp('kitchen_started_at')->nullable()->after('kitchen_status');
            }
            if (!Schema::hasColumn('order_items', 'kitchen_ready_at')) {
                $table->timestamp('kitchen_ready_at')->nullable()->after('kitchen_started_at');
            }
            if (!Schema::hasColumn('order_items', 'served_at')) {
                $table->timestamp('served_at')->nullable()->after('kitchen_ready_at');
            }
        });

        // Sync status existing items dari order.kitchen_status (kalau ada order lama)
        if (Schema::hasColumn('orders', 'kitchen_status')) {
            DB::statement("
                UPDATE order_items
                SET kitchen_status = (
                    SELECT kitchen_status FROM orders WHERE orders.id = order_items.order_id
                )
                WHERE EXISTS (SELECT 1 FROM orders WHERE orders.id = order_items.order_id)
            ");
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $cols = ['kitchen_status', 'kitchen_started_at', 'kitchen_ready_at', 'served_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('order_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
