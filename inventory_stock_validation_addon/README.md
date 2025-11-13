# 🔒 Stock Validation Addon — Unit Conversion + Strict Mode

Patch untuk inventory addon yang menambahkan:
- Konversi unit otomatis (kg/gr/ons, liter/ml/sdm, pcs/lusin/pack)
- Validasi stok saat checkout
- Block order kalau stok tidak cukup (strict mode)
- Toggle "Mode Panik" untuk admin
- Real-time stock indicator di menu customer

## ⚠️ PREREQUISITES

- ✅ `inventory_addon` sudah terinstall (tabel supplier_items, recipe_items, dll)
- ✅ Observer `OrderItemObserver` sudah di-register di AppServiceProvider

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip inventory_stock_validation_addon.zip
bash inventory_stock_validation_addon/install.sh
```

## ⚠️ STEP MANUAL WAJIB

Setelah install, **WAJIB** edit controller checkout dan menu untuk inject validasi stok.

Buka file `_PATCH_INSTRUCTIONS.php` untuk panduan detail. Singkatnya:

### 1. Edit `app/Http/Controllers/SelfOrderController.php`

Di method `checkout()`, sebelum buat Order, tambahkan:

```php
$validator = app(\App\Services\StockValidator::class);
$cartItems = $cart->items->map(fn($item) => [
    'product_id' => $item->product_id,
    'quantity'   => $item->quantity,
])->toArray();

try {
    $validator->enforceCart($cartItems);
} catch (\App\Exceptions\InsufficientStockException $e) {
    return back()->withErrors(['stock' => $e->getDetailedMessage()]);
}
```

### 2. (Opsional) Tampilkan stock indicator di menu

Lihat contoh di `_PATCH_INSTRUCTIONS.php` untuk tambahkan badge "Stok Habis" / "Hampir Habis" di kartu produk.

## 🧪 Test Skenario

### Test 1: Konversi Unit
1. `/admin/recipes/{id}/edit` — pilih bahan kopi beans (master unit: kg)
2. Dropdown unit otomatis muncul: gr, kg, ons, pon, mg
3. Input qty 50, unit gr → save
4. Saat order: 50 gr × qty order → deduct dari stok kg

### Test 2: Block Order (Strict Mode)
1. Setup recipe Cappuccino: 18 gr kopi beans
2. Set stok kopi beans → 50 gr (cukup untuk 2 cup saja)
3. Customer pesan 3 Cappuccino → klik checkout
4. Error: **"Stok bahan tidak cukup untuk pesanan ini"** dengan detail
5. Order tidak dibuat, stok tidak berkurang

### Test 3: Mode Panik (Strict OFF)
1. `/admin/settings` → matikan "Strict Stock Mode"
2. Banner kuning muncul: "Mode Panik AKTIF"
3. Customer pesan 3 Cappuccino
4. Order tetap berhasil → stok jadi minus (warning di dashboard)

### Test 4: Stock Indicator di Menu
1. Aktifkan "Tampilkan Status Stok di Menu"
2. Customer scan QR → lihat menu
3. Item dengan stok < 5 cup: badge "⚠️ Hampir Habis"
4. Item stok 0: badge merah "❌ Stok Habis" + button disabled

## 📋 Database Schema

```
unit_conversions          — master konversi unit
├ unit_code (kg, gr, ons, ml, liter, ...)
├ base_unit (gram, ml, pcs)
├ factor (multiplier ke base)
└ group (weight, volume, count)

app_settings              — key-value settings
├ strict_stock_mode (default: true)
└ show_stock_status_on_menu (default: true)

supplier_items + columns:
├ base_unit (auto-derived dari unit)
└ unit_group (weight/volume/count)

recipe_items + columns:
├ unit_input (unit yang dipilih saat setup recipe)
└ quantity_base (cached: quantity * factor)
```

## 🆘 Troubleshooting

| Masalah | Solusi |
|---|---|
| "Unit tidak kompatibel" saat save recipe | Pastikan unit recipe & master item dari group yang sama (weight/volume/count) |
| Order selalu di-block walau stok cukup | Cek apakah `quantity_base` ke-set di recipe_items |
| Mode Panik tidak menyimpan | Cache: `php artisan cache:clear` |
| Indicator stok tidak update | Cache `unit_conversions_map` perlu di-clear |

## 🔄 Rollback

Kalau mau rollback patch ini:

```bash
php artisan migrate:rollback --step=1
```

Tabel `unit_conversions` dan `app_settings` akan ke-drop. Kolom tambahan di `supplier_items` dan `recipe_items` juga akan ke-remove.
