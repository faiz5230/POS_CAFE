#!/bin/bash
set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"; exit 1; fi

echo -e "${B}=========================================${N}"
echo -e "${B}  Inventory Addon — Full Installer${N}"
echo -e "${B}=========================================${N}"

SRC="inventory_addon"

# 1. MIGRATIONS (drop & rebuild)
echo -e "${Y}[1/8]${N} Copy migrations..."
cp -v "$SRC"/database/migrations/*.php database/migrations/

# 2. SEEDER
echo -e "${Y}[2/8]${N} Copy seeder..."
cp -v "$SRC"/database/seeders/InventorySeeder.php database/seeders/

# 3. MODELS (skip _PRODUCT_PATCH.php — itu reference, bukan file untuk dicopy)
echo -e "${Y}[3/8]${N} Copy models..."
for f in "$SRC"/app/Models/*.php; do
    base=$(basename "$f")
    if [ "$base" != "_PRODUCT_PATCH.php" ]; then
        cp -v "$f" app/Models/
    fi
done

# 4. CONTROLLERS
echo -e "${Y}[4/8]${N} Copy controllers..."
cp -v "$SRC"/app/Http/Controllers/Admin/*.php app/Http/Controllers/Admin/

# Backup PurchaseController lama (kalau ada)
if [ -f "app/Http/Controllers/Admin/PurchaseController.php.bak" ]; then
    rm -f app/Http/Controllers/Admin/PurchaseController.php.bak
fi

# 5. OBSERVER
echo -e "${Y}[5/8]${N} Copy observer..."
mkdir -p app/Observers
cp -v "$SRC"/app/Observers/OrderItemObserver.php app/Observers/

# 6. VIEWS
echo -e "${Y}[6/8]${N} Copy views..."
mkdir -p resources/views/admin/{supplier-categories,supplier-items,purchases,stock,recipes}
cp -rv "$SRC"/resources/views/admin/supplier-categories/* resources/views/admin/supplier-categories/ 2>/dev/null
cp -rv "$SRC"/resources/views/admin/supplier-items/*      resources/views/admin/supplier-items/
cp -rv "$SRC"/resources/views/admin/purchases/*           resources/views/admin/purchases/
cp -rv "$SRC"/resources/views/admin/stock/*               resources/views/admin/stock/
cp -rv "$SRC"/resources/views/admin/recipes/*             resources/views/admin/recipes/

# 7. AUTO-PATCH ROUTES
echo -e "${Y}[7/8]${N} Patch routes/web.php..."

python3 <<'PYEOF'
import re

with open('routes/web.php', 'r') as f:
    content = f.read()

if 'admin.supplier-items' in content:
    print("  ⚠️  Inventory routes sudah ada")
else:
    new_routes = '''
        // === INVENTORY ADDON ===
        // Supplier Categories (admin only)
        Route::prefix('supplier-categories')->name('admin.supplier-categories.')
            ->middleware('role:admin')->group(function () {
                Route::get('/',                     [\\App\\Http\\Controllers\\Admin\\SupplierCategoryController::class, 'index'])->name('index');
                Route::post('/',                    [\\App\\Http\\Controllers\\Admin\\SupplierCategoryController::class, 'storeCategory'])->name('store-cat');
                Route::put('/{category}',           [\\App\\Http\\Controllers\\Admin\\SupplierCategoryController::class, 'updateCategory'])->name('update-cat');
                Route::delete('/{category}',        [\\App\\Http\\Controllers\\Admin\\SupplierCategoryController::class, 'deleteCategory'])->name('destroy-cat');
                Route::post('/{category}/sub',      [\\App\\Http\\Controllers\\Admin\\SupplierCategoryController::class, 'storeSubcategory'])->name('store-sub');
                Route::delete('/sub/{subcategory}', [\\App\\Http\\Controllers\\Admin\\SupplierCategoryController::class, 'deleteSubcategory'])->name('destroy-sub');
            });

        // Supplier Items
        Route::resource('supplier-items', \\App\\Http\\Controllers\\Admin\\SupplierItemController::class)
            ->names('admin.supplier-items')
            ->middleware('permission:inventory.manage');
        Route::get('supplier-items-subcategories', [\\App\\Http\\Controllers\\Admin\\SupplierItemController::class, 'getSubcategories'])
            ->name('admin.supplier-items.subcategories');

        // Purchases (rewrite)
        Route::prefix('purchases')->name('admin.purchases.')
            ->middleware('permission:purchases.manage')->group(function () {
                Route::get('/',           [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'index'])->name('index');
                Route::get('/create',     [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'create'])->name('create');
                Route::post('/',          [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'store'])->name('store');
                Route::get('/{purchase}', [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'show'])->name('show');
                Route::post('/{purchase}/approve', [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'approve'])->name('approve');
                Route::post('/{purchase}/reject',  [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'reject'])->name('reject');
                Route::delete('/{purchase}',       [\\App\\Http\\Controllers\\Admin\\PurchaseController::class, 'destroy'])->name('destroy');
            });

        // Stock Management
        Route::prefix('stock')->name('admin.stock.')
            ->middleware('permission:inventory.view')->group(function () {
                Route::get('/',                  [\\App\\Http\\Controllers\\Admin\\StockController::class, 'index'])->name('index');
                Route::get('/dashboard',         [\\App\\Http\\Controllers\\Admin\\StockController::class, 'dashboard'])->name('dashboard');
                Route::get('/{item}/history',    [\\App\\Http\\Controllers\\Admin\\StockController::class, 'history'])->name('history');
                Route::get('/{item}/adjust',     [\\App\\Http\\Controllers\\Admin\\StockController::class, 'adjustForm'])->name('adjust-form');
                Route::post('/{item}/adjust',    [\\App\\Http\\Controllers\\Admin\\StockController::class, 'adjustSave'])->name('adjust-save');
            });

        // Recipes
        Route::prefix('recipes')->name('admin.recipes.')
            ->middleware('permission:recipes.manage')->group(function () {
                Route::get('/',               [\\App\\Http\\Controllers\\Admin\\RecipeController::class, 'index'])->name('index');
                Route::get('/{product}/edit', [\\App\\Http\\Controllers\\Admin\\RecipeController::class, 'edit'])->name('edit');
                Route::put('/{product}',      [\\App\\Http\\Controllers\\Admin\\RecipeController::class, 'update'])->name('update');
            });
'''
    pattern = re.compile(r"(Route::prefix\('admin'\)->middleware\(\['auth',\s*'locale'\]\)->group\(function[^{]*\{)", re.DOTALL)
    match = pattern.search(content)
    if match:
        content = content[:match.end()] + new_routes + content[match.end():]
        with open('routes/web.php', 'w') as f:
            f.write(content)
        print("  ✓ Routes inventory ditambahkan")
PYEOF

# 8. AUTO-PATCH SIDEBAR
echo -e "${Y}[8/8]${N} Patch sidebar..."

python3 <<'PYEOF'
sidebar = "resources/views/layouts/partials/sidebar.blade.php"
with open(sidebar, 'r') as f:
    content = f.read()

if 'admin.supplier-items' in content:
    print("  ⚠️  Menu Inventory sudah ada")
else:
    new_menu = '''
        @if(auth()->user()?->hasPermission('inventory.view'))
            <li class="nav-header">INVENTORY</li>
            <li class="nav-item">
                <a href="{{ route('admin.stock.dashboard') }}" class="nav-link">
                    <i class="nav-icon fas fa-boxes"></i> <p>Dashboard Stok</p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.stock.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-warehouse"></i> <p>Stok Bahan</p>
                </a>
            </li>
        @endif
        @if(auth()->user()?->hasPermission('inventory.manage'))
            <li class="nav-item">
                <a href="{{ route('admin.supplier-items.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-list"></i> <p>Master Item</p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.supplier-categories.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-tags"></i> <p>Kategori Item</p>
                </a>
            </li>
        @endif
        @if(auth()->user()?->hasPermission('recipes.manage'))
            <li class="nav-item">
                <a href="{{ route('admin.recipes.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-receipt"></i> <p>Recipe Produk</p>
                </a>
            </li>
        @endif
'''
    idx = content.rfind('</ul>')
    if idx > 0:
        content = content[:idx] + new_menu + "        " + content[idx:]
        with open(sidebar, 'w') as f:
            f.write(content)
        print("  ✓ Sidebar Inventory ditambahkan")
PYEOF

# Add permissions
echo ""
echo "Adding permissions..."
php artisan tinker --execute="
\$admin = App\Models\Role::where('name', 'admin')->first();
if (\$admin) {
    \$perms = array_unique(array_merge(\$admin->permissions ?? [], [
        'inventory.view', 'inventory.manage', 'inventory.adjust',
        'purchases.manage', 'purchases.approve', 'recipes.manage',
    ]));
    \$admin->update(['permissions' => \$perms]);
    echo '✓ Admin permissions updated' . PHP_EOL;
}
\$staff = App\Models\Role::where('name', 'staff_admin')->first();
if (\$staff) {
    \$perms = array_unique(array_merge(\$staff->permissions ?? [], [
        'inventory.view', 'inventory.manage', 'inventory.adjust',
        'purchases.manage', 'recipes.manage',
    ]));
    \$staff->update(['permissions' => \$perms]);
    echo '✓ Staff Admin permissions updated' . PHP_EOL;
}
\$kasir = App\Models\Role::where('name', 'kasir')->first();
if (\$kasir) {
    \$perms = array_unique(array_merge(\$kasir->permissions ?? [], ['inventory.view']));
    \$kasir->update(['permissions' => \$perms]);
    echo '✓ Kasir bisa view inventory' . PHP_EOL;
}
"

# Migration
echo ""
echo -e "${Y}Run migrations...${N}"
php artisan migrate --force

# Seed
echo ""
echo -e "${Y}Run seeder (default categories + sample items)...${N}"
php artisan db:seed --class=InventorySeeder --force

# Storage link (untuk invoice images)
php artisan storage:link 2>/dev/null || true

# Clear cache
sudo rm -f storage/framework/views/*.php
composer dump-autoload
php artisan optimize:clear
sudo systemctl restart php8.4-fpm 2>/dev/null || true

echo ""
echo -e "${G}=========================================${N}"
echo -e "${G}  ✅ INSTALLASI INVENTORY ADDON SELESAI${N}"
echo -e "${G}=========================================${N}"
echo ""
echo -e "${Y}LANGKAH MANUAL YANG WAJIB:${N}"
echo ""
echo -e "${B}1. Update app/Models/Product.php${N}"
echo "   Tambahkan method: "
echo "     public function recipeItems() {"
echo "         return \$this->hasMany(\\App\\Models\\RecipeItem::class);"
echo "     }"
echo ""
echo -e "${B}2. Register Observer di app/Providers/AppServiceProvider.php${N}"
echo "   Di method boot():"
echo "     \\App\\Models\\OrderItem::observe(\\App\\Observers\\OrderItemObserver::class);"
echo ""
echo -e "${Y}TEST URL:${N}"
echo "  /admin/stock/dashboard       — Dashboard stok"
echo "  /admin/supplier-items        — Master item"
echo "  /admin/supplier-categories   — Kelola kategori"  
echo "  /admin/purchases             — Pembelian"
echo "  /admin/recipes               — Recipe produk"
echo ""
echo -e "${G}🎉 Sample data: 13 sub-kategori + 30+ items default sudah dibuat${N}"
