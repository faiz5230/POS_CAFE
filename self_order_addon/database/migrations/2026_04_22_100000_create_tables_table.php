<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();           // contoh: MEJA-01, MEJA-VIP-02
            $table->string('name');                      // contoh: Meja 1, Meja VIP 2
            $table->integer('capacity')->default(4);     // kapasitas orang
            $table->enum('status', ['available', 'occupied', 'reserved', 'unavailable'])
                  ->default('available');
            $table->string('location')->nullable();      // indoor, outdoor, smoking area, dll.
            $table->string('qr_token', 64)->unique();    // token random untuk URL QR
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
