#!/usr/bin/env bash
set -e

cd /var/www/html

# Bind Apache dynamically to Render's $PORT (defaults to 10000)
PORT="${PORT:-10000}"
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -i "s/__PORT__/${PORT}/g" /etc/apache2/sites-available/000-default.conf
echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf
a2enconf servername >/dev/null 2>&1 || true

# Auto-detect PostgreSQL when Render supplies DB_URL
if [ -n "${DB_URL:-}" ] && [ -z "${DB_CONNECTION:-}" ]; then
    case "$DB_URL" in
        postgres://*|postgresql://*)
            export DB_CONNECTION="pgsql"
            ;;
        mysql://*)
            export DB_CONNECTION="mysql"
            ;;
    esac
fi

# Fallback to SQLite if pgsql/mysql is configured without DB_URL or DB_HOST (mirrors rafeek-motors free setup)
if [ "${DB_CONNECTION:-sqlite}" = "pgsql" ] && [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
    echo "[entrypoint] No DB_URL/DB_HOST provided — falling back to SQLite"
    export DB_CONNECTION="sqlite"
fi

# Ensure SQLite file exists with WAL mode & busy_timeout so Apache + queue worker share cleanly
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
    php -r '
        $db = getenv("DB_DATABASE");
        if ($db && file_exists($db)) {
            $pdo = new PDO("sqlite:" . $db);
            $pdo->exec("PRAGMA journal_mode=WAL;");
            $pdo->exec("PRAGMA busy_timeout=5000;");
        }
    ' || true
    chown www-data:www-data "$DB_DATABASE" "$(dirname "$DB_DATABASE")" || true
fi

# Ensure APP_KEY is a valid Laravel base64: 32-byte key
# (Render's generateValue: true emits a random string without the "base64:" prefix)
if [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] WARNING: APP_KEY not set — generating key"
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Ensure required storage directories exist & stay writable
mkdir -p storage/app/wa_uploads storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Clear stale caches so Render env vars take effect immediately
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Ensure PostgreSQL schema exists when using a dedicated DB_SCHEMA (e.g. jasapi)
if [ "${DB_CONNECTION:-}" = "pgsql" ] && [ -n "${DB_URL:-}" ] && [ "${DB_SCHEMA:-public}" != "public" ]; then
    php -r '
        $schema = preg_replace("/[^a-zA-Z0-9_]/", "", getenv("DB_SCHEMA") ?: "");
        $url = getenv("DB_URL");
        if ($schema && $url) {
            try {
                $parts = parse_url($url);
                parse_str($parts["query"] ?? "", $query);
                $ssl = !empty($query["sslmode"]) ? ";sslmode=" . $query["sslmode"] : "";
                $dsn = sprintf("pgsql:host=%s;port=%d;dbname=%s%s", $parts["host"], $parts["port"] ?? 5432, ltrim($parts["path"] ?? "", "/"), $ssl);
                $pdo = new PDO($dsn, urldecode($parts["user"] ?? ""), urldecode($parts["pass"] ?? ""), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $pdo->exec("CREATE SCHEMA IF NOT EXISTS \"" . $schema . "\"");
                echo "[entrypoint] Ensured PostgreSQL schema: {$schema}\n";
            } catch (Throwable $e) {
                echo "[entrypoint] WARNING: Could not ensure schema {$schema}: " . $e->getMessage() . "\n";
            }
        }
    ' || true
fi

# Run migrations and idempotent initial admin seed
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    php artisan migrate --force || echo "[entrypoint] WARNING: migrate failed (check DB env vars)"
    echo "[entrypoint] Running initial admin seeder..."
    php artisan db:seed --force || echo "[entrypoint] WARNING: seed failed"
fi

# Warm production caches
if [ "${APP_ENV:-production}" = "production" ] && [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Ensure Apache & queue worker (www-data) own all generated caches and logs
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Run Laravel queue worker alongside Apache inside the same container
# (preserves the 5-15s auto-paced message delivery without a separate paid worker)
if [ "${RUN_QUEUE_WORKER:-true}" = "true" ]; then
    echo "[entrypoint] Starting Laravel queue worker loop..."
    (
        while true; do
            su -p -s /bin/sh www-data -c "php /var/www/html/artisan queue:work --sleep=3 --tries=3 --max-time=3600 --no-interaction" || true
            sleep 3
        done
    ) &
fi

echo "[entrypoint] Starting Apache on port ${PORT}..."
exec apache2-foreground
