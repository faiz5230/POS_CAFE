# 🍽️ Self-Order QR Addon

Menambahkan fitur pemesanan self-service via QR code di meja ke aplikasi `angkosal/laravel-pos`.

## 🚀 Quick Start

1. Extract ZIP di root proyek Laravel:
   ```bash
   cd ~/projects/laravel-pos
   unzip self_order_addon.zip
   ```

2. Jalankan installer:
   ```bash
   bash self_order_addon/install.sh
   ```

3. **PENTING** — lakukan langkah manual setelah installer:
   - Tambah routes ke `routes/web.php` (lihat `routes/ROUTES_SNIPPET.php`)
   - Update `app/Models/Order.php` (fillable + relasi)
   - Update sidebar menu di layout admin
   - Pastikan layout punya `@stack('styles')`

4. Clear cache & jalankan server:
   ```bash
   php artisan config:clear && php artisan route:clear
   php artisan serve --host=0.0.0.0 --port=8000
   ```

## 📖 Panduan Lengkap

Baca **[INSTALL.md](INSTALL.md)** untuk panduan step-by-step detail, troubleshooting, dan kustomisasi.

## 📁 Isi Paket

```
self_order_addon/
├── INSTALL.md                    ← Panduan lengkap
├── README.md                     ← File ini
├── install.sh                    ← Installer otomatis
├── app/
│   ├── Models/
│   │   ├── Table.php             ← Model meja
│   │   └── OnlineCart.php        ← Model cart online
│   └── Http/Controllers/
│       ├── Admin/
│       │   └── TableController.php
│       ├── Kitchen/
│       │   └── KitchenController.php
│       └── SelfOrder/
│           └── SelfOrderController.php
├── database/migrations/
│   ├── 2026_04_22_100000_create_tables_table.php
│   ├── 2026_04_22_100001_create_online_carts_table.php
│   └── 2026_04_22_100002_extend_orders_for_dine_in.php
├── resources/views/
│   ├── self_order/               ← Halaman yang dilihat customer
│   │   ├── layout.blade.php
│   │   ├── menu.blade.php
│   │   ├── product_detail.blade.php
│   │   ├── cart.blade.php
│   │   └── track.blade.php
│   ├── admin/
│   │   ├── tables/               ← Admin CRUD meja
│   │   │   ├── index.blade.php
│   │   │   ├── form.blade.php
│   │   │   └── qr.blade.php      ← Printable QR code
│   │   └── kitchen/              ← Kitchen Display System
│   │       ├── index.blade.php
│   │       └── _card.blade.php
│   └── layouts/partials/
│       └── _sidebar_menu_patch.blade.php
└── routes/
    └── ROUTES_SNIPPET.php        ← Template untuk web.php
```

## 🎯 Fitur

**Customer (tanpa login, akses via QR):**
- Scan QR di meja → buka menu di HP
- Browse menu dengan foto, harga, stok
- Detail produk + catatan khusus (less ice, no sugar, dll.)
- Keranjang belanja
- Submit pesanan → langsung ke dapur
- Tracking real-time (auto-refresh tiap 10 detik)

**Admin:**
- CRUD meja + auto-generate QR code
- Halaman QR printable (ukuran A5)
- Kitchen Display System (KDS) — 3 kolom (Pending / Dimasak / Siap)
- Tombol workflow dapur: Mulai → Siap → Diantar
- Cancel order + auto-return stok

## ⚠️ Perhatian

- Aplikasi dasar wajib sudah jalan (`angkosal/laravel-pos`)
- Laravel 12 + PHP 8.2/8.3/8.4
- HP customer dan server harus **satu jaringan WiFi**
- Pembayaran **tidak built-in** — customer bayar ke kasir setelah selesai
- Untuk integrasi QRIS/e-wallet, perlu kustomisasi lanjutan

## 📜 Lisensi

Addon ini dibuat untuk penggunaan internal. Gunakan sesuai kebutuhan bisnis Anda.
