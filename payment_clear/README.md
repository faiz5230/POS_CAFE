# 💰 Payment Clear Addon

Setelah customer bayar (kasir konfirmasi), tracking customer otomatis kosong dan meja siap untuk customer baru.

## 🎯 Fitur

```
1. Kasir buka menu "Meja Aktif" di sidebar
2. Lihat semua meja yang punya pesanan belum bayar (dengan total tagihan)
3. Klik meja → lihat detail semua orders & items
4. Pilih metode pembayaran (cash/QRIS/debit/dll)
5. Klik "Selesaikan Pembayaran"
6. ✓ Order di-mark sebagai paid (kolom paid_at, paid_by, payment_method)
7. ✓ Tracking customer (di HP) jadi KOSONG dalam 8 detik
8. ✓ Banner "Lihat Status" di menu hilang
9. ✓ Meja siap untuk customer baru
10. ✓ Data order tetap di DB untuk laporan
```

## 🔧 Yang Diubah

### Database
Tambah kolom di tabel `orders`:
- `paid_at` — timestamp kapan dibayar
- `paid_by` — user_id kasir yang konfirmasi
- `payment_method` — cash/qris/debit/credit/transfer

### Logic
- `SelfOrderController::trackTable` — filter `whereNull('paid_at')` (cuma yang belum bayar)
- View menu — banner "Lihat Status" filter unpaid only

### UI
- Halaman baru: `/admin/tables/active` — list semua meja aktif
- Detail page per meja dengan form pembayaran
- Sidebar: menu "Meja Aktif" + badge jumlah meja aktif

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip payment_clear_addon.zip
bash payment_clear/install.sh
```

Installer auto-patch:
- ✓ Migration (kolom paid_at, paid_by, payment_method)
- ✓ Copy controller & views
- ✓ Patch SelfOrderController (filter unpaid)
- ✓ Patch menu view (banner filter unpaid)
- ✓ Patch routes (route admin.tables.active)
- ✓ Patch sidebar (menu Meja Aktif)

## 📌 Prerequisites

Butuh `table_tracking_addon` (yang kemarin) sudah terinstall.

## 🧪 Test Skenario

### Test 1 — Customer Pesan & Bayar
1. Customer scan QR meja 5, pesan Cappuccino + Burger, submit
2. Login kasir → menu "Meja Aktif" → muncul "Meja 5" dengan total Rp X
3. Klik meja → lihat detail
4. Pilih "💵 Cash", klik "Selesaikan"
5. Konfirmasi → meja hilang dari list

### Test 2 — Tracking Customer Auto-Clear
1. Setelah Test 1, customer buka HP, refresh halaman tracking
2. Halaman tracking jadi KOSONG ("Belum Ada Pesanan")
3. Banner "Lihat Status" di menu juga hilang

### Test 3 — Customer Baru di Meja Sama
1. Customer baru duduk di meja 5
2. Scan QR yang sama → menu tampil bersih (tanpa banner status pesanan lama)
3. Bisa pesan tanpa bingung

## 🆘 Troubleshooting

| Masalah | Solusi |
|---|---|
| Migration error "column already exists" | Skip, kolom sudah ada |
| Menu "Meja Aktif" tidak muncul di sidebar | Cek user punya permission `orders.process_payment` (kasir & admin punya by default) |
| Tracking customer tidak ke-clear setelah bayar | Patch SelfOrderController gagal — edit manual, lihat `_CONTROLLER_PATCH.php` |
| Banner "Lihat Status" tetap muncul setelah bayar | Patch menu view gagal — tambahkan `->whereNull('paid_at')` di query `$hasActiveOrders` |
| Error 403 saat akses /admin/tables/active | Permission `orders.process_payment` belum di assign — login admin, beri permission ke role kasir |
