# 🏷️ Categories Addon — Panduan Instalasi

> Addon untuk menambahkan sistem kategori proper ke Laravel-POS.
> Kompatibel dengan addon Self-Order yang sudah terpasang.

---

## 📦 Apa yang Anda Dapatkan

1. **Tabel `categories`** — master kategori menu
2. **Kolom `category_id`** di tabel `products`
3. **Model `Category`** + relasi ke `Product`
4. **CRUD kategori di admin** (`/admin/categories`)
5. **Menu customer otomatis dikelompokkan** berdasarkan kategori yang Anda buat
6. **Auto-migrasi data lama** — produk dengan prefix barcode `CF*`, `DR*`, dll otomatis dikategorikan saat migration

## 🎯 Fitur Lengkap di Menu Customer

- Tab pill navigasi yang sticky di atas
- Warna accent per kategori (customizable lewat admin)
- Ikon emoji per kategori (customizable)
- Auto-highlight pill saat scroll ke section
- Search tetap jalan dengan filter per kategori
- Section "Lainnya" untuk produk tanpa kategori

---

## 🚀 Cara Install (Otomatis)

```bash
cd ~/projects/laravel-pos
unzip categories_addon.zip     # kalau masih dalam bentuk ZIP
bash categories_addon/install.sh
```

Installer akan:
- Copy semua file
- Jalankan migrations (bikin tabel `categories` + auto-seed 5 kategori default + migrasi data lama)
- Clear cache

## ✅ Langkah Manual Setelah Installer

### 1. Update Model `Product`

File: `app/Models/Product.php`

**Tambahkan `'category_id'` ke `$fillable`:**

```php
protected $fillable = [
    'name',
    'category_id',    // ← TAMBAHKAN INI
    'description',
    'image',
    'barcode',
    'price',
    'purchase_price',
    'quantity',
    'status',
];
```

**Tambahkan method relasi (di class body):**

```php
public function category()
{
    return $this->belongsTo(\App\Models\Category::class);
}
```

### 2. Tambahkan Route Kategori

File: `routes/web.php`

Di dalam group `admin` (`Route::prefix('admin')->middleware(['auth', 'locale'])->group(function () {`), tambahkan:

```php
Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class);
```

### 3. Tambahkan Menu "Kategori" di Sidebar

File: `resources/views/layouts/app.blade.php` (atau file sidebar Anda)

```blade
<li class="nav-item">
  <a href="{{ route('categories.index') }}"
     class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-tags"></i>
    <p>Kategori</p>
  </a>
</li>
```

### 4. Restart PHP-FPM

```bash
sudo systemctl restart php8.4-fpm
```

---

## 🎨 Opsional — Tambahkan Dropdown Kategori di Form Produk

Supaya admin bisa pilih kategori saat create/edit produk:

### Update Controller Product

File: `app/Http/Controllers/Inventory/ProductController.php`

Di method `create()` dan `edit()`, tambahkan:

```php
use App\Models\Category;

public function create()
{
    $categories = Category::active()->ordered()->get();
    return view('products.create', compact('categories'));
}

public function edit(Product $product)
{
    $categories = Category::active()->ordered()->get();
    return view('products.edit', compact('product', 'categories'));
}
```

Di method `store()` dan `update()`, tambahkan `'category_id'` ke validation:

```php
$validated = $request->validate([
    // ... rules lain ...
    'category_id' => 'nullable|exists:categories,id',
]);
```

### Update Form Blade

File: `resources/views/products/create.blade.php` dan `edit.blade.php`

Tambahkan field:

```blade
<div class="form-group">
  <label>Kategori</label>
  <select name="category_id" class="form-control">
    <option value="">— Tanpa Kategori —</option>
    @foreach($categories as $cat)
      <option value="{{ $cat->id }}"
        {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>
        {{ $cat->icon }} {{ $cat->name }}
      </option>
    @endforeach
  </select>
</div>
```

---

## 🔍 Testing

### 1. Cek Kategori di Admin

Buka: `http://192.168.0.250:8000/admin/categories`

Harusnya muncul 5 kategori default: ☕ Kopi, 🧋 Minuman, 🍽️ Makanan, 🍰 Dessert, 🍟 Cemilan.

### 2. Cek Produk Sudah Terkategori

```bash
cd ~/projects/laravel-pos
php artisan tinker --execute="
App\Models\Category::withCount('products')->ordered()->get()->each(function(\$c) {
    echo \$c->icon . ' ' . \$c->name . ': ' . \$c->products_count . ' produk' . PHP_EOL;
});
"
```

Output yang diharapkan:
```
☕ Kopi: 10 produk
🧋 Minuman: 8 produk
🍽️ Makanan: 6 produk
🍰 Dessert: 4 produk
🍟 Cemilan: 6 produk
```

### 3. Scan QR Meja dari HP

Menu customer akan otomatis menampilkan:
- Pill tab navigasi per kategori di atas
- Section terpisah dengan icon dan warna accent
- Badge jumlah item per kategori

---

## 🛠️ Troubleshooting

### Error: "Category model not found"

```bash
composer dump-autoload
```

### Produk di menu customer tidak terkategorikan

Cek apakah `category_id` ter-isi:

```bash
php artisan tinker --execute="
App\Models\Product::whereNull('category_id')->take(5)->get(['name','barcode','category_id'])->each(fn(\$p) => print(\$p->barcode . ' - ' . \$p->name . PHP_EOL));
"
```

Kalau masih banyak yang `null`, manual assign:

```bash
php artisan tinker --execute="
\$coffee = App\Models\Category::where('slug','coffee')->first();
App\Models\Product::where('barcode','like','CF%')->whereNull('category_id')->update(['category_id' => \$coffee->id]);
"
```

### Migration gagal di SQLite

```bash
composer require doctrine/dbal
php artisan migrate
```

---

## 📌 Struktur Data Kategori Default

Migration otomatis bikin 5 kategori dengan konfigurasi:

| Slug | Nama | Icon | Warna | Sort |
|---|---|---|---|---|
| `coffee` | Kopi | ☕ | `#795548` | 1 |
| `drink` | Minuman | 🧋 | `#FF9800` | 2 |
| `food` | Makanan | 🍽️ | `#F44336` | 3 |
| `dessert` | Dessert | 🍰 | `#E91E63` | 4 |
| `snack` | Cemilan | 🍟 | `#FFC107` | 5 |

Anda bebas edit/tambah/hapus lewat `/admin/categories`.

---

**Selamat mencoba! 🎉**
