<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\SupplierCategory;
use App\Models\SupplierSubcategory;
use App\Models\SupplierItem;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        // ========== KATEGORI UTAMA ==========
        $bahan = SupplierCategory::updateOrCreate(['slug' => 'bahan-dapur'], [
            'name' => 'Bahan Dapur',
            'icon' => '🥘',
            'color' => '#FF6F00',
            'sort_order' => 1,
        ]);

        $peralatan = SupplierCategory::updateOrCreate(['slug' => 'peralatan'], [
            'name' => 'Peralatan',
            'icon' => '🔧',
            'color' => '#1976D2',
            'sort_order' => 2,
        ]);

        $operasional = SupplierCategory::updateOrCreate(['slug' => 'operasional'], [
            'name' => 'Operasional',
            'icon' => '🏪',
            'color' => '#388E3C',
            'sort_order' => 3,
        ]);

        $lainnya = SupplierCategory::updateOrCreate(['slug' => 'lainnya'], [
            'name' => 'Lainnya',
            'icon' => '📦',
            'color' => '#757575',
            'sort_order' => 99,
        ]);

        // ========== SUB-KATEGORI PER DAPUR ==========
        // Map ke kitchen_category yang sudah ada
        $coffeeId   = Category::where('slug', 'coffee')->value('id');
        $drinkId    = Category::where('slug', 'drink')->value('id');
        $foodId     = Category::where('slug', 'food')->value('id');
        $dessertId  = Category::where('slug', 'dessert')->value('id');
        $snackId    = Category::where('slug', 'snack')->value('id');

        // Bahan Dapur per dapur
        $subcategories = [
            ['parent' => $bahan->id,       'name' => 'Dapur Kopi',     'icon' => '☕', 'kitchen' => $coffeeId],
            ['parent' => $bahan->id,       'name' => 'Dapur Minuman',  'icon' => '🥤', 'kitchen' => $drinkId],
            ['parent' => $bahan->id,       'name' => 'Dapur Makanan',  'icon' => '🍽️', 'kitchen' => $foodId],
            ['parent' => $bahan->id,       'name' => 'Dapur Dessert',  'icon' => '🍰', 'kitchen' => $dessertId],
            ['parent' => $bahan->id,       'name' => 'Dapur Cemilan',  'icon' => '🍟', 'kitchen' => $snackId],
            ['parent' => $bahan->id,       'name' => 'Umum',           'icon' => '📦', 'kitchen' => null],
            ['parent' => $peralatan->id,   'name' => 'Dapur Kopi',     'icon' => '☕', 'kitchen' => $coffeeId],
            ['parent' => $peralatan->id,   'name' => 'Dapur Makanan',  'icon' => '🍽️', 'kitchen' => $foodId],
            ['parent' => $peralatan->id,   'name' => 'Umum',           'icon' => '📦', 'kitchen' => null],
            ['parent' => $operasional->id, 'name' => 'Cleaning',       'icon' => '🧹', 'kitchen' => null],
            ['parent' => $operasional->id, 'name' => 'Listrik & Gas',  'icon' => '⚡', 'kitchen' => null],
            ['parent' => $operasional->id, 'name' => 'Lainnya',        'icon' => '📦', 'kitchen' => null],
            ['parent' => $lainnya->id,     'name' => 'Lainnya',        'icon' => '📦', 'kitchen' => null],
        ];

        foreach ($subcategories as $sub) {
            SupplierSubcategory::updateOrCreate(
                ['supplier_category_id' => $sub['parent'], 'name' => $sub['name']],
                ['icon' => $sub['icon'], 'kitchen_category_id' => $sub['kitchen']]
            );
        }

        // ========== SAMPLE ITEMS ==========
        // Sub-category IDs
        $subKopi      = SupplierSubcategory::where('supplier_category_id', $bahan->id)->where('name', 'Dapur Kopi')->value('id');
        $subMinuman   = SupplierSubcategory::where('supplier_category_id', $bahan->id)->where('name', 'Dapur Minuman')->value('id');
        $subMakanan   = SupplierSubcategory::where('supplier_category_id', $bahan->id)->where('name', 'Dapur Makanan')->value('id');
        $subDessert   = SupplierSubcategory::where('supplier_category_id', $bahan->id)->where('name', 'Dapur Dessert')->value('id');
        $subCemilan   = SupplierSubcategory::where('supplier_category_id', $bahan->id)->where('name', 'Dapur Cemilan')->value('id');
        $subUmum      = SupplierSubcategory::where('supplier_category_id', $bahan->id)->where('name', 'Umum')->value('id');
        $subCleaning  = SupplierSubcategory::where('supplier_category_id', $operasional->id)->where('name', 'Cleaning')->value('id');

        $items = [
            // Bahan Dapur Kopi
            ['code' => 'BD-CF-001', 'name' => 'Kopi Beans Arabica',  'sub' => $subKopi, 'unit' => 'kg', 'avg' => 180000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-CF-002', 'name' => 'Kopi Beans Robusta',  'sub' => $subKopi, 'unit' => 'kg', 'avg' => 120000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-CF-003', 'name' => 'Susu Full Cream',     'sub' => $subKopi, 'unit' => 'liter', 'avg' => 18000, 'stock' => 20, 'min' => 5],
            ['code' => 'BD-CF-004', 'name' => 'Sirup Vanilla',       'sub' => $subKopi, 'unit' => 'liter', 'avg' => 85000, 'stock' => 3, 'min' => 1],
            ['code' => 'BD-CF-005', 'name' => 'Sirup Caramel',       'sub' => $subKopi, 'unit' => 'liter', 'avg' => 85000, 'stock' => 3, 'min' => 1],
            ['code' => 'BD-CF-006', 'name' => 'Gula Pasir',          'sub' => $subUmum, 'unit' => 'kg', 'avg' => 14000, 'stock' => 10, 'min' => 3],
            ['code' => 'BD-CF-007', 'name' => 'Bubuk Cokelat',       'sub' => $subKopi, 'unit' => 'kg', 'avg' => 95000, 'stock' => 2, 'min' => 1],
            ['code' => 'BD-CF-008', 'name' => 'Whipped Cream',       'sub' => $subKopi, 'unit' => 'liter', 'avg' => 75000, 'stock' => 2, 'min' => 1],

            // Bahan Dapur Minuman
            ['code' => 'BD-DR-001', 'name' => 'Teh Celup',           'sub' => $subMinuman, 'unit' => 'box', 'avg' => 25000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-DR-002', 'name' => 'Teh Bubuk',           'sub' => $subMinuman, 'unit' => 'kg', 'avg' => 65000, 'stock' => 2, 'min' => 1],
            ['code' => 'BD-DR-003', 'name' => 'Lemon Segar',         'sub' => $subMinuman, 'unit' => 'kg', 'avg' => 18000, 'stock' => 3, 'min' => 1],
            ['code' => 'BD-DR-004', 'name' => 'Mineral Water Galon', 'sub' => $subMinuman, 'unit' => 'galon', 'avg' => 22000, 'stock' => 5, 'min' => 2],

            // Bahan Dapur Makanan
            ['code' => 'BD-FD-001', 'name' => 'Tepung Terigu',       'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 13000, 'stock' => 10, 'min' => 3],
            ['code' => 'BD-FD-002', 'name' => 'Telur Ayam',          'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 28000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-FD-003', 'name' => 'Daging Ayam Fillet',  'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 45000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-FD-004', 'name' => 'Daging Sapi Cincang', 'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 130000, 'stock' => 3, 'min' => 1],
            ['code' => 'BD-FD-005', 'name' => 'Roti Burger',         'sub' => $subMakanan, 'unit' => 'pcs', 'avg' => 3000, 'stock' => 50, 'min' => 20],
            ['code' => 'BD-FD-006', 'name' => 'Selada Hijau',        'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 25000, 'stock' => 2, 'min' => 1],
            ['code' => 'BD-FD-007', 'name' => 'Tomat',               'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 18000, 'stock' => 2, 'min' => 1],
            ['code' => 'BD-FD-008', 'name' => 'Keju Mozzarella',     'sub' => $subMakanan, 'unit' => 'kg', 'avg' => 110000, 'stock' => 2, 'min' => 1],

            // Bahan Dapur Dessert
            ['code' => 'BD-DS-001', 'name' => 'Mascarpone Cheese',   'sub' => $subDessert, 'unit' => 'kg', 'avg' => 180000, 'stock' => 1, 'min' => 1],
            ['code' => 'BD-DS-002', 'name' => 'Lady Fingers',        'sub' => $subDessert, 'unit' => 'box', 'avg' => 35000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-DS-003', 'name' => 'Cocoa Powder',        'sub' => $subDessert, 'unit' => 'kg', 'avg' => 95000, 'stock' => 1, 'min' => 1],
            ['code' => 'BD-DS-004', 'name' => 'Es Krim Vanila',      'sub' => $subDessert, 'unit' => 'liter', 'avg' => 80000, 'stock' => 5, 'min' => 2],

            // Bahan Cemilan
            ['code' => 'BD-SN-001', 'name' => 'Kentang Beku',        'sub' => $subCemilan, 'unit' => 'kg', 'avg' => 42000, 'stock' => 10, 'min' => 5],
            ['code' => 'BD-SN-002', 'name' => 'Onion Rings Beku',    'sub' => $subCemilan, 'unit' => 'kg', 'avg' => 55000, 'stock' => 5, 'min' => 2],
            ['code' => 'BD-SN-003', 'name' => 'Saus Sambal',         'sub' => $subUmum, 'unit' => 'liter', 'avg' => 25000, 'stock' => 3, 'min' => 1],
            ['code' => 'BD-SN-004', 'name' => 'Saus Tomat',          'sub' => $subUmum, 'unit' => 'liter', 'avg' => 22000, 'stock' => 3, 'min' => 1],
            ['code' => 'BD-SN-005', 'name' => 'Mayonnaise',          'sub' => $subUmum, 'unit' => 'liter', 'avg' => 45000, 'stock' => 2, 'min' => 1],

            // Operasional - Cleaning
            ['code' => 'OP-CL-001', 'name' => 'Sabun Cuci Piring',   'sub' => $subCleaning, 'unit' => 'liter', 'avg' => 25000, 'stock' => 5, 'min' => 2],
            ['code' => 'OP-CL-002', 'name' => 'Tisu Toilet',         'sub' => $subCleaning, 'unit' => 'pack', 'avg' => 35000, 'stock' => 3, 'min' => 1],
            ['code' => 'OP-CL-003', 'name' => 'Tisu Tangan',         'sub' => $subCleaning, 'unit' => 'pack', 'avg' => 22000, 'stock' => 5, 'min' => 2],
        ];

        foreach ($items as $i) {
            $sub = SupplierSubcategory::find($i['sub']);
            if (!$sub) continue;
            
            SupplierItem::updateOrCreate(
                ['code' => $i['code']],
                [
                    'name'                    => $i['name'],
                    'supplier_category_id'    => $sub->supplier_category_id,
                    'supplier_subcategory_id' => $sub->id,
                    'unit'                    => $i['unit'],
                    'avg_price'               => $i['avg'],
                    'last_price'              => $i['avg'],
                    'current_stock'           => $i['stock'],
                    'min_stock'               => $i['min'],
                    'is_active'               => true,
                ]
            );
        }

        $this->command->info('✅ Inventory seeded:');
        $this->command->info('   - 4 kategori utama');
        $this->command->info('   - 13 sub-kategori (per dapur)');
        $this->command->info('   - ' . count($items) . ' sample items');
    }
}
