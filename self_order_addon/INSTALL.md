# 🍽️ SELF-ORDER QR ADDON — Panduan Instalasi

> Addon untuk menambahkan fitur **pemesanan self-service via QR code di meja** ke aplikasi `angkosal/laravel-pos`.
>
> Compatible dengan: Laravel 12 + PHP 8.2/8.3/8.4

---

## 📋 Daftar Isi

1. [Apa yang Akan Anda Dapatkan](#1-apa-yang-akan-anda-dapatkan)
2. [Sebelum Instalasi (Prasyarat)](#2-sebelum-instalasi)
3. [Instalasi Otomatis](#3-instalasi-otomatis-direkomendasikan)
4. [Instalasi Manual (Step-by-Step)](#4-instalasi-manual)
5. [Langkah Setelah Instalasi](#5-langkah-setelah-instalasi)
6. [Cara Menggunakan](#6-cara-menggunakan)
7. [Troubleshooting](#7-troubleshooting)
8. [Kustomisasi Lanjutan](#8-kustomisasi-lanjutan)

---

## 1. Apa yang Akan Anda Dapatkan

### Fitur Customer (publik, tanpa login)

| URL | Fungsi |
|---|---|
| `/order/{qr_token}` | Menu digital saat customer scan QR di meja |
| `/order/{qr_token}/product/{id}` | Detail menu + catatan khusus + qty |
| `/order/{qr_token}/cart` | Keranjang & submit pesanan |
| `/order/{qr_token}/track/{order_id}` | Tracking real-time status pesanan |

### Fitur Admin (perlu login)

| URL | Fungsi |
|---|---|
| `/admin/tables` | CRUD meja |
| `/admin/tables/{id}/qr` | Generate & print QR code per meja |
| `/admin/kitchen` | Kitchen Display System — 3 kolom (Pending / Dimasak / Siap) |

### 3 Tabel Database Baru

- `tables` — master meja
- `online_carts` — keranjang sementara per-sesi meja
- Extension ke `orders` — kolom `table_id`, `order_type`, `kitchen_status`, dll.

---

## 2. Sebelum Instalasi

### Prasyarat Sistem

Pastikan aplikasi `angkosal/laravel-pos` sudah berjalan dengan baik:

- ✅ Login bisa (`admin@gmail.com` / `admin123`)
- ✅ Dashboard tampil tanpa error
- ✅ Bisa tambah produk di menu Products

Jika belum, selesaikan dulu instalasi aplikasi utama (lihat panduan setup WSL sebelumnya).

### Backup Dulu!

**PENTING — Selalu backup sebelum modifikasi.**

```bash
# Backup database (SQLite)
cp database/database.sqlite database/backup-pre-addon.sqlite

# Atau MySQL
mysqldump -u posuser -p laravel_pos > backup-pre-addon.sql

# Backup kode
cd ~
tar czf laravel-pos-backup.tar.gz projects/laravel-pos/
```

---

## 3. Instalasi Otomatis (Direkomendasikan)

### Langkah 1 — Extract ZIP

Extract file ZIP addon ke **root** folder proyek Laravel Anda:

```bash
cd ~/projects/laravel-pos
unzip /path/to/self_order_addon.zip
# Akan membuat folder: self_order_addon/
```

### Langkah 2 — Jalankan Installer

```bash
bash self_order_addon/install.sh
```

Installer akan:
- ✅ Menyalin semua file ke lokasi yang tepat
- ✅ Menjalankan migrasi database
- ✅ Membersihkan cache
- ✅ Menampilkan daftar langkah manual yang masih perlu

### Langkah 3 — Ikuti Instruksi Manual

Baca output installer dengan teliti. Lanjutkan ke **Langkah Setelah Instalasi** di bawah.

---

## 4. Instalasi Manual

Jika Anda tidak ingin pakai installer script, ikuti langkah ini:

### 4.1 Salin File Secara Manual

```bash
cd ~/projects/laravel-pos

# Migrations
cp self_order_addon/database/migrations/*.php database/migrations/

# Models
cp self_order_addon/app/Models/*.php app/Models/

# Controllers
mkdir -p app/Http/Controllers/SelfOrder
mkdir -p app/Http/Controllers/Kitchen
cp self_order_addon/app/Http/Controllers/SelfOrder/*.php app/Http/Controllers/SelfOrder/
cp self_order_addon/app/Http/Controllers/Kitchen/*.php   app/Http/Controllers/Kitchen/
cp self_order_addon/app/Http/Controllers/Admin/*.php     app/Http/Controllers/Admin/

# Views
mkdir -p resources/views/self_order
mkdir -p resources/views/admin/tables
mkdir -p resources/views/admin/kitchen
cp self_order_addon/resources/views/self_order/*.blade.php    resources/views/self_order/
cp self_order_addon/resources/views/admin/tables/*.blade.php  resources/views/admin/tables/
cp self_order_addon/resources/views/admin/kitchen/*.blade.php resources/views/admin/kitchen/
```

### 4.2 Jalankan Migrasi

```bash
php artisan migrate
```

Seharusnya muncul:
```
INFO  Running migrations.
2026_04_22_100000_create_tables_table ................... DONE
2026_04_22_100001_create_online_carts_table ............. DONE
2026_04_22_100002_extend_orders_for_dine_in ............. DONE
```

### 4.3 Bersihkan Cache

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

---

## 5. Langkah Setelah Instalasi

Ada **4 hal manual** yang masih harus Anda lakukan. Tanpa ini, aplikasi tidak akan jalan.

### 5.1 Tambahkan Routes

Buka `routes/web.php`, lalu:

**(a)** Tambahkan `use` statements di atas (setelah `use Illuminate\Support\Facades\Route;`):

```php
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Kitchen\KitchenController;
use App\Http\Controllers\SelfOrder\SelfOrderController;
```

**(b)** Tambahkan blok route **publik** (untuk customer) — taruh di LUAR `Route::prefix('admin')`:

```php
// Customer self-order (PUBLIC — tidak perlu login)
Route::prefix('order/{qr_token}')->name('self_order.')->group(function (): void {
    Route::get('/',                        [SelfOrderController::class, 'menu'])->name('menu');
    Route::get('/product/{product_id}',    [SelfOrderController::class, 'productDetail'])->name('product');
    Route::post('/add',                    [SelfOrderController::class, 'addToCart'])->name('add');
    Route::get('/cart',                    [SelfOrderController::class, 'cart'])->name('cart');
    Route::patch('/cart/{cart_id}',        [SelfOrderController::class, 'updateCartItem'])->name('cart.update');
    Route::delete('/cart/{cart_id}',       [SelfOrderController::class, 'removeCartItem'])->name('cart.remove');
    Route::post('/submit',                 [SelfOrderController::class, 'submitOrder'])->name('submit');
    Route::get('/track/{order_id}',        [SelfOrderController::class, 'track'])->name('track');
    Route::get('/track/{order_id}/status', [SelfOrderController::class, 'trackStatus'])->name('track.status');
});
```

**(c)** Tambahkan blok route **admin** — taruh di DALAM `Route::prefix('admin')->middleware(['auth', 'locale'])->group(function (): void { ... });`:

```php
    // Manajemen Meja
    Route::get('/tables/{table}/qr',             [TableController::class, 'qr'])->name('tables.qr');
    Route::post('/tables/{table}/regenerate-qr', [TableController::class, 'regenerateQr'])->name('tables.regenerate-qr');
    Route::resource('tables', TableController::class);

    // Kitchen Display System
    Route::prefix('kitchen')->name('kitchen.')->group(function (): void {
        Route::get('/',                [KitchenController::class, 'index'])->name('index');
        Route::get('/live',            [KitchenController::class, 'liveData'])->name('live');
        Route::post('/{order}/start',  [KitchenController::class, 'start'])->name('start');
        Route::post('/{order}/ready',  [KitchenController::class, 'ready'])->name('ready');
        Route::post('/{order}/served', [KitchenController::class, 'served'])->name('served');
        Route::post('/{order}/cancel', [KitchenController::class, 'cancel'])->name('cancel');
    });
```

### 5.2 Update Model `Order`

Buka `app/Models/Order.php`.

**(a)** Pastikan `$fillable` berisi field baru:

```php
protected $fillable = [
    'customer_id',
    'table_id',           // ← tambahkan
    'order_type',         // ← tambahkan
    'kitchen_status',     // ← tambahkan
    'kitchen_started_at', // ← tambahkan
    'kitchen_ready_at',   // ← tambahkan
    'served_at',          // ← tambahkan
    'tax', 'discount', 'total',
];
```

**(b)** Tambahkan casts untuk timestamp:

```php
protected $casts = [
    'kitchen_started_at' => 'datetime',
    'kitchen_ready_at'   => 'datetime',
    'served_at'          => 'datetime',
    // ... casts lain yang sudah ada
];
```

**(c)** Tambahkan relasi ke Table:

```php
public function table()
{
    return $this->belongsTo(\App\Models\Table::class);
}
```

### 5.3 Update Model `OrderItem`

Buka `app/Models/OrderItem.php`. Pastikan `$fillable` berisi `'notes'`:

```php
protected $fillable = ['order_id', 'product_id', 'price', 'quantity', 'notes'];
```

### 5.4 Update Sidebar Menu

Cari file sidebar Anda. Biasanya di salah satu dari:

- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/partials/sidebar.blade.php`
- `resources/views/partials/sidebar.blade.php`

Cari bagian menu yang ada `tables.index` atau `products.index`, lalu tambahkan **setelah** menu Products:

```blade
{{-- Menu Meja (Cafe/Resto) --}}
<li class="nav-item">
  <a href="{{ route('tables.index') }}"
     class="nav-link {{ request()->routeIs('tables.*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-chair"></i>
    <p>Meja / Tables</p>
  </a>
</li>

{{-- Menu Kitchen Display --}}
<li class="nav-item">
  <a href="{{ route('kitchen.index') }}"
     class="nav-link {{ request()->routeIs('kitchen.*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-utensils"></i>
    <p>Kitchen Display</p>
  </a>
</li>
```

### 5.5 Pastikan Layout Punya `@stack('styles')`

Halaman Kitchen Display pakai CSS via `@push('styles')`, jadi layout utama harus support:

Buka `resources/views/layouts/app.blade.php`, pastikan di `<head>` ada:

```blade
@stack('styles')
```

Kalau belum ada, tambahkan tepat sebelum `</head>`.

### 5.6 Clear Cache Final

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

### 5.7 Jalankan Server

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

---

## 6. Cara Menggunakan

### 6.1 Setup Awal (Sekali Saja)

1. **Login** sebagai admin ke `http://localhost:8000`
2. **Masuk menu "Meja"** di sidebar
3. **Tambah meja**:
   - Klik **Tambah Meja**
   - Isi: Kode (misal `MEJA-01`), Nama (misal `Meja 1`), Kapasitas, Lokasi
   - Klik **Simpan**
4. **Generate QR untuk tiap meja**:
   - Di daftar meja, klik ikon **QR** (biru)
   - Klik **Cetak**
   - Laminating hasil print
   - Tempel di meja fisik

### 6.2 Alur Customer (dari HP)

1. Customer duduk di meja
2. Buka kamera HP → scan QR di meja
3. Otomatis terbuka menu digital di browser
4. Pilih menu, tambah ke keranjang
5. Tulis catatan khusus (misal "less ice", "no spicy")
6. Klik **Kirim Pesanan ke Dapur**
7. Halaman tracking muncul, auto-update tiap 10 detik
8. Setelah selesai makan, tunjukkan halaman tracking ke kasir untuk pembayaran

### 6.3 Alur Dapur (di Kitchen Display)

1. Di komputer/tablet dapur, buka `http://localhost:8000/admin/kitchen`
2. Login sebagai staff dapur
3. Halaman KDS tampil **3 kolom**:
   - **⏳ Menunggu** — pesanan baru masuk
   - **👨‍🍳 Dimasak** — sedang diproses
   - **✅ Siap Antar** — siap dibawa ke meja
4. Koki klik **Mulai Masak** → kartu pindah ke kolom tengah
5. Setelah jadi, klik **Siap Antar** → kartu pindah ke kolom kanan
6. Waiter klik **Sudah Diantar** → kartu hilang dari KDS
7. Halaman auto-refresh tiap 10 detik

### 6.4 Alur Kasir (Pembayaran)

1. Customer datang ke kasir setelah selesai makan
2. Kasir buka menu **Orders**
3. Cari order dengan nomor meja yang dimaksud
4. Klik detail, lihat total
5. Terima pembayaran, input ke sistem
6. Cetak struk pelunasan

---

## 7. Troubleshooting

### Error: "Class 'App\Models\Table' not found"

Lupa copy model. Jalankan:

```bash
cp self_order_addon/app/Models/Table.php app/Models/
composer dump-autoload
```

### Error: "Route [tables.index] not defined"

Lupa tambahkan routes. Kembali ke **Langkah 5.1**.

### Error: "SQLSTATE: no such column: table_id"

Migrasi belum jalan. Jalankan:

```bash
php artisan migrate
```

Kalau masih error, cek status migrasi:

```bash
php artisan migrate:status
```

### QR Code Tidak Muncul

Halaman QR pakai library `qrcode-generator` dari CDN. Pastikan:
- ✅ Komputer Anda punya internet
- ✅ Tidak ada firewall yang blok `cdn.jsdelivr.net`

### Customer Scan QR Tapi Halaman Tidak Terbuka

**Kemungkinan 1:** URL di QR pakai `localhost` — HP tidak bisa akses `localhost` dari laptop.

**Solusi:** Ubah `APP_URL` di `.env` ke IP laptop Anda:

```bash
# Cek IP laptop (di terminal WSL)
hostname -I
# Misalnya: 192.168.1.100

# Edit .env
nano .env
```

Ubah:
```env
APP_URL=http://192.168.1.100:8000
```

Clear cache & regenerate QR:
```bash
php artisan config:clear
```

Lalu di halaman admin, klik **Regenerate QR** untuk setiap meja.

HP dan laptop harus **satu jaringan WiFi** yang sama.

**Kemungkinan 2:** Server `php artisan serve` tidak bind ke 0.0.0.0.

Jalankan dengan:
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### Stok Tidak Berkurang Saat Order

Cek di model `Order` dan `Product` — kolom `quantity` harus ada. Migrasi addon ini **tidak** bikin tabel produk, tapi controller self-order mengasumsikan `products.quantity` sudah ada (yang memang sudah ada di app `angkosal/laravel-pos`).

### Tampilan Kitchen Display Aneh (tidak ter-style)

Layout admin Anda mungkin belum punya `@stack('styles')`. Kembali ke **Langkah 5.5**.

---

## 8. Kustomisasi Lanjutan

### 8.1 Ubah Warna Tema Customer

Buka `resources/views/self_order/layout.blade.php`, cari:

```css
:root {
  --brand: #2E7D32;        /* Hijau utama */
  --brand-dark: #1B5E20;   /* Hijau gelap */
  --brand-light: #E8F5E9;  /* Hijau muda */
}
```

Ganti dengan warna toko Anda.

### 8.2 Tambah Logo di Halaman Customer

Di file `resources/views/self_order/menu.blade.php`, sebelum `<h4>Selamat datang!</h4>`, tambahkan:

```blade
<div class="text-center mb-3">
  <img src="{{ asset('storage/logo.png') }}" style="max-height: 80px;">
</div>
```

### 8.3 Tambah Kategori Menu

Aplikasi dasar `angkosal/laravel-pos` tidak punya kategori produk. Untuk menambahkan:

1. Buat migration `categories` dan kolom `category_id` di `products`
2. Update model
3. Di view `menu.blade.php`, group produk per kategori

Ini di luar scope addon. Sarannya: mulai tanpa kategori dulu, baru tambahkan kalau menu sudah banyak.

### 8.4 Notifikasi Suara di Kitchen

Di `resources/views/admin/kitchen/index.blade.php`, di bagian `@push('scripts')`:

```javascript
// Play notification saat order baru masuk
let lastPendingCount = {{ $pending->count() }};

setInterval(() => {
  fetch("{{ route('kitchen.live') }}")
    .then(r => r.json())
    .then(data => {
      if (data.pending.length > lastPendingCount) {
        new Audio('/sounds/ding.mp3').play();
      }
      lastPendingCount = data.pending.length;
    });
}, 5000);
```

Lalu taruh file `ding.mp3` di `public/sounds/ding.mp3`.

### 8.5 Integrasi Pembayaran QRIS

Addon ini membuat pembayaran **ditunda** (bayar di kasir). Untuk bayar online via QRIS:

1. Install Midtrans/Xendit SDK (via Composer)
2. Tambahkan halaman `/order/{qr_token}/checkout` yang redirect ke payment gateway
3. Buat webhook handler untuk update status order

Ini pengembangan lanjutan — recommended untuk volume transaksi > 100/hari.

---

## 📞 Kontak & Dukungan

Addon ini tidak memiliki dukungan resmi. Jika ada kendala teknis:

1. Baca ulang bagian **Troubleshooting** di atas
2. Cek log: `storage/logs/laravel.log`
3. Cari solusi di forum Laravel atau Stack Overflow

---

**Selamat mencoba! 🎉**
