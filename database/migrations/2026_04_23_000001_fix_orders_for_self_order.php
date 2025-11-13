<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            // Tambah kolom yang dibutuhkan self-order
            if (!Schema::hasColumn('orders', 'tax')) {
                $table->decimal('tax', 10, 2)->default(0)->after('user_id');
            }
            if (!Schema::hasColumn('orders', 'discount')) {
                $table->decimal('discount', 10, 2)->default(0)->after('tax');
            }
            if (!Schema::hasColumn('orders', 'total')) {
                $table->decimal('total', 10, 2)->default(0)->after('discount');
            }
        });

        // Ubah user_id jadi nullable (karena self-order tidak login)
        // Untuk SQLite: harus drop-recreate. Untuk MySQL bisa langsung change.
        // Pakai raw SQL yang kompatibel dua-duanya
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            // SQLite tidak support MODIFY COLUMN langsung.
            // Workaround: drop foreign key dulu, ubah kolom via DBAL-like, atau skip untuk SQLite.
            // Karena Laravel 12 + Doctrine DBAL support change(), kita pakai itu:
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        } else {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'tax')) $table->dropColumn('tax');
            if (Schema::hasColumn('orders', 'discount')) $table->dropColumn('discount');
            if (Schema::hasColumn('orders', 'total')) $table->dropColumn('total');
        });
    }
};
