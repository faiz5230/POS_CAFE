<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel unit conversions (master konversi)
        Schema::create('unit_conversions', function (Blueprint $table): void {
            $table->id();
            $table->string('unit_code', 20)->unique();    // 'kg', 'gr', 'ons', 'liter', 'ml', 'pcs', dll
            $table->string('unit_name', 50);              // "Kilogram", "Gram", "Ons"
            $table->string('base_unit', 20);              // unit dasar: 'gram', 'ml', 'pcs'
            $table->decimal('factor', 16, 6);             // multiplier untuk convert ke base_unit
            $table->string('group', 20);                  // 'weight', 'volume', 'count'
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Tambah base_unit di supplier_items
        Schema::table('supplier_items', function (Blueprint $table): void {
            if (!Schema::hasColumn('supplier_items', 'base_unit')) {
                // 'gram' / 'ml' / 'pcs' — derived from unit
                $table->string('base_unit', 20)->nullable()->after('unit');
            }
            if (!Schema::hasColumn('supplier_items', 'unit_group')) {
                $table->string('unit_group', 20)->nullable()->after('base_unit'); // 'weight'/'volume'/'count'
            }
        });

        // 3. Tambah unit_input di recipe_items
        Schema::table('recipe_items', function (Blueprint $table): void {
            if (!Schema::hasColumn('recipe_items', 'unit_input')) {
                // unit input user saat setup recipe (boleh beda dari supplier_item->unit)
                $table->string('unit_input', 20)->nullable()->after('quantity');
            }
            if (!Schema::hasColumn('recipe_items', 'quantity_base')) {
                // hasil konversi ke base_unit (cache untuk performance)
                $table->decimal('quantity_base', 16, 6)->nullable()->after('unit_input');
            }
        });

        // 4. Tabel app_settings (key-value untuk strict_stock_mode dan setting lain)
        Schema::create('app_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');  // string, boolean, integer, json
            $table->string('label', 200)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Seed unit conversions defaults
        $now = now();
        DB::table('unit_conversions')->insert([
            // WEIGHT (base: gram)
            ['unit_code' => 'gr',    'unit_name' => 'Gram',       'base_unit' => 'gram', 'factor' => 1,        'group' => 'weight', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'kg',    'unit_name' => 'Kilogram',   'base_unit' => 'gram', 'factor' => 1000,     'group' => 'weight', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'ons',   'unit_name' => 'Ons',        'base_unit' => 'gram', 'factor' => 100,      'group' => 'weight', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'pon',   'unit_name' => 'Pon',        'base_unit' => 'gram', 'factor' => 500,      'group' => 'weight', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'mg',    'unit_name' => 'Miligram',   'base_unit' => 'gram', 'factor' => 0.001,    'group' => 'weight', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            // VOLUME (base: ml)
            ['unit_code' => 'ml',    'unit_name' => 'Mililiter',  'base_unit' => 'ml',   'factor' => 1,        'group' => 'volume', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'liter', 'unit_name' => 'Liter',      'base_unit' => 'ml',   'factor' => 1000,     'group' => 'volume', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'cc',    'unit_name' => 'CC',         'base_unit' => 'ml',   'factor' => 1,        'group' => 'volume', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'sdm',   'unit_name' => 'Sendok Makan', 'base_unit' => 'ml', 'factor' => 15,       'group' => 'volume', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'sdt',   'unit_name' => 'Sendok Teh',   'base_unit' => 'ml', 'factor' => 5,        'group' => 'volume', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'gelas', 'unit_name' => 'Gelas',      'base_unit' => 'ml',   'factor' => 240,      'group' => 'volume', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            // COUNT (base: pcs)
            ['unit_code' => 'pcs',   'unit_name' => 'Pcs',        'base_unit' => 'pcs',  'factor' => 1,        'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'lusin', 'unit_name' => 'Lusin',      'base_unit' => 'pcs',  'factor' => 12,       'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'pack',  'unit_name' => 'Pack',       'base_unit' => 'pcs',  'factor' => 1,        'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'box',   'unit_name' => 'Box',        'base_unit' => 'pcs',  'factor' => 1,        'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'rim',   'unit_name' => 'Rim',        'base_unit' => 'pcs',  'factor' => 500,      'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'sachet', 'unit_name' => 'Sachet',    'base_unit' => 'pcs',  'factor' => 1,        'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'botol', 'unit_name' => 'Botol',      'base_unit' => 'pcs',  'factor' => 1,        'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['unit_code' => 'kaleng', 'unit_name' => 'Kaleng',    'base_unit' => 'pcs',  'factor' => 1,        'group' => 'count',  'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Seed default settings
        DB::table('app_settings')->insert([
            [
                'key' => 'strict_stock_mode',
                'value' => '1',
                'type' => 'boolean',
                'label' => 'Strict Stock Mode',
                'description' => 'Kalau ON, order akan DI-BLOCK kalau stok bahan tidak cukup. Kalau OFF, order tetap jalan tapi stok jadi minus + warning di dashboard.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'show_stock_status_on_menu',
                'value' => '1',
                'type' => 'boolean',
                'label' => 'Tampilkan Status Stok di Menu Customer',
                'description' => 'Kalau ON, customer akan melihat badge "Stok habis" / "Hampir habis" di kartu produk.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // Update existing supplier_items: set base_unit dari unit
        $unitMap = DB::table('unit_conversions')->get()->keyBy('unit_code');
        $items = DB::table('supplier_items')->get();
        foreach ($items as $item) {
            $unitInfo = $unitMap[$item->unit] ?? null;
            if ($unitInfo) {
                DB::table('supplier_items')
                    ->where('id', $item->id)
                    ->update([
                        'base_unit'  => $unitInfo->base_unit,
                        'unit_group' => $unitInfo->group,
                    ]);
            }
        }

        // Update existing recipe_items: set unit_input = supplier_item->unit, quantity_base = quantity * factor
        $recipes = DB::table('recipe_items')->get();
        foreach ($recipes as $r) {
            $supItem = DB::table('supplier_items')->where('id', $r->supplier_item_id)->first();
            if (!$supItem) continue;
            $unitInfo = $unitMap[$supItem->unit] ?? null;
            if ($unitInfo) {
                DB::table('recipe_items')
                    ->where('id', $r->id)
                    ->update([
                        'unit_input'     => $supItem->unit,
                        'quantity_base'  => $r->quantity * $unitInfo->factor,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('supplier_items', function (Blueprint $table): void {
            if (Schema::hasColumn('supplier_items', 'base_unit')) {
                $table->dropColumn(['base_unit', 'unit_group']);
            }
        });

        Schema::table('recipe_items', function (Blueprint $table): void {
            if (Schema::hasColumn('recipe_items', 'unit_input')) {
                $table->dropColumn(['unit_input', 'quantity_base']);
            }
        });

        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('unit_conversions');
    }
};
