#!/usr/bin/env bash
set -e

# One-command deploy for Laravel app. Run from project root or pass path.
# Usage: ./deploy.sh [--pull]
#   --pull  run git pull before deploy (optional)

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

if [[ "${1:-}" == "--pull" ]]; then
  echo ">>> Git pull"
  git pull
fi

echo ">>> Composer install (no dev, optimize)"
composer install --no-dev --optimize-autoloader --no-interaction

echo ">>> NPM install & build"
if [[ -f package-lock.json ]]; then
  npm ci --no-audit --no-fund
else
  npm install --no-audit --no-fund
fi
npm run build

echo ">>> Laravel caches"
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo ">>> Migrate"
php artisan migrate --force

echo ">>> Storage link"
php artisan storage:link 2>/dev/null || true

echo ""
echo ">>> Deploy done."
echo ">>> For real-time messages, run Reverb (separate terminal or Supervisor):"
echo "    php artisan reverb:start --host=0.0.0.0 --port=8080"
echo "    (Or set REVERB_SERVER_HOST / REVERB_SERVER_PORT in .env)"
echo ">>> Optional: php artisan queue:work (if you use queued jobs)"
