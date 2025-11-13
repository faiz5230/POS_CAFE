<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master list barang dari supplier
        Schema::create('supplier_items', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();

            $table->foreignId('supplier_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_subcategory_id')->nullable()
                ->constrained('supplier_subcategories')->nullOnDelete();

            // Default supplier (boleh null, bisa diganti per pembelian)
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();

            // Satuan
            $table->string('unit', 20); // kg, liter, pcs, box, lusin, gram, ml
            $table->string('unit_label', 30)->nullable(); // optional: "Kemasan 5kg"

            // Harga & stok
            $table->decimal('avg_price', 14, 2)->default(0);
            $table->decimal('last_price', 14, 2)->default(0);
            $table->decimal('current_stock', 12, 3)->default(0);
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->decimal('max_stock', 12, 3)->nullable();

            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Audit trail: setiap perubahan stok dicatat
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_item_id')->constrained()->cascadeOnDelete();

            // type: purchase (pembelian), usage (pakai), adjustment (koreksi), waste (rusak/buang)
            $table->string('type', 20)->index();

            // Quantity (positive = masuk, negative = keluar)
            $table->decimal('quantity', 12, 3);

            // Stok sebelum & sesudah (untuk audit)
            $table->decimal('stock_before', 12, 3);
            $table->decimal('stock_after', 12, 3);

            // Reference: kalau dari purchase, link ke purchase_id
            $table->string('reference_type', 50)->nullable(); // 'purchase', 'usage', dll
            $table->unsignedBigInteger('reference_id')->nullable();

            // Optional: harga per unit saat ini (untuk hitung avg_price)
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->decimal('total_value', 14, 2)->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_item_id', 'type']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('supplier_items');
    }
};
