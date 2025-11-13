#!/bin/bash
set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"
    exit 1
fi

echo -e "${B}===============================================${N}"
echo -e "${B}  Stock Validation Addon — Unit Conversion${N}"
echo -e "${B}===============================================${N}"

SRC="inventory_stock_validation_addon"

# Pastikan inventory addon sudah terinstall
if [ ! -f "app/Models/SupplierItem.php" ]; then
    echo -e "${R}❌ Inventory addon belum terinstall. Install inventory_addon dulu.${N}"
    exit 1
fi

# 1. Migration
echo -e "${Y}[1/8]${N} Copy migration..."
cp -v "$SRC"/database/migrations/*.php database/migrations/

# 2. Models
echo -e "${Y}[2/8]${N} Copy models..."
cp -v "$SRC"/app/Models/UnitConversion.php app/Models/
cp -v "$SRC"/app/Models/AppSetting.php app/Models/
cp -v "$SRC"/app/Models/RecipeItem.php app/Models/

# 3. Service
echo -e "${Y}[3/8]${N} Copy StockValidator service..."
mkdir -p app/Services
cp -v "$SRC"/app/Services/StockValidator.php app/Services/

# 4. Exception
echo -e "${Y}[4/8]${N} Copy exception..."
mkdir -p app/Exceptions
cp -v "$SRC"/app/Exceptions/InsufficientStockException.php app/Exceptions/

# 5. Observer (replace yang lama)
echo -e "${Y}[5/8]${N} Replace OrderItemObserver..."
cp -v "$SRC"/app/Observers/OrderItemObserver.php app/Observers/

# 6. Controllers
echo -e "${Y}[6/8]${N} Copy controllers..."
cp -v "$SRC"/app/Http/Controllers/Admin/SettingsController.php app/Http/Controllers/Admin/
cp -v "$SRC"/app/Http/Controllers/Admin/RecipeController.php app/Http/Controllers/Admin/

# 7. Views
echo -e "${Y}[7/8]${N} Copy views..."
mkdir -p resources/views/admin/settings
cp -v "$SRC"/resources/views/admin/settings/index.blade.php resources/views/admin/settings/
cp -v "$SRC"/resources/views/admin/recipes/edit.blade.php resources/views/admin/recipes/
cp -v "$SRC"/resources/views/admin/stock/dashboard.blade.php resources/views/admin/stock/

# 8. Patch routes & sidebar
echo -e "${Y}[8/8]${N} Patch routes & sidebar..."

python3 <<'PYEOF'
import re

# ==== ROUTES ====
with open('routes/web.php', 'r') as f:
    content = f.read()

if 'admin.settings' not in content:
    new_routes = '''
        // Settings (admin only)
        Route::prefix('settings')->name('admin.settings.')
            ->middleware('role:admin')->group(function () {
                Route::get('/',  [\\App\\Http\\Controllers\\Admin\\SettingsController::class, 'index'])->name('index');
                Route::patch('/', [\\App\\Http\\Controllers\\Admin\\SettingsController::class, 'update'])->name('update');
            });
'''
    pattern = re.compile(r"(Route::prefix\('admin'\)->middleware\(\['auth',\s*'locale'\]\)->group\(function[^{]*\{)", re.DOTALL)
    match = pattern.search(content)
    if match:
        content = content[:match.end()] + new_routes + content[match.end():]
        with open('routes/web.php', 'w') as f:
            f.write(content)
        print("  ✓ Routes settings ditambahkan")
else:
    print("  ⚠️  Routes settings sudah ada")
PYEOF

python3 <<'PYEOF'
sidebar = "resources/views/layouts/partials/sidebar.blade.php"
with open(sidebar, 'r') as f:
    content = f.read()

if 'admin.settings.index' not in content:
    new_menu = '''
        @if(auth()->user()?->isAdmin())
            <li class="nav-item">
                <a href="{{ route('admin.settings.index') }}"
                   class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-cog"></i>
                    <p>Pengaturan</p>
                </a>
            </li>
        @endif
'''
    idx = content.rfind('</ul>')
    if idx > 0:
        content = content[:idx] + new_menu + "        " + content[idx:]
        with open(sidebar, 'w') as f:
            f.write(content)
        print("  ✓ Sidebar Pengaturan ditambahkan")
else:
    print("  ⚠️  Menu Pengaturan sudah ada")
PYEOF

# Run migration
echo ""
echo -e "${Y}Running migration...${N}"
php artisan migrate --force

# Clear cache
sudo rm -f storage/framework/views/*.php
composer dump-autoload
php artisan optimize:clear
sudo systemctl restart php8.4-fpm 2>/dev/null || true

echo ""
echo -e "${G}===============================================${N}"
echo -e "${G}  ✅ STOCK VALIDATION ADDON SELESAI${N}"
echo -e "${G}===============================================${N}"
echo ""
echo -e "${R}⚠️  STEP MANUAL WAJIB:${N}"
echo ""
echo -e "${Y}Anda HARUS edit SelfOrderController (atau controller checkout) untuk inject validasi stok.${N}"
echo -e "${Y}Lihat panduan lengkap di: $SRC/_PATCH_INSTRUCTIONS.php${N}"
echo ""
echo -e "${B}TEST URL:${N}"
echo "  /admin/settings              — Toggle strict mode"
echo "  /admin/stock/dashboard       — Dashboard dengan banner mode"
echo "  /admin/recipes/{id}/edit     — Edit recipe dengan unit conversion"
echo ""
