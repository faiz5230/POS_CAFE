<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SupplierItem;
use App\Models\Table;
use App\Models\User;
use App\Observers\OrderItemObserver;
use App\Support\Demo;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh untuk demo publik "Kopi Senja" (fiktif).
 * php artisan migrate:fresh --force && php artisan db:seed --class=DemoSeeder --force
 * Tanggal dihitung mundur dari hari ini, jadi dashboard selalu berisi 30 hari terakhir.
 */
class DemoSeeder extends Seeder
{
    private const MENU = [
        // barcode, nama, harga, HPP, stok, deskripsi
        ['CF001', 'Es Kopi Susu Gula Aren', 18000, 7500, 120, 'Espresso, susu segar, dan gula aren cair. Menu paling laris.'],
        ['CF002', 'Kopi Susu Original', 15000, 6500, 120, 'Kopi susu klasik dengan double shot espresso.'],
        ['CF003', 'Cappuccino', 22000, 8500, 90, 'Espresso dengan susu kukus dan busa tebal.'],
        ['CF004', 'Caffe Latte', 22000, 8500, 90, 'Espresso lembut dengan banyak susu.'],
        ['CF005', 'Americano', 18000, 5500, 100, 'Espresso dan air panas, kopi hitam yang bersih.'],
        ['CF007', 'Caramel Macchiato', 28000, 11000, 60, 'Latte vanila dengan saus karamel di atasnya.'],
        ['CF009', 'Vietnam Drip', 20000, 7500, 60, 'Robusta tetes dengan susu kental manis.'],
        ['CF010', 'Es Kopi Pandan', 20000, 8000, 70, 'Kopi susu dengan sirup pandan wangi.'],
        ['DR001', 'Matcha Latte', 25000, 10000, 60, 'Matcha Jepang dengan susu segar.'],
        ['DR002', 'Red Velvet Latte', 25000, 10000, 50, 'Minuman red velvet lembut dengan krim.'],
        ['DR003', 'Thai Tea', 18000, 7000, 80, 'Teh Thailand dengan susu.'],
        ['DR005', 'Lemon Tea', 15000, 5000, 90, 'Teh hitam, perasan lemon, dan madu.'],
        ['DR006', 'Es Jeruk Peras', 15000, 6000, 70, 'Jeruk peras segar tanpa pemanis buatan.'],
        ['DR007', 'Air Mineral', 6000, 2500, 200, 'Air mineral dingin 600 ml.'],
        ['FD001', 'Nasi Goreng Senja', 30000, 13000, 40, 'Nasi goreng dengan telur, ayam suwir, dan kerupuk.'],
        ['FD002', 'Mie Goreng Jawa', 27000, 11000, 40, 'Mie goreng basah ala Jawa dengan telur.'],
        ['FD003', 'Chicken Katsu Rice Bowl', 33000, 15000, 30, 'Ayam katsu renyah, nasi, dan saus teriyaki.'],
        ['FD004', 'Spaghetti Aglio Olio', 30000, 12000, 30, 'Spaghetti minyak zaitun, bawang putih, cabai.'],
        ['FD005', 'Beef Burger', 38000, 18000, 25, 'Burger sapi 150 gr dengan kentang goreng.'],
        ['DS001', 'Tiramisu Classic', 28000, 12000, 25, 'Lapisan mascarpone dan bubuk kakao.'],
        ['DS002', 'Cheesecake New York', 30000, 13000, 25, 'Cheesecake padat dengan saus beri.'],
        ['DS003', 'Brownies Choco Lava', 25000, 10000, 35, 'Brownies hangat dengan lelehan cokelat.'],
        ['DS004', 'Pancake Honey Butter', 28000, 11000, 30, 'Pancake lembut, mentega, dan madu.'],
        ['SN001', 'French Fries', 18000, 7000, 60, 'Kentang goreng dengan saus tomat dan mayo.'],
        ['SN002', 'Chicken Wings BBQ', 25000, 11000, 40, 'Sayap ayam renyah dengan saus BBQ.'],
        ['SN003', 'Pisang Goreng Keju', 16000, 6000, 50, 'Pisang goreng, keju parut, susu kental manis.'],
        ['SN004', 'Roti Bakar Cokelat Keju', 17000, 6500, 50, 'Roti bakar meses dan keju.'],
        ['SN006', 'Dimsum Mix (isi 6)', 24000, 11000, 30, 'Siomay, hakau, dan lumpia udang.'],
    ];

