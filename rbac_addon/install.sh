#!/bin/bash
# =============================================================================
#  RBAC ADDON INSTALLER — User Management + Role-based Access
# =============================================================================

set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel.${N}"
    exit 1
fi

echo -e "${B}========================================${N}"
echo -e "${B}  Installing RBAC Addon${N}"
echo -e "${B}========================================${N}"

SRC="rbac_addon"

# 1. Migrations & Seeder
echo -e "${Y}[1/5]${N} Copy migrations & seeder..."
cp -v "$SRC"/database/migrations/*.php database/migrations/
cp -v "$SRC"/database/seeders/RolesSeeder.php database/seeders/

# 2. Model
echo -e "${Y}[2/5]${N} Copy Role model..."
cp -v "$SRC"/app/Models/Role.php app/Models/

# 3. Middleware
echo -e "${Y}[3/5]${N} Copy middleware..."
cp -v "$SRC"/app/Http/Middleware/CheckRole.php      app/Http/Middleware/
cp -v "$SRC"/app/Http/Middleware/CheckPermission.php app/Http/Middleware/

# 4. Controllers
echo -e "${Y}[4/5]${N} Copy controllers..."
cp -v "$SRC"/app/Http/Controllers/Admin/UserController.php app/Http/Controllers/Admin/

# Backup KitchenController lama
if [ -f "app/Http/Controllers/Kitchen/KitchenController.php" ]; then
    cp app/Http/Controllers/Kitchen/KitchenController.php \
       app/Http/Controllers/Kitchen/KitchenController.php.bak.$(date +%s)
fi
cp -v "$SRC"/app/Http/Controllers/Kitchen/KitchenController.php app/Http/Controllers/Kitchen/

# 5. Views
echo -e "${Y}[5/5]${N} Copy views..."
mkdir -p resources/views/admin/users
cp -v "$SRC"/resources/views/admin/users/*.blade.php resources/views/admin/users/

# Migrations & seeder
echo ""
echo -e "${Y}Running migrations...${N}"
php artisan migrate --force

echo ""
echo -e "${Y}Running RolesSeeder...${N}"
php artisan db:seed --class=RolesSeeder --force

# Cache
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo ""
echo -e "${G}========================================${N}"
echo -e "${G}  ✓ INSTALLASI SELESAI${N}"
echo -e "${G}========================================${N}"
echo ""
echo -e "${Y}LANGKAH MANUAL YANG WAJIB:${N}"
echo ""
echo -e "${B}1. UPDATE app/Models/User.php${N}"
echo "   Lihat file: $SRC/app/Models/_USER_MODEL_PATCH.php"
echo "   Tambah: role_id ke \$fillable, method role(), hasRole(), hasPermission(),"
echo "           isAdmin(), isKasir(), isKitchenStaff(), handledCategoryIds(),"
echo "           defaultRoute()"
echo ""
echo -e "${B}2. REGISTER MIDDLEWARE${N}"
echo "   File: bootstrap/app.php (Laravel 11/12)"
echo "   Di withMiddleware(function (\$middleware) {...}), tambahkan:"
echo ""
echo "     \$middleware->alias(["
echo "         'role'       => \\App\\Http\\Middleware\\CheckRole::class,"
echo "         'permission' => \\App\\Http\\Middleware\\CheckPermission::class,"
echo "     ]);"
echo ""
echo -e "${B}3. TAMBAH ROUTE USERS${N}"
echo "   File: routes/web.php"
echo "   Di dalam group 'admin', tambahkan:"
echo ""
echo "     Route::middleware('role:admin')->group(function () {"
echo "         Route::resource('users', \\App\\Http\\Controllers\\Admin\\UserController::class);"
echo "         Route::post('users/{user}/toggle-active', ["
echo "             \\App\\Http\\Controllers\\Admin\\UserController::class, 'toggleActive'"
echo "         ])->name('users.toggle-active');"
echo "     });"
echo ""
echo -e "${B}4. PROTECT ROUTES YANG ADA${N}"
echo "   Tambahkan middleware 'permission' atau 'role' ke route yang perlu:"
echo ""
echo "   Route::resource('products', ...)->middleware('permission:products.view');"
echo "   Route::resource('orders', ...)->middleware('permission:orders.view');"
echo "   Route::prefix('kitchen')->middleware('permission:kitchen.view')->group(...);"
echo ""
echo -e "${B}5. UPDATE SIDEBAR${N}"
echo "   Lihat: $SRC/resources/views/layouts/_SIDEBAR_PATCH.blade.php"
echo "   Wrap menu dengan @if(auth()->user()->hasPermission('...'))"
echo ""
echo -e "${B}6. LOGIN REDIRECT (OPSIONAL)${N}"
echo "   Lihat: $SRC/app/Http/Controllers/Auth/_LOGIN_REDIRECT_PATCH.php"
echo ""
echo -e "${B}7. RESTART${N}"
echo "   sudo systemctl restart php8.4-fpm"
echo ""
echo -e "${G}🎉 Setelah itu:${N}"
echo "   Login sebagai admin → akses /admin/users → tambah kasir & staff dapur"
