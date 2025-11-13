# 🔒 SelfOrderController Stock Validation Patch

Patch untuk SelfOrderController yang inject validasi stok berdasarkan recipe + Product.quantity (hybrid).

## 🎯 Cara Kerja Hybrid

```
JIKA produk PUNYA recipe:
  → Validasi via SupplierItem.current_stock (bahan baku)
  → Auto-deduct via OrderItemObserver
  → Product.quantity DIABAIKAN (tidak divalidasi, tidak di-decrement)

JIKA produk TIDAK punya recipe:
  → Validasi via Product.quantity (existing behavior)
  → Decrement Product.quantity di submitOrder

KEUNTUNGAN:
✓ Backward compatible — semua produk lama tetap jalan
✓ Bertahap: setup recipe satu-per-satu
✓ Produk simpel (Aqua botol, snack jadi) tetap pakai sistem lama
✓ Produk masakan (kopi, food) pakai inventory tracking
```

## ⚠️ PREREQUISITES

- ✅ `inventory_addon` terinstall
- ✅ `inventory_stock_validation_addon` terinstall (StockValidator + AppSetting)

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip selforder_validation_patch.zip
bash selforder_validation_patch/install.sh
```

Installer akan:
1. ✓ Backup `SelfOrderController.php` lama
2. ✓ Replace dengan versi patched
3. ✓ Clear cache + restart PHP-FPM

## 🛠️ STEP MANUAL: Edit View Files

### 1. `resources/views/self_order/menu.blade.php`

Tambah stock indicator di setiap kartu produk.
Lihat snippet di: `selforder_validation_patch/_MENU_INDICATOR_SNIPPET.blade.php`

Cara cepat: cari loop produk (`@foreach($category->products`), tambah snippet sebelum tombol "+ Tambah".

### 2. `resources/views/self_order/cart.blade.php`

Tambah warning section di atas list cart.
Lihat snippet di: `selforder_validation_patch/_CART_WARNING_SNIPPET.blade.php`

## 🧪 Test Skenario

### Test 1: Produk Tanpa Recipe (Legacy)
1. Produk "Aqua Botol" → tanpa recipe, Product.quantity = 5
2. Customer pesan 6 → ❌ "Stok tidak cukup. Tersisa: 5"
3. Customer pesan 3 → ✓ Berhasil. Quantity Aqua jadi 2

### Test 2: Produk Dengan Recipe (Inventory)
1. Produk "Cappuccino" → recipe: 18 gr kopi beans, 200 ml susu
2. Stok kopi beans: 50 gr (cukup untuk 2 cup), susu: 1 liter
3. Customer pesan 3 Cappuccino → ❌ Block dengan detail:
   ```
   Stok bahan tidak cukup untuk pesanan ini:
   • Kopi Beans Arabica — butuh 54 gr, tersedia 50 gr
   ```
4. Kurangi jadi 2 → ✓ Berhasil
5. Cek stok: kopi beans 50→14 gr, susu 1000→600 ml

### Test 3: Mode Panik (Strict OFF)
1. `/admin/settings` → matikan Strict Stock Mode
2. Customer pesan 5 Cappuccino (stok cuma cukup 2)
3. Order TETAP berhasil → stok kopi beans jadi MINUS
4. Dashboard admin: badge merah "MINUS!"

### Test 4: Mix Recipe + Legacy di Satu Cart
1. Cart: 2 Cappuccino (recipe) + 1 Aqua (legacy quantity)
2. Stok cukup semua → ✓ Submit OK
3. Setelah submit:
   - Kopi beans: -36 gr
   - Susu: -400 ml
   - Aqua quantity: -1
   - Cappuccino quantity: TIDAK BERUBAH (karena ada recipe)

## 🆘 Troubleshooting

| Masalah | Solusi |
|---|---|
| Error "StockValidator class not found" | Install `inventory_stock_validation_addon` dulu |
| Error "AppSetting class not found" | Sama: install validation addon |
| Validasi tidak jalan walaupun strict ON | Check Observer registered di AppServiceProvider |
| Cart warning tidak muncul | Pastikan view cart.blade.php sudah di-edit (snippet) |
| Stok produk dengan recipe ikut turun (double-deduct) | Bug! Kontak support, harusnya tidak turun |

## 🔄 Rollback

Kalau patch bermasalah, restore dari backup:

```bash
cd ~/projects/laravel-pos
ls app/Http/Controllers/SelfOrder/SelfOrderController.php.bak.*
# Pilih backup paling baru
mv app/Http/Controllers/SelfOrder/SelfOrderController.php.bak.YYYYMMDD-HHMMSS \
   app/Http/Controllers/SelfOrder/SelfOrderController.php
```
