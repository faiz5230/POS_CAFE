#!/bin/bash
# ==============================================================================
#  INSTALLER SELF-ORDER QR ADDON
#  Untuk: angkosal/laravel-pos (Laravel 12 + PHP 8.2+)
# ==============================================================================
#
#  CARA PAKAI:
#    1. Extract ZIP ini di folder project: ~/projects/laravel-pos/
#    2. Masuk ke folder project: cd ~/projects/laravel-pos
#    3. Jalankan: bash self_order_addon/install.sh
#
#  SCRIPT INI AKAN:
#    - Menyalin semua file ke lokasi yang tepat
#    - Menjalankan migrasi database
#    - Membersihkan cache
#    - MENAMPILKAN instruksi langkah manual yang belum dilakukan
# ==============================================================================

set -e

# Colors
R='\033[0;31m'
G='\033[0;32m'
Y='\033[1;33m'
B='\033[0;34m'
N='\033[0m' # reset

# Check we're in a Laravel project
if [ ! -f "artisan" ]; then
  echo -e "${R}❌ File 'artisan' tidak ditemukan!${N}"
  echo -e "${Y}   Pastikan Anda jalankan script ini dari ROOT folder Laravel.${N}"
  echo -e "${Y}   Contoh: cd ~/projects/laravel-pos && bash self_order_addon/install.sh${N}"
  exit 1
fi

echo -e "${B}=========================================${N}"
echo -e "${B}  INSTALLER SELF-ORDER QR ADDON${N}"
echo -e "${B}=========================================${N}"
echo ""

# Step 1: Copy files
echo -e "${Y}[1/5]${N} Menyalin file addon ke proyek..."

SRC="self_order_addon"

cp -v "$SRC"/database/migrations/*.php         database/migrations/
cp -v "$SRC"/app/Models/*.php                  app/Models/
mkdir -p app/Http/Controllers/SelfOrder
mkdir -p app/Http/Controllers/Kitchen
cp -v "$SRC"/app/Http/Controllers/SelfOrder/*.php  app/Http/Controllers/SelfOrder/
cp -v "$SRC"/app/Http/Controllers/Kitchen/*.php    app/Http/Controllers/Kitchen/
cp -v "$SRC"/app/Http/Controllers/Admin/TableController.php  app/Http/Controllers/Admin/

mkdir -p resources/views/self_order
mkdir -p resources/views/admin/tables
mkdir -p resources/views/admin/kitchen
cp -v "$SRC"/resources/views/self_order/*.blade.php    resources/views/self_order/
cp -v "$SRC"/resources/views/admin/tables/*.blade.php  resources/views/admin/tables/
cp -v "$SRC"/resources/views/admin/kitchen/*.blade.php resources/views/admin/kitchen/

echo -e "${G}   ✓ Semua file berhasil disalin.${N}"
echo ""

# Step 2: Ensure Order model has table/kitchen_status fillable
echo -e "${Y}[2/5]${N} Verifikasi model Order..."
if ! grep -q "table_id" app/Models/Order.php 2>/dev/null; then
  echo -e "${Y}   ⚠ Model Order perlu update manual.${N}"
  echo -e "${Y}     Buka app/Models/Order.php, pastikan \$fillable berisi:${N}"
  echo -e "${Y}     'table_id', 'order_type', 'kitchen_status',${N}"
  echo -e "${Y}     'kitchen_started_at', 'kitchen_ready_at', 'served_at'${N}"
  echo ""
  echo -e "${Y}     Juga tambahkan relasi:${N}"
  echo -e "${Y}     public function table() { return \$this->belongsTo(\\App\\Models\\Table::class); }${N}"
  echo ""
fi

# Step 3: Run migrations
echo -e "${Y}[3/5]${N} Menjalankan migrasi database..."
php artisan migrate --force
echo -e "${G}   ✓ Migrasi selesai.${N}"
echo ""

# Step 4: Clear caches
echo -e "${Y}[4/5]${N} Membersihkan cache..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
echo -e "${G}   ✓ Cache dibersihkan.${N}"
echo ""

# Step 5: Done
echo -e "${Y}[5/5]${N} Instalasi otomatis selesai!"
echo ""
echo -e "${B}=========================================${N}"
echo -e "${B}  LANGKAH MANUAL YANG MASIH DIPERLUKAN${N}"
echo -e "${B}=========================================${N}"
echo ""
echo -e "${Y}1. TAMBAHKAN ROUTES${N}"
echo "   Buka file: routes/web.php"
echo "   Salin isi dari: self_order_addon/routes/ROUTES_SNIPPET.php"
echo "   Ikuti komentar di dalam snippet itu."
echo ""
echo -e "${Y}2. UPDATE MODEL Order${N}"
echo "   Buka: app/Models/Order.php"
echo "   Tambahkan ke \$fillable:"
echo "     'table_id', 'order_type', 'kitchen_status',"
echo "     'kitchen_started_at', 'kitchen_ready_at', 'served_at'"
echo ""
echo "   Tambahkan casts:"
echo "     'kitchen_started_at' => 'datetime',"
echo "     'kitchen_ready_at'   => 'datetime',"
echo "     'served_at'          => 'datetime',"
echo ""
echo "   Tambahkan relasi:"
echo "     public function table() {"
echo "         return \$this->belongsTo(\\App\\Models\\Table::class);"
echo "     }"
echo ""
echo -e "${Y}3. UPDATE SIDEBAR MENU${N}"
echo "   Buka file layout admin Anda (biasanya di):"
echo "     resources/views/layouts/app.blade.php"
echo "     atau resources/views/layouts/partials/sidebar.blade.php"
echo "   Salin isi dari:"
echo "     self_order_addon/resources/views/layouts/partials/_sidebar_menu_patch.blade.php"
echo ""
echo -e "${Y}4. TAMBAHKAN STACK STYLES DI LAYOUT${N}"
echo "   Di <head> layout admin, pastikan ada:"
echo '     @stack('"'"'styles'"'"')'
echo "   Ini dibutuhkan oleh halaman Kitchen Display."
echo ""
echo -e "${Y}5. JALANKAN SERVER${N}"
echo "   php artisan serve --host=0.0.0.0 --port=8000"
echo ""
echo -e "${Y}6. TEST ALUR${N}"
echo "   - Login sebagai admin"
echo "   - Masuk menu 'Meja' → tambah meja baru"
echo "   - Klik ikon QR di meja → cetak atau scan QR dengan HP"
echo "   - Dari HP, pilih menu → kirim pesanan"
echo "   - Login sebagai admin → masuk menu 'Kitchen Display'"
echo "   - Klik tombol 'Mulai Masak' → 'Siap' → 'Sudah Diantar'"
echo ""
echo -e "${G}🎉 Selesai! Baca INSTALL.md untuk panduan lengkap.${N}"
