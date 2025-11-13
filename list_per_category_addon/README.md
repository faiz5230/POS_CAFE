# 📊 List Per Category Addon

> Addon lanjutan untuk Laravel-POS yang menambahkan **3 fitur** sekaligus:
> - **Fitur A**: Grouped Products View — overview semua produk dikelompokkan per kategori
> - **Fitur B**: Category Detail Page — klik kategori → lihat semua produknya dengan bulk action
> - **Fitur C**: Filter kategori di halaman Products yang sudah ada

> **PENTING**: Addon ini butuh `categories_addon` sudah terinstall dulu.

---

## 🎯 Preview Fitur

### Fitur A — Grouped Products (`/admin/products/grouped`)

Halaman overview semua produk dikelompokkan per kategori dalam **accordion collapsible**.

**Fitur:**
- Summary cards di atas: total produk, aktif, total stok, nilai stok, stok menipis
- Accordion per kategori dengan info: jumlah produk, total stok, nilai stok per kategori
- Color accent bar sesuai warna kategori
- **Global search** — cari produk di semua kategori, auto-expand section yang match
- Tombol **Expand All / Collapse All**
- Section khusus "Produk Tanpa Kategori" (warning) kalau ada

### Fitur B — Category Detail (`/admin/categories/{id}/products`)

Klik tombol 👁️ di halaman kategori → masuk ke halaman detail yang menampilkan semua produk di kategori itu.

**Fitur:**
- Breadcrumb navigation
- Summary: jumlah produk, total stok, nilai stok kategori
- **Search** + filter status
- **Bulk action**: pilih banyak produk, pindahkan sekaligus ke kategori lain
- Sidebar **quick switch** ke kategori lain
- Tombol "Tambah Produk" auto-set kategori

### Fitur C — Filter di Halaman Products (`/admin/products?category=coffee`)

Enhance halaman list produk yang sudah ada:
- Dropdown filter kategori
- Dropdown filter status
- Search terintegrasi
- **Kolom Kategori** di tabel (clickable badge → auto filter)
- Pagination preserve filter

---

## 📁 Isi Paket

```
list_per_category_addon/
├── README.md                              ← File ini
├── install.sh                             ← Installer otomatis
├── app/Http/Controllers/
│   ├── Admin/
│   │   ├── CategoryController.php         ← UPDATED (ada method products() + moveProducts())
│   │   └── GroupedProductsController.php  ← BARU
│   └── Inventory/
│       └── _PRODUCT_CONTROLLER_PATCH.php  ← Referensi untuk patch manual
└── resources/views/
    ├── admin/categories/
    │   ├── index.blade.php                ← UPDATED (dengan summary cards + link detail)
    │   └── products.blade.php             ← BARU (detail kategori)
    └── products/
        ├── grouped.blade.php              ← BARU (grouped view)
        └── _INDEX_VIEW_PATCH.blade.php    ← Referensi untuk patch manual
```

---

## 🚀 Install Otomatis

```bash
cd ~/projects/laravel-pos
# Extract ZIP kalau masih berbentuk ZIP
unzip list_per_category_addon.zip

# Jalankan installer
bash list_per_category_addon/install.sh
```

Installer akan:
- Backup file lama yang akan di-replace
- Copy 2 controller + 3 view baru
- Clear cache

---

## ✅ Langkah Manual (Wajib) — Tambah Routes

File: `routes/web.php`

Di dalam group `Route::prefix('admin')->middleware(['auth', 'locale'])->group(...)`, tambahkan **SEBELUM** baris `Route::resource('categories', ...)`:

```php
// Grouped products view
Route::get('/products/grouped', [
    \App\Http\Controllers\Admin\GroupedProductsController::class, 'index'
])->name('products.grouped');

// Category detail — list produk per kategori
Route::get('/categories/{category}/products', [
    \App\Http\Controllers\Admin\CategoryController::class, 'products'
])->name('categories.products');

// Bulk move products
Route::post('/categories/{category}/move-products', [
    \App\Http\Controllers\Admin\CategoryController::class, 'moveProducts'
])->name('categories.move-products');
```

> ⚠️ **Urutan penting**: route `/products/grouped` harus sebelum `Route::resource('products', ...)` — kalau tidak, Laravel akan mencari produk dengan ID "grouped" dan error.

Restart:

```bash
php artisan route:clear
sudo systemctl restart php8.4-fpm
```

Cek route sudah terdaftar:

```bash
php artisan route:list --name=products.grouped
php artisan route:list --name=categories.products
```

---

## 🎨 Langkah Manual Opsional — Fitur C (Filter di Halaman Products)

Ini patch terhadap controller dan view **yang sudah ada**. Saya tidak auto-replace karena setiap proyek bisa punya customisasi berbeda di halaman Products.

### 1. Patch Controller

