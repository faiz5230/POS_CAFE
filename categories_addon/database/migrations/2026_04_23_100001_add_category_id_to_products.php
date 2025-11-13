<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom category_id ke products (nullable dulu)
        Schema::table('products', function (Blueprint $table): void {
            if (!Schema::hasColumn('products', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('name')
                    ->constrained('categories')
                    ->nullOnDelete();
            }
        });

        // 2. Seed 5 kategori default (idempotent - aman di-run ulang)
        $defaults = [
            ['name' => 'Kopi',     'slug' => 'coffee',  'icon' => '☕', 'color' => '#795548', 'sort_order' => 1, 'description' => 'Aneka kopi kekinian dan klasik'],
            ['name' => 'Minuman',  'slug' => 'drink',   'icon' => '🧋', 'color' => '#FF9800', 'sort_order' => 2, 'description' => 'Minuman non-kopi, teh, dan refreshment'],
            ['name' => 'Makanan',  'slug' => 'food',    'icon' => '🍽️', 'color' => '#F44336', 'sort_order' => 3, 'description' => 'Makanan berat dan main course'],
            ['name' => 'Dessert',  'slug' => 'dessert', 'icon' => '🍰', 'color' => '#E91E63', 'sort_order' => 4, 'description' => 'Kue, cake, dan pencuci mulut'],
            ['name' => 'Cemilan',  'slug' => 'snack',   'icon' => '🍟', 'color' => '#FFC107', 'sort_order' => 5, 'description' => 'Cemilan ringan dan side dish'],
        ];

        foreach ($defaults as $cat) {
            $exists = DB::table('categories')->where('slug', $cat['slug'])->first();
            if (!$exists) {
                DB::table('categories')->insert(array_merge($cat, [
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // 3. Migrasi data lama: set category_id berdasarkan prefix barcode
        $mapping = [
            'CF' => 'coffee',
            'DR' => 'drink',
            'FD' => 'food',
            'DS' => 'dessert',
            'SN' => 'snack',
        ];

        foreach ($mapping as $prefix => $slug) {
            $cat = DB::table('categories')->where('slug', $slug)->first();
            if (!$cat) continue;

            DB::table('products')
                ->where('barcode', 'like', $prefix . '%')
                ->whereNull('category_id')
                ->update(['category_id' => $cat->id]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'category_id')) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            }
        });
    }
};
