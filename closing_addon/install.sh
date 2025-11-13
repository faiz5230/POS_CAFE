#!/bin/bash
set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"
    exit 1
fi

echo -e "${B}=========================================${N}"
echo -e "${B}  Daily Closing Addon Installer${N}"
echo -e "${B}=========================================${N}"

SRC="closing_addon"

# 1. Migration
echo -e "${Y}[1/6]${N} Copy migration..."
cp -v "$SRC"/database/migrations/*.php database/migrations/

# 2. Model
echo -e "${Y}[2/6]${N} Copy DailyClosing model..."
cp -v "$SRC"/app/Models/DailyClosing.php app/Models/

# 3. Controller
echo -e "${Y}[3/6]${N} Copy ClosingController..."
cp -v "$SRC"/app/Http/Controllers/Admin/ClosingController.php app/Http/Controllers/Admin/

# 4. Views
echo -e "${Y}[4/6]${N} Copy views..."
mkdir -p resources/views/admin/closing
cp -v "$SRC"/resources/views/admin/closing/*.blade.php resources/views/admin/closing/

# 5. Add permissions ke role
echo -e "${Y}[5/6]${N} Add permissions ke roles..."

php artisan tinker --execute="
\$kasir = App\Models\Role::where('name', 'kasir')->first();
if (\$kasir) {
    \$perms = \$kasir->permissions ?? [];
    if (!in_array('closing.create', \$perms)) {
        \$perms[] = 'closing.create';
        \$kasir->update(['permissions' => array_unique(\$perms)]);
        echo '✓ Permission closing.create ditambahkan ke Kasir' . PHP_EOL;
    }
}
\$admin = App\Models\Role::where('name', 'admin')->first();
if (\$admin) {
    \$perms = \$admin->permissions ?? [];
    \$perms = array_unique(array_merge(\$perms, ['closing.create', 'closing.approve']));
    \$admin->update(['permissions' => \$perms]);
    echo '✓ Permission closing.* ditambahkan ke Admin' . PHP_EOL;
}
"

# 6. Auto-patch routes & sidebar
echo -e "${Y}[6/6]${N} Patch routes & sidebar..."

# Routes
python3 <<'PYEOF'
import re

with open('routes/web.php', 'r') as f:
    content = f.read()

if 'admin.closing' in content:
    print("  ⚠️  Routes admin.closing sudah ada")
else:
    new_routes = '''
        // Daily Closing Routes
        Route::prefix('closing')->name('admin.closing.')
            ->middleware('permission:closing.create')
            ->group(function () {
                Route::get('/',                [\\App\\Http\\Controllers\\Admin\\ClosingController::class, 'index'])->name('index');
                Route::get('/create',          [\\App\\Http\\Controllers\\Admin\\ClosingController::class, 'create'])->name('create');
                Route::post('/',               [\\App\\Http\\Controllers\\Admin\\ClosingController::class, 'store'])->name('store');
                Route::get('/{closing}',       [\\App\\Http\\Controllers\\Admin\\ClosingController::class, 'show'])->name('show');
                Route::post('/{closing}/approve', [\\App\\Http\\Controllers\\Admin\\ClosingController::class, 'approve'])->name('approve');
                Route::post('/{closing}/reject',  [\\App\\Http\\Controllers\\Admin\\ClosingController::class, 'reject'])->name('reject');
            });
'''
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
        print("  ✓ Routes admin.closing ditambahkan")
    else:
        print("  ⚠️  Group admin tidak ditemukan, edit manual")
PYEOF

# Sidebar
python3 <<'PYEOF'
import re

sidebar = "resources/views/layouts/partials/sidebar.blade.php"
with open(sidebar, 'r') as f:
    content = f.read()

if 'admin.closing' in content:
    print("  ⚠️  Menu Closing sudah ada di sidebar")
else:
    new_menu = '''
        @if(auth()->user()?->hasPermission('closing.create'))
        <li class="nav-item">
            <a href="{{ route('admin.closing.index') }}"
               class="nav-link {{ request()->routeIs('admin.closing.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-cash-register"></i>
                <p>
                    Closing Harian
                    @if(auth()->user()->isAdmin())
                        @php
                            $pendingClosings = \\App\\Models\\DailyClosing::where('status', 'pending')->count();
                        @endphp
                        @if($pendingClosings > 0)
                            <span class="badge badge-warning right">{{ $pendingClosings }}</span>
                        @endif
                    @endif
                </p>
            </a>
        </li>
        @endif
'''
    
    # Inject sebelum </ul> terakhir
    idx = content.rfind('</ul>')
    if idx > 0:
        content = content[:idx] + new_menu + "        " + content[idx:]
        with open(sidebar, 'w') as f:
            f.write(content)
        print("  ✓ Menu Closing Harian ditambahkan ke sidebar")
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
echo -e "${G}=========================================${N}"
echo -e "${G}  ✅ INSTALLASI SELESAI${N}"
echo -e "${G}=========================================${N}"
echo ""
echo -e "${Y}TEST:${N}"
echo "  1. Login kasir → menu 'Closing Harian'"
echo "  2. Klik 'Submit Closing Sekarang'"
echo "  3. Hitung cash, isi nominal, submit"
echo "  4. Logout, login admin → menu 'Closing Harian' (badge angka pending)"
echo "  5. Klik closing yang pending → review → Approve / Reject"
echo ""
echo -e "${B}URL Manual:${N} /admin/closing"
