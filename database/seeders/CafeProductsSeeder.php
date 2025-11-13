<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class CafeProductsSeeder extends Seeder
{
    public function run(): void
    {
        if (!Storage::disk('public')->exists('products')) {
            Storage::disk('public')->makeDirectory('products');
        }

        $products = [
            ['CF001', 'Es Kopi Susu Gula Aren',  18000,  9000, 100, 'Kopi susu dengan gula aren khas, creamy dan manis pas.', 'iced-coffee'],
            ['CF002', 'Kopi Susu Original',      15000,  7500, 100, 'Kopi susu klasik dengan espresso double shot.', 'coffee-milk'],
            ['CF003', 'Cappuccino',              22000, 11000,  80, 'Espresso dengan susu kukus dan busa susu halus.', 'cappuccino'],
            ['CF004', 'Caffe Latte',             22000, 11000,  80, 'Espresso lembut dengan banyak susu kukus.', 'latte'],
            ['CF005', 'Americano',               18000,  8000, 100, 'Espresso dengan air panas. Kopi hitam murni.', 'americano'],
            ['CF006', 'Espresso Double',         15000,  7000, 100, 'Shot espresso ganda, pekat dan kuat.', 'espresso'],
            ['CF007', 'Caramel Macchiato',       28000, 13000,  60, 'Latte dengan saus caramel, manis lembut.', 'macchiato'],
            ['CF008', 'Hazelnut Latte',          28000, 13000,  60, 'Latte dengan sirup hazelnut, aroma kacang harum.', 'hazelnut-latte'],
            ['CF009', 'Vietnam Drip',            20000,  9500,  70, 'Kopi robusta drip ala Vietnam dengan susu kental manis.', 'vietnamese-coffee'],
            ['CF010', 'Es Kopi Pandan',          20000, 10000,  80, 'Kopi susu dengan rasa pandan khas Indonesia.', 'green-coffee-drink'],
            ['DR001', 'Matcha Latte',            25000, 12000,  60, 'Bubuk matcha premium Jepang dengan susu segar.', 'matcha-latte'],
            ['DR002', 'Red Velvet Latte',        25000, 12000,  60, 'Minuman red velvet creamy dengan whipped cream.', 'red-velvet-drink'],
            ['DR003', 'Thai Tea',                18000,  8000,  80, 'Teh Thailand khas dengan susu kental.', 'thai-tea'],
            ['DR004', 'Chocolate Milkshake',     22000, 10000,  50, 'Milkshake cokelat kental dengan whipped cream.', 'chocolate-milkshake'],
            ['DR005', 'Lemon Tea',               12000,  5000, 100, 'Teh hitam dengan perasan lemon segar dan madu.', 'lemon-tea'],
            ['DR006', 'Es Jeruk Peras',          12000,  6000,  80, 'Jeruk peras segar tanpa pemanis buatan.', 'orange-juice'],
            ['DR007', 'Air Mineral',              5000,  2500, 200, 'Air mineral dingin botol 600ml.', 'water-bottle'],
            ['DR008', 'Soda Gembira',            18000,  8000,  60, 'Campuran soda susu strawberry, segar.', 'pink-soda'],
            ['FD001', 'Nasi Goreng Cafe',        28000, 14000,  40, 'Nasi goreng spesial dengan telur dan ayam suwir.', 'fried-rice'],
            ['FD002', 'Mie Goreng Jawa',         25000, 12000,  40, 'Mie goreng basah khas Jawa dengan telur.', 'fried-noodles'],
            ['FD003', 'Chicken Katsu Rice Bowl', 32000, 16000,  30, 'Ayam katsu crispy dengan saus teriyaki.', 'chicken-katsu'],
            ['FD004', 'Spaghetti Aglio Olio',    30000, 15000,  30, 'Spaghetti dengan minyak zaitun dan bawang putih.', 'pasta'],
            ['FD005', 'Beef Burger',             38000, 20000,  25, 'Burger daging sapi 150gr dengan kentang goreng.', 'burger'],
            ['FD006', 'Indomie Goreng Spesial',  18000,  8000,  50, 'Indomie goreng dengan telur, kornet, dan keju.', 'instant-noodles'],
            ['DS001', 'Tiramisu Classic',        28000, 14000,  30, 'Kue Italia berlapis mascarpone dan bubuk kakao.', 'tiramisu'],
            ['DS002', 'Cheesecake New York',     30000, 15000,  30, 'Cheesecake lembut dengan topping berry sauce.', 'cheesecake'],
            ['DS003', 'Brownies Choco Lava',     25000, 12000,  40, 'Brownies cokelat hangat dengan lava cokelat.', 'chocolate-brownie'],
            ['DS004', 'Pancake Honey Butter',    28000, 13000,  30, 'Pancake fluffy dengan mentega dan madu.', 'pancake'],
            ['SN001', 'French Fries',            18000,  8000,  60, 'Kentang goreng crispy dengan saus tomat dan mayo.', 'french-fries'],
            ['SN002', 'Chicken Wings BBQ',       25000, 12000,  40, 'Sayap ayam goreng crispy dengan saus BBQ.', 'chicken-wings'],
            ['SN003', 'Pisang Goreng Keju',      15000,  6000,  50, 'Pisang goreng crispy dengan keju dan susu kental.', 'fried-banana'],
            ['SN004', 'Roti Bakar Cokelat Keju', 15000,  6000,  50, 'Roti bakar dengan meses dan keju parut.', 'chocolate-toast'],
            ['SN005', 'Onion Rings',             18000,  8000,  40, 'Cincin bawang crispy dengan saus spicy mayo.', 'onion-rings'],
            ['SN006', 'Dimsum Mix (isi 6)',      22000, 11000,  30, 'Paket dimsum isi 6: siomay, hakau, lumpia udang.', 'dimsum'],
        ];

        $this->command->info('🚀 Seeding ' . count($products) . ' produk + download gambar...');
        $bar = $this->command->getOutput()->createProgressBar(count($products));
        $bar->start();

        $okImg = 0;
        $failImg = 0;

        foreach ($products as [$barcode, $name, $price, $purchase, $qty, $desc, $keyword]) {
            $imagePath = $this->downloadImage($keyword, $barcode);
            if ($imagePath) $okImg++; else $failImg++;

            Product::updateOrCreate(
                ['barcode' => $barcode],
                [
                    'name'           => $name,
                    'description'    => $desc,
                    'price'          => $price,
                    'purchase_price' => $purchase,
                    'quantity'       => $qty,
                    'status'         => true,
                    'image'          => $imagePath,
                ]
            );
            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine(2);
        $this->command->info("✅ " . count($products) . " produk berhasil di-seed.");
        $this->command->info("🖼️  Gambar OK: {$okImg} | Gagal: {$failImg}");
    }

    private function downloadImage(string $keyword, string $barcode): ?string
    {
        $filename = "products/{$barcode}.jpg";
        $fullPath = storage_path("app/public/{$filename}");

        if (file_exists($fullPath) && filesize($fullPath) > 2048) {
            return $filename;
        }

        $sources = [
            "https://loremflickr.com/400/400/" . urlencode($keyword) . "/all",
            "https://source.unsplash.com/400x400/?" . urlencode($keyword),
        ];

        foreach ($sources as $url) {
            try {
                $response = Http::timeout(20)
                    ->withOptions(['allow_redirects' => true])
                    ->get($url);
                if ($response->successful() && strlen($response->body()) > 2048) {
                    Storage::disk('public')->put($filename, $response->body());
                    return $filename;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }
        return null;
    }
}
