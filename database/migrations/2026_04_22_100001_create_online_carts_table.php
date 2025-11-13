<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_carts', function (Blueprint $table): void {
            $table->id();
            $table->string('session_id');                     // sesi meja (gabungan table_id + timestamp)
            $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('quantity')->default(1);
            $table->text('notes')->nullable();                // catatan: less ice, extra sambal, dll.
            $table->decimal('price_snapshot', 10, 2);         // harga saat dimasukkan (lock)
            $table->timestamps();

            $table->index(['session_id', 'table_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_carts');
    }
};
