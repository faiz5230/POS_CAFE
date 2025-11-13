# 📊 Daily Closing Addon

Workflow closing harian dengan approval admin.

## 🎯 Fitur

```
KASIR:
1. Buka menu "Closing Harian"
2. System tampilkan ringkasan transaksi yang belum di-close
3. Hitung fisik uang cash, input nominal
4. System hitung selisih real-time (cash counted - cash expected)
5. Tulis catatan opsional
6. Submit → status PENDING

ADMIN:
1. Notif badge "n menunggu approval" di sidebar
2. Lihat list semua closings
3. Buka detail → lihat ringkasan + breakdown + list orders
4. 3 opsi:
   ✅ Approve (tanpa catatan)
   ✅ Approve + catatan (status: approved_with_notes)
   ❌ Reject + alasan WAJIB (kasir bisa resubmit)
```

## 🔧 Yang Diubah

### Database
- Tabel baru: `daily_closings`
- Tambah kolom `closing_id` di `orders` (untuk track order yang sudah di-close)

### Permissions Baru
- `closing.create` — submit closing (kasir + admin)
- `closing.approve` — approve/reject closing (admin only)

### URL & Menu
- `/admin/closing` — list closings (tampil sesuai role)
- Menu sidebar "Closing Harian" dengan badge counter pending (admin)

## 🚀 Install

```bash
cd ~/projects/laravel-pos
unzip closing_addon.zip
bash closing_addon/install.sh
```

## 🧪 Test

### Test 1 — Kasir Submit
1. Customer pesan & bayar 3 transaksi
2. Login kasir → menu "Closing Harian"
3. Halaman tampil: 3 transaksi belum di-close, breakdown cash/qris/dll
4. Klik "Submit Closing Sekarang"
5. Form muncul: hitung fisik cash → input nominal
6. Selisih dihitung real-time (warna ijo/biru/merah sesuai)
7. Submit → kembali ke list, status "⏳ Menunggu Approval"

### Test 2 — Admin Approve
1. Logout, login admin → menu "Closing Harian" (badge "1")
2. Klik closing pending → review detail
3. Tab "Approve" atau "Reject"
4. Kalau Approve: opsional tulis catatan, submit
5. Kalau Reject: WAJIB tulis alasan minimal 5 char
6. Status berubah, kasir lihat hasil di history-nya

### Test 3 — Resubmit setelah Reject
1. Admin reject closing
2. Kasir login → lihat closing rejected dengan alasan dari admin
3. Order yang sudah dilepas dari closing rejected, bisa di-include di closing baru
4. Kasir submit ulang → siklus baru

## 🆘 Troubleshooting

| Masalah | Solusi |
|---|---|
| Migration error "table already exists" | Drop dulu manual: `php artisan migrate:rollback --step=1` |
| Menu Closing tidak muncul | Pastikan permission `closing.create` ditambahkan ke role |
| Total order kosong padahal ada transaksi | Pastikan transaksi sudah `paid_at` (lewat fitur Meja Aktif) |
| Selisih cash tidak update | JavaScript browser ada error? Cek console |

## 📌 Prerequisites

- `payment_clear_addon` (yang kemarin) sudah terinstall — butuh kolom `paid_at`, `payment_method` di `orders`