File: `app/Http/Controllers/Inventory/ProductController.php`

Lihat **`list_per_category_addon/app/Http/Controllers/Inventory/_PRODUCT_CONTROLLER_PATCH.php`** untuk snippet lengkap. Yang penting:

- Tambah `use App\Models\Category;` di atas
- Update `index()` untuk terima parameter `category` dari request
- Update `create()` & `edit()` supaya pass `$categories` ke view
- Tambah `'category_id'` di validation

### 2. Patch View

File: `resources/views/products/index.blade.php`

Lihat **`list_per_category_addon/resources/views/products/_INDEX_VIEW_PATCH.blade.php`** untuk snippet lengkap. Yang ditambahkan:

- Filter bar (search + dropdown kategori + dropdown status)
- Kolom "Kategori" di tabel (badge clickable)
- Pagination preserve query string

### 3. Update Form Produk

File: `resources/views/products/create.blade.php` dan `edit.blade.php`

Tambahkan dropdown kategori setelah field Nama:

```blade
<div class="form-group">
  <label>Kategori</label>
  <select name="category_id" class="form-control">
    <option value="">— Tanpa Kategori —</option>
    @foreach($categories as $cat)
      <option value="{{ $cat->id }}"
        {{ old('category_id', $product->category_id ?? request('category_id')) == $cat->id ? 'selected' : '' }}>
        {{ $cat->icon }} {{ $cat->name }}
      </option>
    @endforeach
  </select>
</div>
```

Efek: tombol "Tambah Produk" dari halaman kategori detail akan otomatis pre-select kategorinya (lewat `?category_id=X`).

---

## 🗺️ Sidebar Menu (Opsional)

Tambahkan di sidebar admin:

```blade
<li class="nav-header">PRODUK</li>
<li class="nav-item">
  <a href="{{ route('products.index') }}" class="nav-link">
    <i class="nav-icon fas fa-box"></i>
    <p>Daftar Produk</p>
  </a>
</li>
<li class="nav-item">
  <a href="{{ route('products.grouped') }}" class="nav-link">
    <i class="nav-icon fas fa-layer-group"></i>
    <p>Produk per Kategori</p>
  </a>
</li>
<li class="nav-item">
  <a href="{{ route('categories.index') }}" class="nav-link">
    <i class="nav-icon fas fa-tags"></i>
    <p>Kelola Kategori</p>
  </a>
</li>
```

---

## 🧪 Test

### 1. Grouped View
Akses: `http://192.168.0.250:8000/admin/products/grouped`

Harus tampil:
- Summary 5 cards di atas
- 5 blok kategori (Kopi, Minuman, Makanan, Dessert, Cemilan) bisa collapse
- Total produk per kategori + nilai stok
- Global search bekerja

### 2. Category Detail
1. Buka `/admin/categories`
2. Klik icon 👁️ di baris Kopi
3. Masuk ke halaman detail dengan daftar 10 produk kopi
4. Coba pilih beberapa produk (checkbox), pindahkan ke kategori "Minuman"

### 3. Filter di Halaman Products (kalau sudah patch)
Akses: `http://192.168.0.250:8000/admin/products?category=coffee`

Harus filter hanya produk kategori Kopi.

---

## 🆘 Troubleshooting

| Error | Solusi |
|---|---|
| `Route [products.grouped] not defined` | Lupa tambahkan route. Cek langkah "Langkah Manual Wajib" di atas |
| `ErrorException: Trying to get property 'color' of non-object` | Ada produk yang `category_id`-nya NULL. Ini seharusnya tidak error karena view sudah pakai `?->`. Update Laravel/PHP, atau kirim stack trace |
| Klik kategori di halaman Products tidak filter | View index belum di-patch. Ikuti "Langkah Manual Opsional — Fitur C" |
| Halaman grouped 404 | Route `/products/grouped` harus sebelum `Route::resource('products', ...)`. Pindahkan urutannya |
| Bulk move produk gagal | Cek CSRF token + method POST benar, cek route `categories.move-products` sudah terdaftar |

---

## 💡 Use Cases

**Scenario 1 — Review Menu Sebelum Buka Cafe**
Admin buka `/admin/products/grouped` sekali di pagi hari untuk cek:
- Produk mana yang stoknya menipis (badge merah)
- Total nilai stok (untuk laporan)
- Kategori mana yang kurang produk

**Scenario 2 — Pindah Kategori Batch**
Tim baru meng-input produk "Kopi Merah" ke kategori Minuman, tidak ke Kopi. Admin buka `/admin/categories/drink/products`, pilih semua produk kopi yang salah kategori, bulk move ke Kopi.

**Scenario 3 — Quick Filter untuk Laporan**
Filter produk di halaman Products pakai dropdown kategori, export hasil (kalau ada fitur export) untuk laporan per kategori.

---

**Selamat mencoba! 🎉**
