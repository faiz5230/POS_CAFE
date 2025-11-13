<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop tabel purchases lama (sesuai konfirmasi user — replace total)
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');

        // Tabel kategori utama: Bahan Dapur, Peralatan, Operasional, Lainnya
        Schema::create('supplier_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon', 10)->nullable();
            $table->string('color', 20)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Tabel sub-kategori per dapur: Dapur Kopi, Dapur Makanan, dst
        Schema::create('supplier_subcategories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('icon', 10)->nullable();
            // Optional link ke product category (untuk integrasi dapur)
            $table->foreignId('kitchen_category_id')->nullable()
                ->constrained('categories')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['supplier_category_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_subcategories');
        Schema::dropIfExists('supplier_categories');
    }
};
