#!/bin/bash
# =============================================================================
#  Table Tracking Installer
# =============================================================================

set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"
    exit 1
fi

echo -e "${B}=========================================${N}"
echo -e "${B}  Table Tracking Installer${N}"
echo -e "${B}=========================================${N}"

SRC="table_tracking"

# 1. COPY VIEW
echo -e "${Y}[1/4]${N} Copy view track-table..."
cp -v "$SRC"/resources/views/self_order/track-table.blade.php \
      resources/views/self_order/

# 2. AUTO-PATCH SelfOrderController — tambah method trackTable & trackTableData
echo -e "${Y}[2/4]${N} Auto-patch SelfOrderController..."

CONTROLLER="app/Http/Controllers/SelfOrder/SelfOrderController.php"

if grep -q "trackTable" "$CONTROLLER"; then
    echo "  ⚠️  Method trackTable() sudah ada"
else
    cp "$CONTROLLER" "${CONTROLLER}.bak.$(date +%s)"

    python3 <<'PYEOF'
import re

controller = "app/Http/Controllers/SelfOrder/SelfOrderController.php"
with open(controller, 'r') as f:
    content = f.read()

new_methods = '''
    /**
     * Halaman tracking PER MEJA — tampilkan semua pesanan aktif di meja ini.
     */
    public function trackTable($qr_token)
    {
        $table = \\App\\Models\\Table::where('qr_token', $qr_token)
            ->where('is_active', true)
            ->firstOrFail();

        $orders = \\App\\Models\\Order::with(['items.product.category'])
            ->where('table_id', $table->id)
            ->where('order_type', 'self_order')
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->get();

        // Filter: tampilkan order yang belum served, atau served < 30 menit lalu
        $activeOrders = $orders->filter(function ($order) {
            $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
            if ($items->isEmpty()) return false;

            $allServed = $items->every(fn($i) => $i->kitchen_status === 'served');
            if (!$allServed) return true;

            $lastServed = $items->max('served_at');
            return $lastServed && \\Carbon\\Carbon::parse($lastServed)->gt(now()->subMinutes(30));
        });

        return view('self_order.track-table', compact('table', 'qr_token', 'activeOrders'));
    }

    /**
     * JSON data untuk auto-refresh tracking page.
     */
    public function trackTableData($qr_token)
    {
        $table = \\App\\Models\\Table::where('qr_token', $qr_token)->firstOrFail();

        $orders = \\App\\Models\\Order::with(['items.product.category'])
            ->where('table_id', $table->id)
            ->where('order_type', 'self_order')
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'count'      => $orders->count(),
            'updated_at' => now()->format('H:i:s'),
        ]);
    }
'''

# Inject sebelum closing brace class terakhir
lines = content.rstrip().split('\n')
for i in range(len(lines) - 1, -1, -1):
    if lines[i].strip() == '}':
        lines.insert(i, new_methods)
        break

with open(controller, 'w') as f:
    f.write('\n'.join(lines) + '\n')

print("  ✓ Methods trackTable() & trackTableData() ditambahkan")
PYEOF
fi

# 3. AUTO-PATCH ROUTES
echo -e "${Y}[3/4]${N} Auto-patch routes/web.php..."

if grep -q "self_order.tracking" routes/web.php; then
    echo "  ⚠️  Route tracking sudah ada"
else
    cp routes/web.php routes/web.php.bak.$(date +%s)

    python3 <<'PYEOF'
import re

with open('routes/web.php', 'r') as f:
    content = f.read()

# Cari group self_order — inject route SEBELUM closing }); group
pattern = re.compile(
    r"(Route::prefix\('order/\{qr_token\}'\)->name\('self_order\.'\)->group\(function[^{]*\{)(.*?)(\}\);)",
    re.DOTALL
)

match = pattern.search(content)
if match:
    new_routes = '''
    Route::get('/tracking', [SelfOrderController::class, 'trackTable'])->name('tracking');
    Route::get('/tracking/data', [SelfOrderController::class, 'trackTableData'])->name('tracking.data');
'''
    insert_pos = match.start(3)
    content = content[:insert_pos] + new_routes + content[insert_pos:]

    with open('routes/web.php', 'w') as f:
        f.write(content)
    print("  ✓ Route tracking & tracking.data ditambahkan")
else:
    print("  ❌ Group self_order tidak ditemukan")
    print("     Edit manual sesuai _ROUTES_PATCH.blade.php")
PYEOF
fi

# 4. AUTO-PATCH MENU VIEW — tambah tombol tracking
echo -e "${Y}[4/4]${N} Patch menu view..."

MENU="resources/views/self_order/menu.blade.php"

if grep -q "track-banner\|self_order.tracking" "$MENU"; then
    echo "  ⚠️  Banner tracking sudah ada di menu"
else
    cp "$MENU" "${MENU}.bak.$(date +%s)"

    python3 <<'PYEOF'
menu = "resources/views/self_order/menu.blade.php"

with open(menu, 'r') as f:
    content = f.read()

banner = '''
@php
    $hasActiveOrders = \\App\\Models\\Order::where('table_id', $table->id ?? 0)
        ->where('order_type', 'self_order')
        ->whereDate('created_at', today())
        ->exists();
@endphp

@if($hasActiveOrders)
<div onclick="window.location='{{ route(\\'self_order.tracking\\', $qr_token) }}'"
     style="background: linear-gradient(135deg, #1976D2, #42a5f5); color:#fff; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; display: flex; align-items: center; gap: 12px; cursor: pointer; box-shadow: 0 3px 10px rgba(25, 118, 210, 0.25);">
    <div style="font-size: 28px; background: rgba(255,255,255,0.2); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
        📋
    </div>
    <div style="flex-grow: 1;">
        <div style="font-size: 15px; font-weight: 700; margin-bottom: 2px;">
            Lihat Status Pesanan
        </div>
        <div style="font-size: 12px; opacity: 0.9;">
            Cek progress pesanan Anda di meja ini
        </div>
    </div>
    <div style="font-size: 20px; opacity: 0.8;">→</div>
</div>
@endif
'''

# Inject di awal @section('content')
import re
pattern = re.compile(r"(@section\(['\"]content['\"]\))", re.DOTALL)
match = pattern.search(content)

if match:
    insert_pos = match.end()
    content = content[:insert_pos] + "\n" + banner + content[insert_pos:]
    with open(menu, 'w') as f:
        f.write(content)
    print("  ✓ Banner tracking ditambahkan ke menu")
else:
    print("  ⚠️  @section('content') tidak ditemukan, edit manual")
PYEOF
fi

# Clear cache
echo ""
php artisan optimize:clear
sudo systemctl restart php8.4-fpm 2>/dev/null || true

echo ""
echo -e "${G}=========================================${N}"
echo -e "${G}  ✅ INSTALLASI SELESAI${N}"
echo -e "${G}=========================================${N}"
echo ""
echo -e "${Y}TEST:${N}"
echo "  1. Customer scan QR meja, pesan 1-2 item, submit"
echo "  2. Buka URL menu lagi (scan QR ulang) — banner 'Lihat Status Pesanan' muncul"
echo "  3. Klik banner → halaman tracking semua pesanan di meja itu"
echo "  4. Auto-refresh tiap 8 detik"
echo ""
echo -e "${B}URL Tracking Manual:${N}"
echo "  /order/{qr_token}/tracking"
