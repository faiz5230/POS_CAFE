<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (!Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('served_at')->index();
            }
            if (!Schema::hasColumn('orders', 'paid_by')) {
                // user_id kasir yang konfirmasi bayar
                $table->foreignId('paid_by')->nullable()->after('paid_at')
                    ->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'payment_method')) {
                // cash / qris / debit / dll
                $table->string('payment_method', 30)->nullable()->after('paid_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'paid_by')) {
                $table->dropForeign(['paid_by']);
            }
            $cols = ['paid_at', 'paid_by', 'payment_method'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
