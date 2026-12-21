#!/usr/bin/env bash
# Mengembalikan demo POS Kafe ke data contoh. Dijalankan root lewat cron tiap malam.
set -euo pipefail
APP_DIR="${APP_DIR:-/var/www/demo-pos}"
RUN_AS="${RUN_AS:-poscafe}"
cd "$APP_DIR"
echo "[$(date '+%F %T')] reset demo POS mulai"
sudo -u "$RUN_AS" php artisan down --retry=30 -q || true
sudo -u "$RUN_AS" php artisan migrate:fresh --force -q
sudo -u "$RUN_AS" php artisan db:seed --class=DemoSeeder --force -q
find storage/app/public -mindepth 1 -not -name .gitignore -delete 2>/dev/null || true
sudo -u "$RUN_AS" php artisan cache:clear -q
sudo -u "$RUN_AS" php artisan up -q
echo "[$(date '+%F %T')] reset demo POS selesai"
