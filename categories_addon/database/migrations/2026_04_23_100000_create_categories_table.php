<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');              // Kopi, Minuman, Makanan, Dessert, Cemilan
            $table->string('slug')->unique();    // coffee, drink, food, dessert, snack
            $table->string('icon')->nullable();  // emoji: ☕ 🧋 🍽️ 🍰 🍟
            $table->string('color', 20)->nullable(); // hex color untuk highlight
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0); // urutan tampil
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
