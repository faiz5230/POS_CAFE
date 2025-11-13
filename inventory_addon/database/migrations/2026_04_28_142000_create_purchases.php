<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();

            // Header info
            $table->string('purchase_number', 50)->unique();
            $table->date('purchase_date');
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();

            // Mode input: 'manual', 'predefined', 'invoice_upload'
            $table->string('input_mode', 30)->default('predefined');

            // Upload nota
            $table->string('invoice_image_path')->nullable();
            $table->string('invoice_number', 50)->nullable();

            // Total
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            // Status: draft / pending_approval / approved / rejected
            $table->string('status', 30)->default('draft')->index();
            $table->text('notes')->nullable();

            // Workflow tracking
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Payment
            $table->string('payment_method', 30)->nullable(); // cash, transfer, credit_term
            $table->date('due_date')->nullable();
            $table->boolean('is_paid')->default(false);

            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();

            // Bisa link ke supplier_item (predefined) ATAU manual entry
            $table->foreignId('supplier_item_id')->nullable()
                ->constrained()->nullOnDelete();

            // Kalau manual entry, snapshot data
            $table->string('item_name');
            $table->string('unit', 20);

            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('subtotal', 14, 2);

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
    }
};
