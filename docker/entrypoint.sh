#!/bin/sh
# Container start-up for AlphaResearch.
#   web        Apache + app (runs migrations and first-time seeding)
#   queue      database queue worker
#   scheduler  Laravel scheduler (replaces the Hostinger cron entry)
#   anything else is executed as given, e.g. `php artisan tinker`
set -e
cd /var/www/html

ROLE="${1:-web}"
KEY_FILE=storage/app/.docker_app_key

as_www() { runuser -u www-data -- "$@"; }

# storage/ is a volume: make sure its folders exist and belong to www-data.
mkdir -p storage/app/private storage/app/public storage/app/backup-temp \
         storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/fonts bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# APP_KEY: use the one from .env.docker, otherwise generate one once and keep it
# in the storage volume so every container (and every restart) uses the same key.
if [ -z "$APP_KEY" ]; then
    if [ ! -s "$KEY_FILE" ]; then
        if [ "$ROLE" = "web" ]; then
            php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
            chown www-data:www-data "$KEY_FILE"
            chmod 600 "$KEY_FILE"
            echo "Generated APP_KEY (stored in the storage volume)."
        else
            echo "Waiting for the web container to create APP_KEY..."
            while [ ! -s "$KEY_FILE" ]; do sleep 2; done
        fi
    fi
    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY
fi

# Wait for the database.
if [ "${DB_CONNECTION:-mysql}" = "mysql" ] || [ "${DB_CONNECTION}" = "mariadb" ]; then
    echo "Waiting for database ${DB_HOST}:${DB_PORT:-3306}..."
    until php -r '
        try {
            new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"),
                    getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
            exit(0);
        } catch (Throwable $e) { exit(1); }' 2>/dev/null; do
        sleep 2
    done
fi

case "$ROLE" in
    web)
        as_www php artisan config:clear >/dev/null
        as_www php artisan migrate --force

        # Seed admin account, plans and CMS pages once (re-seeding never changes an existing admin password).
        if [ ! -f storage/app/.docker_seeded ]; then
            as_www php artisan db:seed --force
            as_www touch storage/app/.docker_seeded
        fi

        [ -e public/storage ] || php artisan storage:link >/dev/null 2>&1 || true

        as_www php artisan config:cache
        as_www php artisan view:cache
        as_www php artisan event:cache

        exec apache2-foreground
        ;;
    queue)
        exec runuser -u www-data -- php artisan queue:work --tries=3 --backoff=60 --sleep=3 --max-time=3600
        ;;
    scheduler)
        exec runuser -u www-data -- php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
