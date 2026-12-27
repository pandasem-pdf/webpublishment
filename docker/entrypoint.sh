#!/bin/sh
set -eu

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Runtime directories can be shadowed by bind mounts on some hosts.
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set. Generate one and store it in the host secret configuration." >&2
    exit 1
fi

echo "Waiting for PostgreSQL to accept connections..."
attempt=1
until php -r '
    $host = getenv("DB_HOST") ?: "db";
    $port = getenv("DB_PORT") ?: "5432";
    $name = getenv("DB_DATABASE") ?: "seri_ilmu_cmms";
    $user = getenv("DB_USERNAME") ?: "cmms";
    $pass = getenv("DB_PASSWORD") ?: "";
    try {
        new PDO("pgsql:host={$host};port={$port};dbname={$name}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
    } catch (Throwable $e) {
        exit(1);
    }
'; do
    if [ "$attempt" -ge 30 ]; then
        echo "PostgreSQL did not become ready in time." >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 2
done

php artisan config:clear
php artisan migrate --force

if [ "${SEED_DEMO:-false}" = "true" ]; then
    # Seed only into an empty database. Restarting the container must not
    # re-run demo data over records the crew has created.
    existing_users=$(php -r '
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "5432";
        $name = getenv("DB_DATABASE") ?: "seri_ilmu_cmms";
        $user = getenv("DB_USERNAME") ?: "cmms";
        $pass = getenv("DB_PASSWORD") ?: "";
        try {
            $pdo = new PDO("pgsql:host={$host};port={$port};dbname={$name}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            echo (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        } catch (Throwable $e) {
            echo "0";
        }
    ')
    if [ "$existing_users" = "0" ]; then
        php artisan db:seed --force
    else
        echo "Demo seed skipped: ${existing_users} user record(s) already exist."
    fi
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
