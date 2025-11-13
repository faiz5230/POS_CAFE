#!/bin/bash
# =============================================================================
#  Per-Category Status Tracking Addon Installer
# =============================================================================

set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"
    exit 1
fi

echo -e "${B}=========================================${N}"
echo -e "${B}  Per-Category Status Addon Installer${N}"
echo -e "${B}=========================================${N}"

SRC="per_category_status"

# 1. MIGRATIONS
echo -e "${Y}[1/5]${N} Copy migration..."
cp -v "$SRC"/database/migrations/*.php database/migrations/

# 2. CONTROLLER
echo -e "${Y}[2/5]${N} Backup & update KitchenController..."
if [ -f "app/Http/Controllers/Kitchen/KitchenController.php" ]; then
    cp app/Http/Controllers/Kitchen/KitchenController.php \
       app/Http/Controllers/Kitchen/KitchenController.php.bak.$(date +%s)
fi
cp -v "$SRC"/app/Http/Controllers/Kitchen/KitchenController.php \
      app/Http/Controllers/Kitchen/KitchenController.php

# 3. VIEWS
echo -e "${Y}[3/5]${N} Update views..."
mkdir -p resources/views/admin/kitchen/partials

# Backup view lama
if [ -f "resources/views/admin/kitchen/index.blade.php" ]; then
    cp resources/views/admin/kitchen/index.blade.php \
       resources/views/admin/kitchen/index.blade.php.bak.$(date +%s)
fi

cp -v "$SRC"/resources/views/admin/kitchen/index.blade.php \
      resources/views/admin/kitchen/index.blade.php
cp -v "$SRC"/resources/views/admin/kitchen/partials/item-card.blade.php \
      resources/views/admin/kitchen/partials/item-card.blade.php

# Backup track view lama
if [ -f "resources/views/self_order/track.blade.php" ]; then
    cp resources/views/self_order/track.blade.php \
       resources/views/self_order/track.blade.php.bak.$(date +%s)
fi
cp -v "$SRC"/resources/views/self_order/track.blade.php \
      resources/views/self_order/track.blade.php

# 4. AUTO-PATCH OrderItem MODEL
echo -e "${Y}[4/5]${N} Auto-patch OrderItem model..."

if [ -f "app/Models/OrderItem.php" ]; then
    python3 <<'PYEOF'
import re

model = "app/Models/OrderItem.php"
with open(model, 'r') as f:
    content = f.read()

modified = False

# Tambah ke fillable kalau belum ada
if 'kitchen_status' not in content:
    # Cari array fillable dan tambahkan
    pattern = re.compile(r"(\$fillable\s*=\s*\[)([^\]]+)(\])", re.DOTALL)
    match = pattern.search(content)
    if match:
        existing = match.group(2)
        new_items = """
        'kitchen_status',
        'kitchen_started_at',
        'kitchen_ready_at',
        'served_at',"""
        content = content[:match.start(2)] + existing.rstrip() + new_items + "\n    " + content[match.end(2):]
        modified = True
        print("✓ kitchen_status fields added to fillable")

# Tambah ke casts
if "'kitchen_started_at' => 'datetime'" not in content:
    pattern = re.compile(r"(protected\s+function\s+casts\s*\(\s*\)\s*:\s*array\s*\{[^}]*return\s*\[)([^\]]+)(\])", re.DOTALL)
    match = pattern.search(content)
    if match:
        existing = match.group(2)
        new_casts = """
            'kitchen_started_at' => 'datetime',
            'kitchen_ready_at'   => 'datetime',
            'served_at'          => 'datetime',"""
        content = content[:match.start(2)] + existing.rstrip() + new_casts + "\n        " + content[match.end(2):]
        modified = True
        print("✓ kitchen_status casts added")
    else:
        # Coba pattern $casts = []
        pattern2 = re.compile(r"(\$casts\s*=\s*\[)([^\]]+)(\])", re.DOTALL)
        match2 = pattern2.search(content)
        if match2:
            existing = match2.group(2)
            new_casts = """
        'kitchen_started_at' => 'datetime',
        'kitchen_ready_at'   => 'datetime',
        'served_at'          => 'datetime',"""
            content = content[:match2.start(2)] + existing.rstrip() + new_casts + "\n    " + content[match2.end(2):]
            modified = True
            print("✓ kitchen_status casts added (via $casts property)")

if modified:
    with open(model, 'w') as f:
        f.write(content)
    print("✓ OrderItem.php berhasil di-patch")
else:
    print("⚠️  OrderItem.php tidak di-patch otomatis. Edit manual:")
    print("   Tambah ke fillable: 'kitchen_status', 'kitchen_started_at', 'kitchen_ready_at', 'served_at'")
    print("   Tambah ke casts: 'kitchen_started_at' => 'datetime', dst.")
PYEOF
fi

# 5. AUTO-PATCH ROUTES
echo -e "${Y}[5/5]${N} Auto-patch routes/web.php..."

python3 <<'PYEOF'
import re

routes = "routes/web.php"
with open(routes, 'r') as f:
    content = f.read()

if 'kitchen.items.start' in content or 'items/{item}/start' in content:
    print("⚠️  Route per-item sudah ada di routes/web.php")
else:
    # Cari group kitchen yang sudah ada
    pattern = re.compile(
        r"(Route::prefix\('kitchen'\)[^;]*->group\(function[^{]*\{)",
        re.DOTALL
    )
    match = pattern.search(content)

    new_routes = """

        // Per-Item Kitchen Routes
        Route::prefix('items')->name('items.')->group(function () {
            Route::post('{item}/start',  [\\App\\Http\\Controllers\\Kitchen\\KitchenController::class, 'startItem'])->name('start');
            Route::post('{item}/ready',  [\\App\\Http\\Controllers\\Kitchen\\KitchenController::class, 'readyItem'])->name('ready');
            Route::post('{item}/served', [\\App\\Http\\Controllers\\Kitchen\\KitchenController::class, 'servedItem'])->name('served');
            Route::post('{item}/cancel', [\\App\\Http\\Controllers\\Kitchen\\KitchenController::class, 'cancelItem'])->name('cancel');
        });"""

    if match:
        insert_pos = match.end()
        content = content[:insert_pos] + new_routes + content[insert_pos:]
        with open(routes, 'w') as f:
            f.write(content)
        print("✓ Routes per-item ditambahkan ke group kitchen")
    else:
        print("⚠️  Group kitchen tidak ditemukan di routes/web.php")
        print("   Edit manual sesuai _ROUTES_PATCH.blade.php")
PYEOF

# Run migration
echo ""
echo -e "${Y}Running migration...${N}"
php artisan migrate --force

# Clear cache
composer dump-autoload
php artisan optimize:clear
sudo systemctl restart php8.4-fpm 2>/dev/null || true

echo ""
echo -e "${G}=========================================${N}"
echo -e "${G}  ✅ INSTALLASI SELESAI${N}"
echo -e "${G}=========================================${N}"
echo ""
echo -e "${B}APA YANG BERUBAH:${N}"
echo "  ✓ Tabel order_items punya kolom kitchen_status per item"
echo "  ✓ Kitchen Display sekarang per-item (bukan per-order)"
echo "  ✓ Tiap dapur cuma lihat ITEM yang kategorinya cocok"
echo "  ✓ Customer tracking page tampilkan status PER KATEGORI"
echo ""
echo -e "${Y}TEST:${N}"
echo "  1. Customer scan QR meja, pesan multi-kategori (kopi+makanan+dessert)"
echo "  2. Dapur Kopi login → cuma lihat item Kopi"
echo "  3. Dapur Makanan login → cuma lihat item Burger"
echo "  4. Dapur klik Mulai/Siap → status item update"
echo "  5. Customer buka URL track → lihat status per kategori"
echo ""
echo -e "${G}🎉 Selesai!${N}"
