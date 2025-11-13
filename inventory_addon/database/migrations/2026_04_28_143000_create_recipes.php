<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Recipe: 1 produk jual = N supplier_items (ingredient list)
        // Contoh: 1 Cappuccino = 18g kopi beans + 200ml susu + 1 cup
        Schema::create('recipe_items', function (Blueprint $table): void {
            $table->id();

            // Link ke product (yang dijual ke customer)
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            // Link ke supplier_item (ingredient/material)
            $table->foreignId('supplier_item_id')->constrained()->cascadeOnDelete();

            // Quantity per unit produk jual
            $table->decimal('quantity', 12, 4); // 0.018 kg = 18 gram, 0.2 liter = 200 ml

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'supplier_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_items');
    }
};
