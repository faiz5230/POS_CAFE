#!/bin/bash
# =============================================================================
#  CATEGORIES ADDON INSTALLER
#  Untuk Laravel-POS + Self-Order addon
# =============================================================================

set -e

R='\033[0;31m'
G='\033[0;32m'
Y='\033[1;33m'
B='\033[0;34m'
N='\033[0m'

# Pastikan di root Laravel
if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel.${N}"
    echo -e "${Y}   cd ~/projects/laravel-pos && bash categories_addon/install.sh${N}"
    exit 1
fi

echo -e "${B}========================================${N}"
echo -e "${B}  Installing Categories Addon${N}"
echo -e "${B}========================================${N}"

SRC="categories_addon"

# 1. Copy migrations
echo -e "${Y}[1/6]${N} Copy migrations..."
cp -v "$SRC"/database/migrations/*.php database/migrations/

# 2. Copy model
echo -e "${Y}[2/6]${N} Copy Category model..."
cp -v "$SRC"/app/Models/Category.php app/Models/

# 3. Copy controllers
echo -e "${Y}[3/6]${N} Copy Category controller + update SelfOrder controller..."
cp -v "$SRC"/app/Http/Controllers/Admin/CategoryController.php app/Http/Controllers/Admin/

# Backup SelfOrderController lama
if [ -f "app/Http/Controllers/SelfOrder/SelfOrderController.php" ]; then
    cp app/Http/Controllers/SelfOrder/SelfOrderController.php \
       app/Http/Controllers/SelfOrder/SelfOrderController.php.bak.$(date +%s)
    echo -e "${G}   ✓ SelfOrderController lama di-backup${N}"
fi
cp -v "$SRC"/app/Http/Controllers/SelfOrder/SelfOrderController.php app/Http/Controllers/SelfOrder/

# 4. Copy views
echo -e "${Y}[4/6]${N} Copy views..."
mkdir -p resources/views/admin/categories
cp -v "$SRC"/resources/views/admin/categories/*.blade.php resources/views/admin/categories/

# Backup menu view lama
if [ -f "resources/views/self_order/menu.blade.php" ]; then
    cp resources/views/self_order/menu.blade.php \
       resources/views/self_order/menu.blade.php.bak.$(date +%s)
fi
cp -v "$SRC"/resources/views/self_order/menu.blade.php resources/views/self_order/

# 5. Run migrations
echo -e "${Y}[5/6]${N} Jalankan migrations..."
php artisan migrate --force

# 6. Clear caches
echo -e "${Y}[6/6]${N} Clear caches..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

echo ""
echo -e "${G}=========================================${N}"
echo -e "${G}  ✓ INSTALL SELESAI${N}"
echo -e "${G}=========================================${N}"
echo ""
echo -e "${Y}LANGKAH MANUAL BERIKUTNYA:${N}"
echo ""
echo -e "${B}1. UPDATE MODEL Product${N}"
echo "   File: app/Models/Product.php"
echo "   Tambah di \$fillable:"
echo "     'category_id',"
echo ""
echo "   Tambah relasi:"
echo "     public function category()"
echo "     {"
echo "         return \$this->belongsTo(\\App\\Models\\Category::class);"
echo "     }"
echo ""
echo -e "${B}2. TAMBAH ROUTE KATEGORI${N}"
echo "   File: routes/web.php"
echo "   Di dalam group 'admin', tambahkan:"
echo ""
echo "     Route::resource('categories', \\App\\Http\\Controllers\\Admin\\CategoryController::class);"
echo ""
echo -e "${B}3. TAMBAH MENU KATEGORI DI SIDEBAR${N}"
echo "   File layout admin (biasanya resources/views/layouts/app.blade.php)"
echo "   Tambahkan menu:"
echo ""
echo '     <li class="nav-item">'
echo '       <a href="{{ route(\"categories.index\") }}" class="nav-link">'
echo '         <i class="nav-icon fas fa-tags"></i>'
echo '         <p>Kategori</p>'
echo '       </a>'
echo '     </li>'
echo ""
echo -e "${B}4. UPDATE FORM PRODUK (OPSIONAL)${N}"
echo "   File: resources/views/products/create.blade.php"
echo "          resources/views/products/edit.blade.php"
echo "   Tambahkan field Category dropdown (lihat README)"
echo ""
echo -e "${B}5. RESTART PHP-FPM${N}"
echo "   sudo systemctl restart php8.4-fpm"
echo ""
echo -e "${G}🎉 Setelah itu akses /admin/categories untuk kelola kategori${N}"
echo -e "${G}   dan scan QR meja untuk lihat menu customer yang sudah berkategori${N}"
