# 🎯 Per-Category Status Tracking Addon

Customer akan lihat status pesanan **per kategori** di halaman tracking, bukan cuma 1 status global.

## 📋 Fitur

```
Sebelum:
  Order #123 → Status: "Sedang Dimasak" (1 status saja)

Sesudah:
  Order #123:
    ☕ Kopi      → ✅ Siap Diantar
    🍽️ Makanan   → 👨‍🍳 Sedang Dimasak
    🍰 Dessert    → ⏳ Menunggu

  Progress: 33% (1 dari 3 kategori siap)
```

## 🔧 Yang Diubah

### Database
- Tambah kolom di tabel `order_items`:
  - `kitchen_status` (pending/preparing/ready/served/cancelled)
  - `kitchen_started_at`
  - `kitchen_ready_at`
  - `served_at`

### Logic
- **Kitchen Display** sekarang menampilkan PER ITEM (bukan per order)
- **Tombol Mulai/Siap/Diantar** mengubah status item, bukan order utuh
- Setelah update item, sistem auto-sync status order utuh berdasarkan agregat semua items
- **Filter per dapur**: Dapur Kopi cuma lihat item Kopi/Minuman, Dapur Makanan cuma item Makanan, dst

### View Customer
- Halaman tracking di-redesign: cards per kategori dengan status & timing masing-masing
- Progress bar visual berdasarkan jumlah kategori siap
- Banner "Pesanan Lengkap!" saat semua kategori siap
- Auto-refresh tiap 10 detik
- Browser notification (opsional, kalau user izinkan)

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip per_category_status_addon.zip
bash per_category_status/install.sh
```

Installer akan:
1. Copy migration & jalankan
2. Backup KitchenController lama, replace dengan versi baru
3. Backup view kitchen & track lama, replace
4. Auto-patch OrderItem model (fillable + casts)
5. Auto-patch routes/web.php (tambah route per-item)
6. Clear cache + restart PHP-FPM

## 🧪 Test Skenario

### 1. Customer Pesan Multi-Kategori
1. Scan QR meja dari HP
2. Pesan: 1 Cappuccino + 1 Burger + 1 Tiramisu
3. Submit pesanan

### 2. Dapur Proses Per Item
- Login **Dapur Kopi** → kitchen display tampil cuma Cappuccino
- Login **Dapur Makanan** → tampil cuma Burger
- Login **Dapur Dessert** → tampil cuma Tiramisu
- Klik tombol "Mulai Masak" di Cappuccino → status berubah ke "Sedang Dimasak"

### 3. Customer Lihat Tracking
Customer buka URL `/order/{token}/track/{order_id}`:
- ☕ Kopi: 👨‍🍳 Sedang Dimasak (Cappuccino)
- 🍽️ Makanan: ⏳ Menunggu (Burger)
- 🍰 Dessert: ⏳ Menunggu (Tiramisu)

Progress bar: 0% (belum ada yang siap)

### 4. Saat Cappuccino Siap
- Dapur Kopi klik "Tandai Siap"
- Customer page (auto-refresh 10 detik):
  - ☕ Kopi: ✅ Siap Diantar
  - 🍽️ Makanan: ⏳ Menunggu
  - Progress: 33%

### 5. Saat Semua Siap
- Banner muncul: "🔔 Semua Pesanan Siap!"
- Browser notification (kalau user izinkan)

## 📝 Manual Steps Setelah Install

Tidak ada — installer auto-patch semua. Kalau ada masalah, cek file `_ROUTES_PATCH.blade.php` & `_ORDER_ITEM_PATCH.php` untuk referensi.

## 🆘 Troubleshooting

| Masalah | Solusi |
|---|---|
| Migration error "column already exists" | Skip — kolom sudah ada (mungkin run sebelumnya) |
| Kitchen page error "kitchen_status undefined" | Pastikan migration sudah jalan: `php artisan migrate:status` |
| Tombol Mulai/Siap tidak jalan | Cek route: `php artisan route:list \| grep items` — harus ada items.start, items.ready, dst |
| Customer tracking tidak update otomatis | Cek browser console — ada error JS? Cache mungkin perlu di-clear |
| OrderItem patch tidak otomatis | Edit manual `app/Models/OrderItem.php`, tambah ke fillable + casts (lihat _ORDER_ITEM_PATCH.php) |
