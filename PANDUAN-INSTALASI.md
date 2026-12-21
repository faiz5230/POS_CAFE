# Panduan instalasi POS Kafe (Laravel 12)

Kebutuhan: PHP 8.2+ (ekstensi mbstring, xml, gd, zip, pdo_mysql), Composer, MySQL 8 / MariaDB 10.6+, Apache atau Nginx.

```bash
cp .env.example .env           # isi DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=DemoSeeder --force   # opsional: data contoh "Kopi Senja"
php artisan storage:link
```

Arahkan document root web server ke folder `public/`. Tampilan sudah di-build (`public/build`), jadi Node.js hanya diperlukan bila Anda mengubah tampilan (`npm install && npm run build`).

Akun contoh dari DemoSeeder (sandi `demo1234`): `admin@kafe.test`, `kasir@kafe.test`, `barista@kafe.test`, `dapur@kafe.test`. **Ganti semua sandi sebelum dipakai sungguhan**, atau buat akun sendiri di menu Pengguna & staf lalu hapus akun contoh.

Pengaturan penting di `.env`:
- `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`
- `DEMO_MODE=false` untuk pemakaian sungguhan (true hanya untuk demo publik)

QR meja: menu **Meja & QR** → ikon QR → cetak, tempel di meja. Pelanggan memindai, memesan dari HP, dan pesanan masuk ke **Layar dapur**.
