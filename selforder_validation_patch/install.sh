#!/bin/bash
set -e

R='\033[0;31m'; G='\033[0;32m'; Y='\033[1;33m'; B='\033[0;34m'; N='\033[0m'

if [ ! -f "artisan" ]; then
    echo -e "${R}❌ Jalankan dari ROOT folder Laravel${N}"
    exit 1
fi

echo -e "${B}===============================================${N}"
echo -e "${B}  SelfOrderController Stock Validation Patch${N}"
echo -e "${B}===============================================${N}"

SRC="selforder_validation_patch"

# Pastikan StockValidator service sudah ada
if [ ! -f "app/Services/StockValidator.php" ]; then
    echo -e "${R}❌ StockValidator service belum ada.${N}"
    echo -e "${R}   Install inventory_stock_validation_addon dulu.${N}"
    exit 1
fi

# Pastikan target file ada
TARGET="app/Http/Controllers/SelfOrder/SelfOrderController.php"
if [ ! -f "$TARGET" ]; then
    echo -e "${R}❌ File tidak ditemukan: $TARGET${N}"
    exit 1
fi

# Backup file lama
echo -e "${Y}[1/3]${N} Backup SelfOrderController lama..."
cp "$TARGET" "$TARGET.bak.$(date +%Y%m%d-%H%M%S)"
echo "  ✓ Backup: $TARGET.bak.*"

# Replace controller
echo -e "${Y}[2/3]${N} Replace SelfOrderController..."
cp -v "$SRC/SelfOrderController.php" "$TARGET"

# Clear cache
echo -e "${Y}[3/3]${N} Clear cache..."
sudo rm -f storage/framework/views/*.php
php artisan view:clear
php artisan optimize:clear
sudo systemctl restart php8.4-fpm 2>/dev/null || true

echo ""
echo -e "${G}===============================================${N}"
echo -e "${G}  ✅ CONTROLLER SELESAI DI-PATCH${N}"
echo -e "${G}===============================================${N}"
echo ""
echo -e "${R}⚠️  STEP MANUAL TERSISA:${N}"
echo ""
echo -e "${Y}1. Edit resources/views/self_order/menu.blade.php${N}"
echo "   Tambahkan stock indicator. Lihat:"
echo "   $SRC/_MENU_INDICATOR_SNIPPET.blade.php"
echo ""
echo -e "${Y}2. Edit resources/views/self_order/cart.blade.php${N}"
echo "   Tambahkan stock warning section. Lihat:"
echo "   $SRC/_CART_WARNING_SNIPPET.blade.php"
echo ""
echo -e "${B}TEST URL:${N}"
echo "  http://localhost:8000/order/{qr_token}     — menu customer"
echo "  /admin/settings                            — toggle strict mode"
echo ""
