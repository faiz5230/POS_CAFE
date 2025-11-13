# 📦 Inventory Addon — Full Build

Sistem inventory & purchase lengkap untuk cafe/resto.

## ⚠️ PREREQUISITES (WAJIB SUDAH INSTALL DULU)

1. ✅ `categories_addon` (kategori produk seperti coffee, food, dessert)
2. ✅ `payment_clear_addon` (kolom paid_at di orders)

## 🎯 Yang Akan Diganti

⚠️ **REPLACE TOTAL**: Tabel `purchases` dan `purchase_items` lama akan **DI-DROP** dan diganti struktur baru. Kalau ada data history pembelian lama, **akan hilang**.

## 📋 Fitur

```
1. Master Data Inventory
   ├ Kategori 2-level: Kategori Utama (Bahan, Peralatan, dll)
   │                + Sub-kategori (Per Dapur)
   ├ 30+ sample items default sudah di-seed
   └ Min stock alert otomatis

2. Pembelian dari Supplier (3 mode input)
   ├ Mode A: Predefined item (paling rapi)
   ├ Mode B: Manual entry (item belum terdaftar)
   └ Mode C: Upload foto nota
   └ Workflow: draft → submit_approval → approved → STOK AUTO-UPDATE

3. Stock Tracking
   ├ Dashboard real-time
   ├ Riwayat pergerakan stok per item
   ├ Manual adjustment (usage/waste/koreksi)
   └ Alert low stock di dashboard

4. Recipe-based Auto-Deduct (Level 3)
   ├ Setiap produk bisa punya recipe (list bahan)
   ├ Saat customer pesan → stok bahan otomatis turun
   └ Audit trail di stock_movements
```

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip inventory_addon.zip
bash inventory_addon/install.sh
```

## ⚠️ STEP MANUAL WAJIB SETELAH INSTALL

### 1. Tambah relasi di Product Model

Edit `app/Models/Product.php`, tambahkan method:

```php
public function recipeItems()
{
    return $this->hasMany(\App\Models\RecipeItem::class);
}
```

### 2. Register Observer untuk Auto-Deduct

Edit `app/Providers/AppServiceProvider.php`, tambah di method `boot()`:

```php
public function boot(): void
{
    // ... existing code ...
    
    // Auto-deduct stok saat order item created
    \App\Models\OrderItem::observe(\App\Observers\OrderItemObserver::class);
}
```

Setelah itu:
```bash
sudo systemctl restart php8.4-fpm
```

## 🧪 Test Skenario

### Test 1: CRUD Master Item
1. `/admin/supplier-items` → tampil list 30+ items default
2. Filter by kategori "Bahan Dapur" → tampil item dapur saja
3. Klik Tambah Item → form muncul dengan cascade dropdown kategori → sub
4. Edit existing item → ubah min_stock, save

### Test 2: Pembelian (3 Mode)
1. `/admin/purchases` → klik "Pembelian Baru → Dari Daftar Item"
2. Pilih supplier, tambah baris, pilih item dari dropdown → harga auto-fill
3. Submit untuk Approval
4. Logout, login admin → lihat pembelian pending
5. Approve → STOK otomatis bertambah + avg_price auto-recalculate

### Test 3: Recipe + Auto-Deduct
1. `/admin/recipes` → tampil semua produk dengan badge "sudah/belum punya recipe"
2. Klik salah satu produk (misal Cappuccino) → Setup Recipe
3. Tambah bahan: 18gr Kopi Beans Arabica + 200ml Susu Full Cream
4. Save
5. Login customer → pesan 2 Cappuccino
6. Cek `/admin/stock/index` → stok kopi beans turun 36gr, susu turun 400ml
7. `/admin/stock/{kopi-beans}/history` → lihat audit trail "Auto-deduct dari Order #..."

### Test 4: Manual Stock Adjustment
1. `/admin/stock` → klik tombol Adjust di salah satu item
2. Pilih tipe "Pemakaian", input qty (misal 0.5 kg)
3. Save → stok berkurang 0.5kg + history entry dibuat

## 🔐 Permissions

| Permission | Admin | Staff Admin | Kasir | Dapur |
|---|---|---|---|---|
| inventory.view | ✓ | ✓ | ✓ | ✗ |
| inventory.manage | ✓ | ✓ | ✗ | ✗ |
| inventory.adjust | ✓ | ✓ | ✗ | ✗ |
| purchases.manage | ✓ | ✓ | ✗ | ✗ |
| purchases.approve | ✓ | ✗ | ✗ | ✗ |
| recipes.manage | ✓ | ✓ | ✗ | ✗ |

## 🆘 Troubleshooting

| Problem | Solution |
|---|---|
| Migration error: foreign key fails | Jalankan `php artisan migrate:rollback --step=4` lalu `php artisan migrate` |
| Stok tidak auto-deduct setelah order | Pastikan Observer sudah register di AppServiceProvider |
| `recipeItems is not a method` error | Tambahkan relasi di Product Model (lihat manual step 1) |
| Form purchase tidak load supplier | Run `php artisan db:seed --class=SupplierSeeder` |
| Sidebar tidak muncul menu Inventory | `php artisan view:clear && sudo rm storage/framework/views/*.php` |
| Image invoice tidak tampil | Run `php artisan storage:link` |

## 📊 URL Map

```
/admin/stock/dashboard         — Overview stok
/admin/stock                   — List stok semua item
/admin/stock/{id}/history      — Audit trail per item
/admin/stock/{id}/adjust       — Adjustment manual

/admin/supplier-items          — CRUD master item
/admin/supplier-categories     — Kelola kategori 2-level

/admin/purchases               — List pembelian
/admin/purchases/create?mode=predefined|manual|invoice_upload — Form
/admin/purchases/{id}          — Detail + approve

/admin/recipes                 — List recipe per produk
/admin/recipes/{id}/edit       — Edit recipe
```

## 🗂️ Database Schema

```
supplier_categories (4 kategori utama)
├── supplier_subcategories (13 sub per dapur)
│   └── supplier_items (30+ items)
│       ├── stock_movements (audit trail)
│       └── recipe_items (resep produk)
│            └── linked to products
└── purchases (transaksi)
    └── purchase_items (detail)
```
