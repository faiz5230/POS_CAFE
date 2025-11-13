<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RolesSeeder extends Seeder
{
    /**
     * Permission keys yang dikenali sistem.
     * Gunakan format: {resource}.{action}
     */
    public const PERMISSIONS = [
        // Admin panel
        'dashboard.view',

        // Products
        'products.view', 'products.create', 'products.edit', 'products.delete',

        // Categories
        'categories.view', 'categories.create', 'categories.edit', 'categories.delete',

        // Orders
        'orders.view', 'orders.create', 'orders.edit', 'orders.delete', 'orders.process_payment',

        // POS / Cart
        'pos.access',

        // Kitchen (per role dibatasi kategorinya via role_categories)
        'kitchen.view', 'kitchen.process',

        // Tables
        'tables.view', 'tables.manage', 'tables.print_qr',

        // Users & Roles
        'users.view', 'users.create', 'users.edit', 'users.delete',
        'roles.manage',

        // Customers
        'customers.view', 'customers.manage',

        // Suppliers & Purchases
        'suppliers.manage', 'purchases.manage',

        // Reports
        'reports.view',

        // Settings
        'settings.manage',
    ];

    public function run(): void
    {
        // ==============================================================
        // 1. ADMIN — semua permission
        // ==============================================================
        $admin = Role::updateOrCreate(
            ['name' => 'admin'],
            [
                'display_name' => 'Administrator',
                'description' => 'Akses penuh ke semua fitur sistem',
                'permissions' => self::PERMISSIONS,
                'icon'        => '👑',
                'color'       => '#D32F2F',
                'is_active'   => true,
            ]
        );

        // ==============================================================
        // 2. KASIR — POS, lihat semua orders, proses payment, print
        // ==============================================================
        $kasir = Role::updateOrCreate(
            ['name' => 'kasir'],
            [
                'display_name' => 'Kasir',
                'description' => 'Operasional POS, terima pembayaran, kelola transaksi',
                'permissions' => [
                    'dashboard.view',
                    'pos.access',
                    'products.view',
                    'customers.view',
                    'customers.manage',
                    'orders.view',
                    'orders.create',
                    'orders.process_payment',
                    'tables.view',
                    'reports.view',
                ],
                'icon'  => '💰',
                'color' => '#1976D2',
                'is_active' => true,
            ]
        );

        // ==============================================================
        // 3. DAPUR KOPI — handle kategori Kopi + Minuman
        // ==============================================================
        $dapurKopi = Role::updateOrCreate(
            ['name' => 'dapur_kopi'],
            [
                'display_name' => 'Dapur Kopi / Barista',
                'description' => 'Barista yang handle order kategori Kopi dan Minuman',
                'permissions' => [
                    'kitchen.view',
                    'kitchen.process',
                ],
                'icon'  => '☕',
                'color' => '#795548',
                'is_active' => true,
            ]
        );

        // Assign kategori Kopi + Minuman ke dapur_kopi
        $coffeeId = Category::where('slug', 'coffee')->value('id');
        $drinkId = Category::where('slug', 'drink')->value('id');
        if ($coffeeId) $dapurKopi->categories()->syncWithoutDetaching([$coffeeId]);
        if ($drinkId) $dapurKopi->categories()->syncWithoutDetaching([$drinkId]);

        // ==============================================================
        // 4. DAPUR MAKANAN
        // ==============================================================
        $dapurMakanan = Role::updateOrCreate(
            ['name' => 'dapur_makanan'],
            [
                'display_name' => 'Dapur Makanan',
                'description' => 'Koki yang handle order kategori Makanan',
                'permissions' => [
                    'kitchen.view',
                    'kitchen.process',
                ],
                'icon'  => '🍽️',
                'color' => '#F44336',
                'is_active' => true,
            ]
        );
        $foodId = Category::where('slug', 'food')->value('id');
        if ($foodId) $dapurMakanan->categories()->syncWithoutDetaching([$foodId]);

        // ==============================================================
        // 5. DAPUR DESSERT
        // ==============================================================
        $dapurDessert = Role::updateOrCreate(
            ['name' => 'dapur_dessert'],
            [
                'display_name' => 'Dapur Dessert',
                'description' => 'Pastry chef yang handle order kategori Dessert',
                'permissions' => [
                    'kitchen.view',
                    'kitchen.process',
                ],
                'icon'  => '🍰',
                'color' => '#E91E63',
                'is_active' => true,
            ]
        );
        $dessertId = Category::where('slug', 'dessert')->value('id');
        if ($dessertId) $dapurDessert->categories()->syncWithoutDetaching([$dessertId]);

        // ==============================================================
        // 6. DAPUR CEMILAN
        // ==============================================================
        $dapurCemilan = Role::updateOrCreate(
            ['name' => 'dapur_cemilan'],
            [
                'display_name' => 'Dapur Cemilan',
                'description' => 'Handle order kategori Cemilan (snack, side dish)',
                'permissions' => [
                    'kitchen.view',
                    'kitchen.process',
                ],
                'icon'  => '🍟',
                'color' => '#FFC107',
                'is_active' => true,
            ]
        );
        $snackId = Category::where('slug', 'snack')->value('id');
        if ($snackId) $dapurCemilan->categories()->syncWithoutDetaching([$snackId]);

        // ==============================================================
        // 7. Set user admin existing punya role Admin (kalau belum punya)
        // ==============================================================
        $adminUser = User::where('email', 'admin@gmail.com')->first();
        if ($adminUser && !$adminUser->role_id) {
            $adminUser->update(['role_id' => $admin->id]);
            $this->command->info("✓ User admin@gmail.com di-assign role Administrator");
        }

        $this->command->info('✅ 6 role berhasil dibuat:');
        $this->command->info('   👑 Administrator');
        $this->command->info('   💰 Kasir');
        $this->command->info('   ☕ Dapur Kopi (handle: Kopi + Minuman)');
        $this->command->info('   🍽️ Dapur Makanan');
        $this->command->info('   🍰 Dapur Dessert');
        $this->command->info('   🍟 Dapur Cemilan');
    }
}