    public function run(): void
    {
        OrderItemObserver::$skipDeduct = true;
        mt_srand(20261221);

        // --- pengaturan, peran, kategori ---
        $this->call(SettingsSeeder::class);
        foreach (['app_name' => 'Kopi Senja', 'currency_symbol' => 'Rp ', 'warning_quantity' => '10'] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        $this->call(RolesSeeder::class);
        $extra = ['inventory.view', 'inventory.manage', 'recipes.manage', 'closing.create'];
        $admin = Role::where('name', 'admin')->first();
        $admin->update(['permissions' => array_values(array_unique(array_merge($admin->permissions ?? [], $extra)))]);
        $kasir = Role::where('name', 'kasir')->first();
        $kasir->update(['permissions' => array_values(array_unique(array_merge($kasir->permissions ?? [], ['closing.create'])))]);
        AppSetting::where('key', 'strict_stock_mode')->update(['value' => '1']);

        $cat = Category::pluck('id', 'slug');
        $prefixCat = ['CF' => 'coffee', 'DR' => 'drink', 'FD' => 'food', 'DS' => 'dessert', 'SN' => 'snack'];

        // --- pengguna demo ---
        $roles = Role::pluck('id', 'name');
        $users = [];
        foreach ([
            ['admin@kafe.test', 'Rani', 'Pemilik', 'admin'],
            ['kasir@kafe.test', 'Dimas', 'Kasir', 'kasir'],
            ['barista@kafe.test', 'Sekar', 'Barista', 'dapur_kopi'],
            ['dapur@kafe.test', 'Bagus', 'Koki', 'dapur_makanan'],
            ['pastry@kafe.test', 'Laras', 'Pastry', 'dapur_dessert'],
        ] as [$email, $first, $last, $role]) {
            $users[$role] = User::updateOrCreate(['email' => $email], [
                'first_name' => $first, 'last_name' => $last, 'password' => Hash::make(Demo::PASSWORD),
                'role_id' => $roles[$role] ?? null, 'is_active' => true, 'must_change_password' => false,
            ]);
        }

        // --- menu ---
        $products = [];
        foreach (self::MENU as $i => [$code, $name, $price, $cost, $qty, $desc]) {
            $products[] = Product::updateOrCreate(['barcode' => $code], [
                'name' => $name, 'description' => $desc, 'price' => $price, 'purchase_price' => $cost,
                'quantity' => $qty, 'status' => true, 'image' => null,
                'category_id' => $cat[$prefixCat[substr($code, 0, 2)]] ?? null,
            ]);
        }

        // --- meja ---
        foreach (range(1, 10) as $n) {
            Table::updateOrCreate(['code' => sprintf('M%02d', $n)], [
                'name' => "Meja $n", 'capacity' => $n <= 6 ? 4 : 2, 'location' => $n <= 6 ? 'Indoor' : 'Teras',
                'status' => 'available', 'is_active' => true,
            ]);
        }

        // --- pelanggan ---
        $people = ['Andini Putri', 'Bayu Saputra', 'Citra Maharani', 'Dewa Pratama', 'Eka Lestari', 'Fikri Ramadhan', 'Gita Permata', 'Hendra Wijaya', 'Indah Sari', 'Joko Santoso', 'Kirana Ayu', 'Lukman Hakim'];
        foreach ($people as $i => $p) {
            [$f, $l] = explode(' ', $p);
            Customer::updateOrCreate(['email' => strtolower($f) . '@contoh.test'], [
                'first_name' => $f, 'last_name' => $l, 'phone' => '0812' . str_pad((string) (1000000 + $i * 7919), 8, '0', STR_PAD_LEFT),
                'address' => 'Jl. Contoh No. ' . ($i + 3) . ', Kota Contoh', 'user_id' => $users['admin']->id,
            ]);
        }

        // --- supplier ---
        foreach ([['CV Biji Kopi', 'Nusantara', 'Jl. Kopi No. 8'], ['Toko Susu', 'Segar Jaya', 'Pasar Baru Blok C'], ['UD Sayur', 'Makmur', 'Pasar Induk Los 12']] as $i => [$f, $l, $a]) {
            \App\Models\Supplier::updateOrCreate(['email' => 'supplier' . ($i + 1) . '@contoh.test'], ['first_name' => $f, 'last_name' => $l, 'phone' => '0813000000' . ($i + 1), 'address' => $a]);
        }

        // --- stok bahan & resep ---
        $this->call(InventorySeeder::class);
        SupplierItem::query()->each(fn ($s) => $s->update(['current_stock' => max(30, $s->min_stock * 15)]));
        $item = SupplierItem::pluck('id', 'code');
        $recipes = [
            'CF001' => [['BD-CF-001', 18, 'gr'], ['BD-CF-003', 150, 'ml'], ['BD-CF-006', 20, 'gr']],
            'CF002' => [['BD-CF-002', 18, 'gr'], ['BD-CF-003', 150, 'ml'], ['BD-CF-006', 15, 'gr']],
            'CF003' => [['BD-CF-001', 18, 'gr'], ['BD-CF-003', 180, 'ml']],
            'CF004' => [['BD-CF-001', 18, 'gr'], ['BD-CF-003', 200, 'ml']],
            'CF005' => [['BD-CF-001', 18, 'gr']],
            'CF007' => [['BD-CF-001', 18, 'gr'], ['BD-CF-003', 180, 'ml'], ['BD-CF-005', 20, 'ml'], ['BD-CF-004', 10, 'ml']],
            'DR001' => [['BD-CF-003', 200, 'ml'], ['BD-CF-006', 15, 'gr']],
            'DR005' => [['BD-DR-001', 1, 'pcs'], ['BD-DR-003', 30, 'gr']],
            'FD005' => [['BD-FD-005', 1, 'pcs'], ['BD-FD-004', 150, 'gr'], ['BD-FD-006', 20, 'gr'], ['BD-FD-007', 30, 'gr']],
            'SN001' => [['BD-SN-001', 200, 'gr'], ['BD-SN-004', 20, 'ml']],
            'DS001' => [['BD-DS-001', 80, 'gr'], ['BD-DS-002', 1, 'pcs'], ['BD-DS-003', 5, 'gr']],
        ];
        $factor = ['gr' => 1, 'ml' => 1, 'pcs' => 1];
        foreach ($recipes as $code => $rows) {
            $pid = Product::where('barcode', $code)->value('id');
            foreach ($rows as [$ic, $q, $u]) {
                if (! isset($item[$ic])) continue;
                RecipeItem::updateOrCreate(['product_id' => $pid, 'supplier_item_id' => $item[$ic]], [
                    'quantity' => $q, 'unit_input' => $u, 'quantity_base' => $q * $factor[$u],
                ]);
            }
        }

        // --- riwayat pesanan 30 hari ---
        $this->orders($products, $users);
        OrderItemObserver::$skipDeduct = false;
        $this->command?->info('Demo Kopi Senja siap. Kata sandi semua akun: ' . Demo::PASSWORD);
    }

    private function orders(array $products, array $users): void
    {
        $tables = Table::orderBy('id')->pluck('id')->all();
        $customers = Customer::pluck('id')->all();
        // bobot: menu kopi lebih sering dipesan
        $weighted = [];
        foreach ($products as $p) {
            $w = str_starts_with($p->barcode, 'CF') ? 5 : (str_starts_with($p->barcode, 'DR') ? 3 : 2);
            if ($p->barcode === 'CF001') $w = 9;
            $weighted = array_merge($weighted, array_fill(0, $w, $p));
        }
        $methods = ['cash', 'cash', 'qris', 'qris', 'qris', 'debit'];
        $kasir = $users['kasir']->id;
        $orderRows = $itemRows = $payRows = [];
        $orderId = (int) DB::table('orders')->max('id');
        $now = now();

        for ($d = 29; $d >= 0; $d--) {
            $day = today()->subDays($d);
            $weekend = $day->isWeekend();
            // hari ini: hanya jam yang sudah lewat (buka 08.00)
            $open = today()->setTime(8, 0);
            $count = $d === 0 ? max(0, min(18, intdiv((int) $open->diffInMinutes($now, false) - 45, 20))) : mt_rand($weekend ? 34 : 22, $weekend ? 48 : 34);
            for ($k = 0; $k < $count; $k++) {
                $at = $d === 0
                    ? $open->copy()->addSeconds(mt_rand(0, max(60, (int) $open->diffInSeconds($now->copy()->subMinutes(45)))))
                    : $day->copy()->setTime($this->pickHour(), mt_rand(0, 59), mt_rand(0, 59));
                $type = ['dine_in', 'dine_in', 'takeaway', 'self_order'][mt_rand(0, 3)];
                $orderId++;
                $total = 0;
                $n = mt_rand(1, 4);
                for ($j = 0; $j < $n; $j++) {
                    $p = $weighted[mt_rand(0, count($weighted) - 1)];
                    $q = mt_rand(1, 10) > 8 ? 2 : 1;
                    $total += $p->price * $q;
                    $itemRows[] = ['order_id' => $orderId, 'product_id' => $p->id, 'price' => $p->price, 'quantity' => $q, 'kitchen_status' => 'served',
                        'kitchen_started_at' => $at->copy()->addMinutes(1), 'kitchen_ready_at' => $at->copy()->addMinutes(mt_rand(4, 12)), 'served_at' => $at->copy()->addMinutes(mt_rand(12, 16)),
                        'notes' => null, 'created_at' => $at, 'updated_at' => $at];
                }
                $orderRows[] = ['id' => $orderId, 'customer_id' => mt_rand(1, 10) > 7 ? $customers[array_rand($customers)] : null,
                    'table_id' => $type === 'takeaway' ? null : $tables[array_rand($tables)], 'order_type' => $type, 'kitchen_status' => 'served',
                    'kitchen_started_at' => $at, 'kitchen_ready_at' => $at->copy()->addMinutes(10), 'served_at' => $at->copy()->addMinutes(14),
                    'paid_at' => $at->copy()->addMinutes(mt_rand(15, 50)), 'paid_by' => $kasir, 'payment_method' => $methods[array_rand($methods)],
                    'closing_id' => null, 'user_id' => $kasir, 'tax' => 0, 'discount' => 0, 'total' => $total, 'created_at' => $at, 'updated_at' => $at];
                $payRows[] = ['order_id' => $orderId, 'amount' => $total, 'user_id' => $kasir, 'created_at' => $at, 'updated_at' => $at];
            }
        }

        // pesanan yang sedang berjalan: meja 2, 5, 8 dari QR, untuk layar dapur & meja aktif
        $live = [[2, 'pending', 3, ['CF001', 'FD003', 'DS003']], [5, 'preparing', 9, ['CF003', 'CF004', 'SN001']], [8, 'ready', 16, ['DR001', 'FD005']]];
        $byCode = collect($products)->keyBy('barcode');
        foreach ($live as [$tableNo, $status, $ago, $codes]) {
            $orderId++;
            $at = $now->copy()->subMinutes($ago);
            $total = 0;
            foreach ($codes as $c) {
                $p = $byCode[$c];
                $total += $p->price;
                $itemRows[] = ['order_id' => $orderId, 'product_id' => $p->id, 'price' => $p->price, 'quantity' => 1, 'kitchen_status' => $status,
                    'kitchen_started_at' => $status !== 'pending' ? $at->copy()->addMinute() : null, 'kitchen_ready_at' => $status === 'ready' ? $at->copy()->addMinutes(8) : null,
                    'served_at' => null, 'notes' => $c === 'CF001' ? 'Kurangi es' : null, 'created_at' => $at, 'updated_at' => $at];
            }
            $orderRows[] = ['id' => $orderId, 'customer_id' => null, 'table_id' => $tables[$tableNo - 1], 'order_type' => 'self_order', 'kitchen_status' => $status,
                'kitchen_started_at' => $status !== 'pending' ? $at->copy()->addMinute() : null, 'kitchen_ready_at' => $status === 'ready' ? $at->copy()->addMinutes(8) : null,
                'served_at' => null, 'paid_at' => null, 'paid_by' => null, 'payment_method' => null, 'closing_id' => null, 'user_id' => null,
                'tax' => 0, 'discount' => 0, 'total' => $total, 'created_at' => $at, 'updated_at' => $at];
        }

        foreach (array_chunk($orderRows, 300) as $c) DB::table('orders')->insert($c);
        foreach (array_chunk($itemRows, 500) as $c) DB::table('order_items')->insert($c);
        foreach (array_chunk($payRows, 500) as $c) DB::table('payments')->insert($c);

        // tutup kasir harian untuk hari-hari sebelumnya (sudah disetujui pemilik)
        $adminId = $users['admin']->id;
        for ($d = 29; $d >= 1; $d--) {
            $day = today()->subDays($d);
            $ids = DB::table('orders')->whereDate('paid_at', $day)->pluck('id')->all();
            if (! $ids) continue;
            $sum = (float) DB::table('orders')->whereIn('id', $ids)->sum('total');
            $byMethod = DB::table('orders')->whereIn('id', $ids)->selectRaw('payment_method, SUM(total) t')->groupBy('payment_method')->pluck('t', 'payment_method')->map(fn ($v) => (float) $v)->all();
            $byCat = DB::table('order_items')->join('products', 'products.id', '=', 'order_items.product_id')->join('categories', 'categories.id', '=', 'products.category_id')
                ->whereIn('order_items.order_id', $ids)->selectRaw('categories.name n, SUM(order_items.price * order_items.quantity) t')->groupBy('categories.name')->pluck('t', 'n')->map(fn ($v) => (float) $v)->all();
            $cash = $byMethod['cash'] ?? 0;
            $diff = $d % 9 === 0 ? -5000 : 0;
            $cid = DB::table('daily_closings')->insertGetId([
                'closing_date' => $day->toDateString(), 'cashier_id' => $users['kasir']->id, 'total_orders_count' => count($ids), 'total_amount' => $sum,
                'payment_breakdown' => json_encode($byMethod), 'category_breakdown' => json_encode($byCat), 'cash_counted' => $cash + $diff, 'cash_expected' => $cash,
                'cash_difference' => $diff, 'cashier_notes' => $diff ? 'Selisih uang kembalian' : null, 'status' => $diff ? 'approved_with_notes' : 'approved',
                'reviewed_by' => $adminId, 'reviewed_at' => $day->copy()->setTime(22, 30), 'admin_notes' => $diff ? 'Dicatat, tidak berulang.' : null,
                'order_ids' => json_encode($ids), 'created_at' => $day->copy()->setTime(22, 0), 'updated_at' => $day->copy()->setTime(22, 30),
            ]);
            DB::table('orders')->whereIn('id', $ids)->update(['closing_id' => $cid]);
        }
    }

    /** Jam ramai kafe: pagi, makan siang, dan sore. */
    private function pickHour(): int
    {
        $hours = [8, 8, 9, 9, 10, 11, 12, 12, 12, 13, 13, 14, 15, 15, 16, 16, 17, 18, 19, 19, 20, 21];
        return $hours[mt_rand(0, count($hours) - 1)];
    }
}
