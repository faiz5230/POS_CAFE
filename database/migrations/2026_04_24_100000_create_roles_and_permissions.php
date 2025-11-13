<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel roles
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();          // slug: admin, kasir, dapur_kopi
            $table->string('display_name');            // label: Admin, Kasir, Dapur Kopi
            $table->text('description')->nullable();
            $table->json('permissions')->nullable();   // array of permission keys
            $table->string('icon', 10)->nullable();
            $table->string('color', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Pivot: dapur mana handle kategori apa
        // Contoh: role 'dapur_kopi' handle kategori [coffee, drink]
        Schema::create('role_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['role_id', 'category_id']);
        });

        // Tambah kolom role_id di users
        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'role_id')) {
                $table->foreignId('role_id')
                    ->nullable()
                    ->after('email')
                    ->constrained('roles')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('role_id');
            }
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'role_id')) {
                $table->dropForeign(['role_id']);
                $table->dropColumn(['role_id', 'is_active', 'must_change_password']);
            }
        });

        Schema::dropIfExists('role_categories');
        Schema::dropIfExists('roles');
    }
};
