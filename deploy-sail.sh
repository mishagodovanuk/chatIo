#!/usr/bin/env bash
set -e

# One-command local deploy using Laravel Sail. Run from project root.
# Usage: ./deploy-sail.sh [--pull]
#   --pull  run git pull before deploy (optional)
#
# Requires: Docker, Laravel Sail (composer require laravel/sail)

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

SAIL="${SAIL:-./vendor/bin/sail}"

if [[ "${1:-}" == "--pull" ]]; then
  echo ">>> Git pull"
  git pull
fi

echo ">>> Sail: start containers"
"$SAIL" up -d

echo ">>> Composer install (with dev for local)"
"$SAIL" composer install --no-interaction

echo ">>> NPM install & build"
if [[ -f package-lock.json ]]; then
  "$SAIL" npm ci --no-audit --no-fund
else
  "$SAIL" npm install --no-audit --no-fund
fi
"$SAIL" npm run build

echo ">>> Laravel caches (local)"
"$SAIL" artisan config:cache
"$SAIL" artisan route:cache
"$SAIL" artisan view:cache

echo ">>> Migrate"
"$SAIL" artisan migrate --force

echo ">>> Storage link"
"$SAIL" artisan storage:link 2>/dev/null || true

echo ""
echo ">>> Sail deploy done. Containers: $("$SAIL" ps -q 2>/dev/null | wc -l)"
echo ">>> For real-time messages, run Reverb (in another terminal):"
echo "    $SAIL artisan reverb:start --host=0.0.0.0 --port=8080"
echo "    (Or set REVERB_SERVER_HOST / REVERB_SERVER_PORT in .env)"
echo ">>> Optional: $SAIL artisan queue:work (if you use queued jobs)"
