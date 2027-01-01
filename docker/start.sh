#!/bin/sh
# Start GEMPI di Railway. Volume persisten dimount di /data:
#   /data/database.sqlite  -> database SQLite
#   /data/storage          -> upload publik (materi, tugas, foto)
#   /data/.app_key         -> APP_KEY hasil generate (bila tidak diisi manual)
set -e
cd /app

DATA_DIR="${DATA_DIR:-/data}"
export DB_DATABASE="${DB_DATABASE:-$DATA_DIR/database.sqlite}"
export PUBLIC_STORAGE_PATH="${PUBLIC_STORAGE_PATH:-$DATA_DIR/storage}"

mkdir -p "$DATA_DIR" "$PUBLIC_STORAGE_PATH" \
    storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
touch "$DB_DATABASE"

# APP_KEY: pakai dari Variables Railway bila ada. Bila kosong, generate sekali
# dan simpan di volume agar sesi/cookie tidak invalid setiap redeploy.
if [ -z "$APP_KEY" ]; then
    if [ -f "$DATA_DIR/.app_key" ]; then
        APP_KEY="$(cat "$DATA_DIR/.app_key")"
    else
        APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        printf '%s' "$APP_KEY" > "$DATA_DIR/.app_key"
        chmod 600 "$DATA_DIR/.app_key" || true
    fi
    export APP_KEY
fi

php artisan migrate --force

# Seed pertama saja (admin + tahun ajaran), hanya bila SEED_ADMIN_PASSWORD diisi.
if [ -n "$SEED_ADMIN_PASSWORD" ] && [ ! -f "$DATA_DIR/.seeded" ]; then
    php artisan db:seed --force
    touch "$DATA_DIR/.seeded"
fi

# Symlink public/storage -> folder upload di volume
rm -rf public/storage
php artisan storage:link || ln -s "$PUBLIC_STORAGE_PATH" public/storage

php artisan config:cache
php artisan view:cache || true

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
