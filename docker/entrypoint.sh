#!/bin/sh
set -eu

secrets_dir=/run/mediatheques
export APP_SECRET="$(cat "$secrets_dir/app-secret")"
mysql_password="$(cat "$secrets_dir/mysql-password")"
export DATABASE_URL="mysql://${DB_USER}:${mysql_password}@${DB_HOST}:3306/${DB_NAME}?serverVersion=8.4.0&charset=utf8mb4"

if [ "${1:-}" = apache2-foreground ]; then
    php bin/console doctrine:migrations:migrate --no-interaction

    fixture_marker="$secrets_dir/fixtures-loaded"
    if [ ! -f "$fixture_marker" ]; then
        site_count="$(php -r '
            $dsn = sprintf("mysql:host=%s;dbname=%s;charset=utf8mb4", getenv("DB_HOST"), getenv("DB_NAME"));
            $pdo = new PDO($dsn, getenv("DB_USER"), file_get_contents($argv[1]));
            echo (int) $pdo->query("SELECT COUNT(*) FROM library_site")->fetchColumn();
        ' "$secrets_dir/mysql-password")"
        if [ "$site_count" -eq 0 ]; then
            APP_ENV=dev DEMO_ACCOUNT_PASSWORD="$(cat "$secrets_dir/demo-password")" \
                php bin/console doctrine:fixtures:load --append --no-interaction
        fi
        touch "$fixture_marker"
    fi

    php bin/console cache:warmup --no-interaction
    chown -R www-data:www-data var
fi

exec docker-php-entrypoint "$@"
