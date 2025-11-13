# 📋 Table Tracking Addon

Halaman tracking customer **per meja** dengan status pesanan **per kategori**.

## 🎯 Fitur

```
1. Customer scan QR meja → halaman menu
2. Banner "📋 Lihat Status Pesanan" muncul (kalau ada pesanan aktif)
3. Klik → halaman tracking
4. Tampil SEMUA pesanan aktif di meja itu
5. Setiap order break-down per KATEGORI:
   - ☕ Kopi: ✅ Siap
   - 🍽️ Makanan: 👨‍🍳 Dimasak
   - 🍰 Dessert: ⏳ Menunggu
6. Auto-refresh tiap 8 detik
7. Banner notification saat semua siap
8. Tombol "+ Pesan Lagi" untuk tambah order
```

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip table_tracking_addon.zip
bash table_tracking/install.sh
```

Installer akan:
1. Copy `track-table.blade.php` ke views
2. Auto-patch `SelfOrderController` (tambah method `trackTable` & `trackTableData`)
3. Auto-patch `routes/web.php` (tambah route tracking)
4. Auto-patch menu view (tambah banner "Lihat Status")

## 🆘 Troubleshooting

| Masalah | Solusi |
|---|---|
| Banner tidak muncul di menu | Pastikan customer sudah pesan di meja itu hari ini |
| `Route [self_order.tracking] not defined` | Route patch gagal — edit manual `routes/web.php` (lihat `_ROUTES_PATCH.blade.php`) |
| Method `trackTable` not found | Controller patch gagal — copy manual dari `_CONTROLLER_PATCH.php` |
| Halaman tracking blank | Cek log `storage/logs/laravel.log` |
| Status semua "pending" padahal sudah dikerjakan dapur | Pastikan `per_category_status_addon` (yang kemarin) sudah terinstall — addon ini tergantung sama itu |

## 📌 Prerequisites

Addon ini **butuh** `per_category_status_addon` yang kemarin sudah terinstall karena:
- View tracking butuh kolom `kitchen_status` di `order_items`
- View butuh `category_id` di `products`
- View butuh kolom `qr_token` di `tables`

Kalau belum install, jalankan dulu addon yang kemarin.

## 🎨 Tampilan Tracking

```
┌──────────────────────────────────────┐
│  🪑 Meja 5                           │
│  Status pesanan Anda                  │
│  🟢 Update otomatis tiap 8 detik     │
├──────────────────────────────────────┤
│ 🔔 Semua Pesanan Siap! (banner)      │
├──────────────────────────────────────┤
│  Pesanan #123        Rp 75.000       │
│  ⏰ 14:30 (5 menit lalu)              │
│  ▓▓▓▓▓▓▓▓░░░ 67% (2/3 siap)          │
│                                       │
│  ☕ Kopi               [✅ SIAP]      │
│     Cappuccino ×2                    │
│  🍽️ Makanan         [👨‍🍳 DIMASAK]    │
│     Burger ×1                        │
│  🍰 Dessert         [⏳ MENUNGGU]    │
│     Tiramisu ×1                      │
├──────────────────────────────────────┤
│  Pesanan #122        Rp 30.000       │
│  ⏰ 14:00 (35 menit lalu) ✓ Selesai  │
│  (collapsed/dim - sudah diantar)     │
└──────────────────────────────────────┘
[← Kembali Menu]   [+ Pesan Lagi]
```
