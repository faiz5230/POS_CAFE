#!/bin/bash
# =============================================================================
#  Payment Clear Addon Installer
# =============================================================================

set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"
    exit 1
fi

echo -e "${B}=========================================${N}"
echo -e "${B}  Payment Clear Addon Installer${N}"
echo -e "${B}=========================================${N}"

SRC="payment_clear"

# 1. MIGRATIONS
echo -e "${Y}[1/6]${N} Copy migration..."
cp -v "$SRC"/database/migrations/*.php database/migrations/

# 2. CONTROLLER
echo -e "${Y}[2/6]${N} Copy ActiveTableController..."
cp -v "$SRC"/app/Http/Controllers/Admin/ActiveTableController.php \
      app/Http/Controllers/Admin/

# 3. VIEWS
echo -e "${Y}[3/6]${N} Copy views..."
mkdir -p resources/views/admin/tables
cp -v "$SRC"/resources/views/admin/tables/*.blade.php \
      resources/views/admin/tables/

# 4. AUTO-PATCH SelfOrderController — filter unpaid only
echo -e "${Y}[4/6]${N} Patch SelfOrderController (filter unpaid only)..."

CONTROLLER="app/Http/Controllers/SelfOrder/SelfOrderController.php"
cp "$CONTROLLER" "${CONTROLLER}.bak.$(date +%s)"

python3 <<'PYEOF'
import re

controller = "app/Http/Controllers/SelfOrder/SelfOrderController.php"
with open(controller, 'r') as f:
    content = f.read()

# Patch trackTable: tambahkan whereNull('paid_at') 
# Cari method trackTable dan inject filter sebelum whereDate('created_at', today())
if "whereNull('paid_at')" in content:
    print("  ⚠️  Filter paid_at sudah ada di trackTable")
else:
    # Pattern: method trackTable... ->where('order_type', 'self_order')
    pattern = re.compile(
        r"(public function trackTable.*?->where\('order_type',\s*'self_order'\))",
        re.DOTALL
    )
    if pattern.search(content):
        content = pattern.sub(
            r"\1\n            ->whereNull('paid_at')",
            content
        )
        with open(controller, 'w') as f:
            f.write(content)
        print("  ✓ trackTable di-patch (filter unpaid only)")
    else:
        print("  ⚠️  Method trackTable tidak ditemukan")
PYEOF

# 5. AUTO-PATCH MENU VIEW — filter banner unpaid only
echo -e "${Y}[5/6]${N} Patch menu view (banner filter)..."

MENU="resources/views/self_order/menu.blade.php"
cp "$MENU" "${MENU}.bak.$(date +%s)"

python3 <<'PYEOF'
import re

menu = "resources/views/self_order/menu.blade.php"
with open(menu, 'r') as f:
    content = f.read()

# Replace $hasActiveOrders query — tambah whereNull('paid_at')
old_query = re.compile(
    r"(\$hasActiveOrders\s*=\s*\\App\\Models\\Order::where\('table_id'[^;]+->where\('order_type',\s*'self_order'\))",
    re.DOTALL
)

if "whereNull('paid_at')" in content and "hasActiveOrders" in content:
    print("  ⚠️  Banner sudah filter unpaid")
elif old_query.search(content):
    content = old_query.sub(
        r"\1\n        ->whereNull('paid_at')",
        content
    )
    with open(menu, 'w') as f:
        f.write(content)
    print("  ✓ Menu banner di-patch (unpaid filter)")
else:
    print("  ⚠️  Pattern $hasActiveOrders tidak ketemu di menu")
PYEOF

# 6. AUTO-PATCH ROUTES & SIDEBAR
echo -e "${Y}[6/6]${N} Patch routes & sidebar..."

# Routes
python3 <<'PYEOF'
import re

with open('routes/web.php', 'r') as f:
    content = f.read()

if 'admin.tables.active' in content:
    print("  ⚠️  Routes admin.tables.active sudah ada")
else:
    new_routes = '''
        // Active Tables — kasir untuk handle pembayaran
        Route::prefix('tables/active')->name('admin.tables.active.')
            ->middleware('permission:orders.process_payment')
            ->group(function () {
                Route::get('/', [\\App\\Http\\Controllers\\Admin\\ActiveTableController::class, 'index'])->name('index');
                Route::get('/{table}', [\\App\\Http\\Controllers\\Admin\\ActiveTableController::class, 'show'])->name('show');
                Route::post('/{table}/pay', [\\App\\Http\\Controllers\\Admin\\ActiveTableController::class, 'processPayment'])->name('pay');
            });
'''
    # Inject di dalam group admin
    pattern = re.compile(
        r"(Route::prefix\('admin'\)->middleware\(\['auth',\s*'locale'\]\)->group\(function[^{]*\{)",
        re.DOTALL
    )
    match = pattern.search(content)
    if match:
        insert_pos = match.end()
        content = content[:insert_pos] + new_routes + content[insert_pos:]
        with open('routes/web.php', 'w') as f:
            f.write(content)
        print("  ✓ Routes admin.tables.active ditambahkan")
    else:
        print("  ⚠️  Group admin tidak ditemukan, edit manual")
PYEOF

# Sidebar — inject menu Meja Aktif setelah Order List
python3 <<'PYEOF'
import re

sidebar = "resources/views/layouts/partials/sidebar.blade.php"
with open(sidebar, 'r') as f:
    content = f.read()

if 'admin.tables.active' in content:
    print("  ⚠️  Menu Meja Aktif sudah ada di sidebar")
else:
    new_menu = '''
        @if(auth()->user()?->hasPermission('orders.process_payment'))
        <li class="nav-item">
            <a href="{{ route('admin.tables.active.index') }}"
               class="nav-link {{ request()->routeIs('admin.tables.active.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-chair"></i>
                <p>
                    Meja Aktif
                    @php
                        $activeTableCount = \\App\\Models\\Order::where('order_type', 'self_order')
                            ->whereNull('paid_at')
                            ->whereDate('created_at', today())
                            ->distinct('table_id')
                            ->count('table_id');
                    @endphp
                    @if($activeTableCount > 0)
                        <span class="badge badge-warning right">{{ $activeTableCount }}</span>
                    @endif
                </p>
            </a>
        </li>
        @endif
'''
    
    # Inject setelah menu Orders/Order List
    pattern = re.compile(
        r"(<li class=\"nav-item\">\s*<a href=\"\{\{\s*route\('orders\.index'\)[^}]*\}\}\".*?</li>)",
        re.DOTALL
    )
    match = pattern.search(content)
    if match:
        insert_pos = match.end()
        content = content[:insert_pos] + "\n" + new_menu + content[insert_pos:]
        with open(sidebar, 'w') as f:
            f.write(content)
        print("  ✓ Menu Meja Aktif ditambahkan ke sidebar")
    else:
        print("  ⚠️  Tidak ketemu menu Orders, edit sidebar manual")
PYEOF

# Run migration
echo ""
echo -e "${Y}Running migration...${N}"
php artisan migrate --force

# Clear cache
sudo rm -f storage/framework/views/*.php
php artisan optimize:clear
sudo systemctl restart php8.4-fpm 2>/dev/null || true

echo ""
echo -e "${G}=========================================${N}"
echo -e "${G}  ✅ INSTALLASI SELESAI${N}"
echo -e "${G}=========================================${N}"
echo ""
echo -e "${Y}TEST:${N}"
echo "  1. Customer scan QR meja, pesan, submit"
echo "  2. Login kasir → menu 'Meja Aktif' (di Sales section)"
echo "  3. Klik meja → lihat detail order + form pembayaran"
echo "  4. Pilih metode bayar (cash/qris/dll), klik Selesaikan"
echo "  5. Refresh tracking customer (HP) → sekarang KOSONG ✓"
echo "  6. Banner 'Lihat Status' di menu juga hilang ✓"
echo ""
echo -e "${B}URL Manual:${N}"
echo "  /admin/tables/active"
