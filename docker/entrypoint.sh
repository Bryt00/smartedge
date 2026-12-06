#!/usr/bin/env bash
set -Eeuo pipefail

cd /var/www/html

CONTAINER_ROLE="${CONTAINER_ROLE:-app}"
AUTO_MIGRATE="${AUTO_MIGRATE:-true}"
AUTO_SEED="${AUTO_SEED:-true}"
FORCE_SEED="${FORCE_SEED:-false}"
SEED_MODE="${SEED_MODE:-auto}"

log_info() { echo "[smartedge:${CONTAINER_ROLE}] $*"; }

# 1. Prepare writable storage structure (persisted via mounted volume)
mkdir -p \
    storage/app/public \
    storage/app/private/templates/admission_letter \
    storage/app/private/downloads \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# 2. Ensure a persistent APP_KEY exists across app/worker/scheduler containers
KEY_FILE="storage/app/.container_app_key"
if [[ -z "${APP_KEY:-}" ]]; then
    if [[ "${CONTAINER_ROLE}" == "app" ]]; then
        if [[ ! -s "${KEY_FILE}" ]]; then
            APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
            echo "${APP_KEY}" > "${KEY_FILE}"
            chmod 640 "${KEY_FILE}"
            chown www-data:www-data "${KEY_FILE}"
            log_info "Generated persistent APP_KEY in ${KEY_FILE} (set APP_KEY in .env to pin explicitly)."
        else
            APP_KEY="$(tr -d '[:space:]' < "${KEY_FILE}")"
        fi
    else
        # Worker / scheduler wait briefly for app container to write shared key if needed
        for _ in $(seq 1 30); do
            if [[ -s "${KEY_FILE}" ]]; then
                APP_KEY="$(tr -d '[:space:]' < "${KEY_FILE}")"
                break
            fi
            sleep 1
        done
    fi
    export APP_KEY
fi

# 3. Wait for PostgreSQL (supports DB_URL / DATABASE_URL or DB_HOST/DB_PORT)
DB_URL_EFFECTIVE="${DB_URL:-${DATABASE_URL:-}}"
DB_HOST="${DB_HOST:-postgres}"
DB_PORT="${DB_PORT:-5432}"
DB_DATABASE="${DB_DATABASE:-smartedge_db}"
DB_USERNAME="${DB_USERNAME:-smartedge_user}"
DB_PASSWORD="${DB_PASSWORD:-smartedge_secret}"
DB_SSLMODE="${DB_SSLMODE:-prefer}"
export DB_URL_EFFECTIVE DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD DB_SSLMODE

if [[ -n "${DB_URL_EFFECTIVE}" ]]; then
    log_info "Waiting for PostgreSQL via DB_URL..."
else
    log_info "Waiting for PostgreSQL at ${DB_HOST}:${DB_PORT}/${DB_DATABASE}..."
fi

for attempt in $(seq 1 45); do
    if php -r '
        try {
            $url = getenv("DB_URL_EFFECTIVE") ?: "";
            if ($url !== "") {
                $parts = parse_url($url);
                if (! is_array($parts) || empty($parts["host"])) {
                    exit(1);
                }
                $host = $parts["host"];
                $port = $parts["port"] ?? 5432;
                $db   = ltrim((string) ($parts["path"] ?? ""), "/") ?: "postgres";
                $user = isset($parts["user"]) ? urldecode($parts["user"]) : "";
                $pass = isset($parts["pass"]) ? urldecode($parts["pass"]) : "";
                parse_str((string) ($parts["query"] ?? ""), $qs);
                $sslMode = $qs["sslmode"] ?? (getenv("DB_SSLMODE") ?: "prefer");
                $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s;sslmode=%s", $host, $port, $db, $sslMode);
                new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            } else {
                $dsn = sprintf(
                    "pgsql:host=%s;port=%s;dbname=%s;sslmode=%s",
                    getenv("DB_HOST"),
                    getenv("DB_PORT"),
                    getenv("DB_DATABASE"),
                    getenv("DB_SSLMODE") ?: "prefer"
                );
                new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 3]);
            }
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; then
        log_info "PostgreSQL connection ready."
        break
    fi

    if [[ "${attempt}" -eq 45 ]]; then
        log_info "ERROR: Timed out waiting for PostgreSQL." >&2
        exit 1
    fi
    sleep 2
done

# 4. Role-specific startup
if [[ "${CONTAINER_ROLE}" == "app" ]]; then
    php artisan optimize:clear >/dev/null 2>&1 || true

    # Ensure public/storage symlink points to storage/app/public
    if [[ ! -L "public/storage" ]]; then
        php artisan storage:link --force >/dev/null 2>&1 || true
    fi

    if [[ "${AUTO_MIGRATE}" == "true" ]]; then
        log_info "Running database migrations..."
        php artisan migrate --force
    fi

    # Check if database has been seeded yet (roles table exists and has rows)
    ROLES_COUNT="$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        try {
            if (! Illuminate\Support\Facades\Schema::hasTable("roles")) {
                echo "0";
                exit(0);
            }
            echo (string) Illuminate\Support\Facades\DB::table("roles")->count();
        } catch (Throwable $e) {
            echo "0";
        }
    ')"

    if [[ "${FORCE_SEED}" == "true" || ( "${AUTO_SEED}" == "true" && "${ROLES_COUNT}" == "0" ) ]]; then
        TARGET_SEEDER=""
        case "${SEED_MODE}" in
            staging|demo)
                TARGET_SEEDER='Database\Seeders\StagingDemoSeeder'
                ;;
            production|prod)
                TARGET_SEEDER='Database\Seeders\ProductionBootstrapSeeder'
                ;;
            none|off)
                TARGET_SEEDER=""
                ;;
            auto|*)
                if [[ "${APP_ENV:-staging}" == "production" ]]; then
                    TARGET_SEEDER='Database\Seeders\ProductionBootstrapSeeder'
                else
                    TARGET_SEEDER='Database\Seeders\StagingDemoSeeder'
                fi
                ;;
        esac

        if [[ -n "${TARGET_SEEDER}" ]]; then
            log_info "Seeding database via ${TARGET_SEEDER}..."
            php artisan db:seed --class="${TARGET_SEEDER}" --force
            log_info "Database seeding completed."
        fi
    else
        log_info "Database already populated (roles=${ROLES_COUNT}); skipping initial seed."
    fi

    if [[ "${APP_ENV:-staging}" != "local" ]]; then
        log_info "Caching Laravel config, routes, views, and events..."
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
        php artisan event:cache
    fi

    chown -R www-data:www-data storage bootstrap/cache
    log_info "Starting PHP-FPM server..."
    exec "$@"
fi

# Wait until migrations are completed by app container before starting worker/scheduler
log_info "Waiting for schema migrations to complete..."
for attempt in $(seq 1 60); do
    if php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        exit(Illuminate\Support\Facades\Schema::hasTable("jobs") && Illuminate\Support\Facades\Schema::hasTable("roles") ? 0 : 1);
    '; then
        break
    fi
    sleep 2
done

if [[ "${CONTAINER_ROLE}" == "worker" ]]; then
    log_info "Starting Laravel Queue Worker..."
    exec php artisan queue:work --sleep=3 --tries=3 --max-time=3600
fi

if [[ "${CONTAINER_ROLE}" == "scheduler" ]]; then
    log_info "Starting Laravel Task Scheduler..."
    exec php artisan schedule:work
fi

exec "$@"
