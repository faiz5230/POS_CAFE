#!/bin/bash
# =============================================================================
#  LIST PER CATEGORY ADDON INSTALLER
#  Fitur A: Grouped Products View
#  Fitur B: Category Detail (products per category)
#  Fitur C: Filter kategori di halaman produk
# =============================================================================

set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel.${N}"
    exit 1
fi

echo -e "${B}========================================${N}"
echo -e "${B}  Installing List-Per-Category Addon${N}"
echo -e "${B}========================================${N}"

SRC="list_per_category_addon"

# 1. Copy controllers
echo -e "${Y}[1/4]${N} Copy controllers..."

# Backup CategoryController lama (kalau ada)
if [ -f "app/Http/Controllers/Admin/CategoryController.php" ]; then
    cp app/Http/Controllers/Admin/CategoryController.php \
       app/Http/Controllers/Admin/CategoryController.php.bak.$(date +%s)
    echo -e "${G}   ✓ Backup CategoryController${N}"
fi

cp -v "$SRC"/app/Http/Controllers/Admin/CategoryController.php     app/Http/Controllers/Admin/
cp -v "$SRC"/app/Http/Controllers/Admin/GroupedProductsController.php app/Http/Controllers/Admin/

# 2. Copy views
echo -e "${Y}[2/4]${N} Copy views..."

if [ -f "resources/views/admin/categories/index.blade.php" ]; then
    cp resources/views/admin/categories/index.blade.php \
       resources/views/admin/categories/index.blade.php.bak.$(date +%s)
fi

mkdir -p resources/views/admin/categories
mkdir -p resources/views/products
cp -v "$SRC"/resources/views/admin/categories/*.blade.php resources/views/admin/categories/
cp -v "$SRC"/resources/views/products/grouped.blade.php  resources/views/products/

# 3. Clear cache
echo -e "${Y}[3/4]${N} Clear caches..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# 4. Done
echo -e "${Y}[4/4]${N} Selesai!"
echo ""
echo -e "${G}========================================${N}"
echo -e "${G}  ✓ INSTALLASI SELESAI${N}"
echo -e "${G}========================================${N}"
echo ""
echo -e "${Y}LANGKAH MANUAL:${N}"
echo ""
echo -e "${B}1. TAMBAH ROUTES${N}"
echo "   File: routes/web.php"
echo "   Di dalam group 'admin', tambahkan:"
echo ""
echo "     // Grouped products view"
echo "     Route::get('/products/grouped', ["
echo "         \\App\\Http\\Controllers\\Admin\\GroupedProductsController::class, 'index'"
echo "     ])->name('products.grouped');"
echo ""
echo "     // Category detail (products per category)"
echo "     Route::get('/categories/{category}/products', ["
echo "         \\App\\Http\\Controllers\\Admin\\CategoryController::class, 'products'"
echo "     ])->name('categories.products');"
echo ""
echo "     Route::post('/categories/{category}/move-products', ["
echo "         \\App\\Http\\Controllers\\Admin\\CategoryController::class, 'moveProducts'"
echo "     ])->name('categories.move-products');"
echo ""
echo "   PENTING: Taruh ini SEBELUM Route::resource('categories', ...)"
echo ""
echo -e "${B}2. UPDATE SIDEBAR (OPSIONAL)${N}"
echo "   Tambah menu 'Produk per Kategori' yang link ke route('products.grouped')"
echo ""
echo -e "${B}3. RESTART PHP-FPM${N}"
echo "   sudo systemctl restart php8.4-fpm"
echo ""
echo -e "${G}🎉 Setelah itu, akses:${N}"
echo "   /admin/categories            ← Kelola kategori (dengan summary)"
echo "   /admin/categories/{id}/products ← Detail produk per kategori"
echo "   /admin/products/grouped      ← Overview semua produk per kategori"
