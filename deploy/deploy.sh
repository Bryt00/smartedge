#!/usr/bin/env bash
# ==============================================================================
# SmartEdge Tech Academy — Automated Release & Configuration Deployment Script
# ==============================================================================
# Supports both Remote Test/Staging (`--env=staging`) and Production (`--env=production`),
# across Ubuntu/Debian VPS (Nginx/Apache) as well as cPanel / CyberPanel SSH environments.
#
# Usage Examples:
#   1) First deploy on Remote Test / Staging server (with full QA demo dataset):
#      ./deploy/deploy.sh --env=staging --seed
#
#   2) First deploy on Live Production server (clean institutional bootstrap):
#      ./deploy/deploy.sh --env=production --seed
#
#   3) Subsequent code updates (migrations + build + cache optimization):
#      ./deploy/deploy.sh
#
#   4) Deploy pre-built release bundle on shared/cPanel server without Node.js:
#      ./deploy/deploy.sh --skip-build
# ==============================================================================

set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
APP_DIR="${PROJECT_ROOT}/laravel"

ENV_TARGET=""
RUN_SEED=false
SKIP_BUILD=false
WEB_USER="${WEB_USER:-www-data}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

log_info()  { echo -e "${BLUE}[INFO]${NC}  $*"; }
log_ok()    { echo -e "${GREEN}[OK]${NC}    $*"; }
log_warn()  { echo -e "${YELLOW}[WARN]${NC}  $*"; }
log_err()   { echo -e "${RED}[ERROR]${NC} $*" >&2; }

for arg in "$@"; do
  case "$arg" in
    --env=*)      ENV_TARGET="${arg#*=}" ;;
    --seed)       RUN_SEED=true ;;
    --skip-build) SKIP_BUILD=true ;;
    --web-user=*) WEB_USER="${arg#*=}" ;;
    --help|-h)
      sed -n '2,21p' "${BASH_SOURCE[0]}"
      exit 0
      ;;
    *)
      log_err "Unknown option: $arg (use --help)"
      exit 1
      ;;
  esac
done

if [[ ! -d "${APP_DIR}" ]]; then
  log_err "Laravel application directory not found at ${APP_DIR}"
  exit 1
fi

cd "${APP_DIR}"

# ------------------------------------------------------------------------------
# 1. Bootstrap or Validate .env Configuration
# ------------------------------------------------------------------------------
if [[ ! -f ".env" ]]; then
  if [[ "${ENV_TARGET}" == "staging" && -f ".env.staging.example" ]]; then
    cp .env.staging.example .env
    log_warn "Created laravel/.env from .env.staging.example — please verify DB & SMTP credentials in laravel/.env!"
  elif [[ -f ".env.example" ]]; then
    cp .env.example .env
    log_warn "Created laravel/.env from .env.example — please verify DB & SMTP credentials in laravel/.env!"
  else
    log_err "No .env file found in ${APP_DIR}."
    exit 1
  fi
fi

# Read key from .env safely
read_env_val() {
  local key="$1"
  grep -E "^${key}=" .env | tail -n 1 | cut -d'=' -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//" || true
}

DETECTED_ENV="$(read_env_val APP_ENV)"
if [[ -z "${ENV_TARGET}" ]]; then
  ENV_TARGET="${DETECTED_ENV:-production}"
fi

log_info "Starting SmartEdge deployment [Target Environment: ${ENV_TARGET}]"

# ------------------------------------------------------------------------------
# 2. Pre-Flight Runtime & Security Guardrails
# ------------------------------------------------------------------------------
PHP_VER="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
if ! $PHP_BIN -r 'exit(version_compare(PHP_VERSION, "8.4.0", ">=") ? 0 : 1);'; then
  log_err "PHP 8.4+ (target PHP 8.5) is required (found PHP ${PHP_VER})."
  exit 1
fi
log_ok "PHP runtime verified (v${PHP_VER})"

REQUIRED_EXTS=("pdo" "pdo_pgsql" "gd" "zlib" "fileinfo" "openssl" "json" "ctype" "tokenizer")
for ext in "${REQUIRED_EXTS[@]}"; do
  if ! $PHP_BIN -m | grep -qi "^${ext}$"; then
    log_err "Missing required PHP extension: ${ext}"
    exit 1
  fi
done
log_ok "Required PHP extensions present"

APP_DEBUG_VAL="$(read_env_val APP_DEBUG)"
APP_URL_VAL="$(read_env_val APP_URL)"
DEMO_VAL="$(read_env_val SMARTEDGE_DEMO_ACCOUNTS_ENABLED)"

if [[ "${ENV_TARGET}" == "production" ]]; then
  if [[ "${APP_DEBUG_VAL,,}" == "true" || "${APP_DEBUG_VAL}" == "1" ]]; then
    log_err "SECURITY BLOCK: APP_DEBUG=true is forbidden in production! Set APP_DEBUG=false in laravel/.env."
    exit 1
  fi
  if [[ "${DEMO_VAL,,}" == "true" || "${DEMO_VAL}" == "1" ]]; then
    log_err "SECURITY BLOCK: SMARTEDGE_DEMO_ACCOUNTS_ENABLED=true is forbidden in production!"
    exit 1
  fi
  if [[ "${APP_URL_VAL}" == *"localhost"* || "${APP_URL_VAL}" == *"127.0.0.1"* ]]; then
    log_err "CONFIG BLOCK: APP_URL (${APP_URL_VAL}) still points to localhost in production!"
    exit 1
  fi
elif [[ "${ENV_TARGET}" == "staging" ]]; then
  if [[ "${APP_URL_VAL}" == *"localhost"* || "${APP_URL_VAL}" == *"127.0.0.1"* ]]; then
    log_warn "APP_URL (${APP_URL_VAL}) points to localhost. On a remote test server, set APP_URL to your remote HTTPS URL so email links work externally!"
  fi
fi

# Ensure storage directory tree exists before artisan runs
mkdir -p \
  storage/app/public \
  storage/app/private/templates/admission_letter \
  storage/app/private/downloads \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

# ------------------------------------------------------------------------------
# 3. Enter Maintenance Mode (Graceful Retry Window)
# ------------------------------------------------------------------------------
MAINTENANCE_ACTIVE=false
cleanup_on_failure() {
  local exit_code=$?
  if [[ $exit_code -ne 0 && "${MAINTENANCE_ACTIVE}" == "true" ]]; then
    log_warn "Deployment encountered an error (exit ${exit_code}). Bringing application back online..."
    $PHP_BIN artisan up || true
  fi
}
trap cleanup_on_failure EXIT

if [[ -d "vendor" ]]; then
  $PHP_BIN artisan down --retry=15 || true
  MAINTENANCE_ACTIVE=true
fi

# ------------------------------------------------------------------------------
# 4. Install PHP Dependencies (Composer)
# ------------------------------------------------------------------------------
log_info "Installing Composer dependencies..."
if [[ "${ENV_TARGET}" == "local" ]]; then
  $COMPOSER_BIN install --prefer-dist --no-interaction
else
  $COMPOSER_BIN install --no-dev --prefer-dist --optimize-autoloader --no-interaction
fi
log_ok "Composer autoloader optimized"

# Generate APP_KEY if empty
CURRENT_KEY="$(read_env_val APP_KEY)"
if [[ -z "${CURRENT_KEY}" ]]; then
  log_info "Generating new APP_KEY..."
  $PHP_BIN artisan key:generate --force
  log_ok "APP_KEY generated"
fi

# Clear stale caches prior to migration & build
$PHP_BIN artisan optimize:clear

# ------------------------------------------------------------------------------
# 5. Verify PostgreSQL Connectivity & Run Migrations
# ------------------------------------------------------------------------------
log_info "Verifying PostgreSQL database connection..."
$PHP_BIN -r '
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\DB::connection()->getPdo();
echo "Connected to database: " . Illuminate\Support\Facades\DB::connection()->getDatabaseName() . PHP_EOL;
'

log_info "Running database migrations..."
$PHP_BIN artisan migrate --force
log_ok "Database schema up to date"

if [[ "${RUN_SEED}" == "true" ]]; then
  if [[ "${ENV_TARGET}" == "production" ]]; then
    log_info "Running clean ProductionBootstrapSeeder..."
    $PHP_BIN artisan db:seed --class="Database\\Seeders\\ProductionBootstrapSeeder" --force
  else
    log_info "Running StagingDemoSeeder for remote test environment..."
    $PHP_BIN artisan db:seed --class="Database\\Seeders\\StagingDemoSeeder" --force
  fi
  log_ok "Database seeding completed"
fi

# ------------------------------------------------------------------------------
# 6. Build Frontend Assets (Vite + Vue 3 + TypeScript)
# ------------------------------------------------------------------------------
if [[ "${SKIP_BUILD}" == "false" ]]; then
  if command -v npm >/dev/null 2>&1; then
    log_info "Building production frontend assets via Vite..."
    if [[ -f "package-lock.json" ]]; then
      npm ci --no-audit --no-fund
    else
      npm install --no-audit --no-fund
    fi
    npm run build
    log_ok "Vite bundle compiled to public/build"
  else
    if [[ -f "public/build/manifest.json" ]]; then
      log_warn "npm not installed on host; using pre-built public/build/manifest.json"
    else
      log_err "npm is not installed and public/build/manifest.json does not exist!"
      exit 1
    fi
  fi
else
  log_info "Skipping frontend build (--skip-build); verifying public/build/manifest.json..."
  [[ -f "public/build/manifest.json" ]] || { log_err "Missing public/build/manifest.json!"; exit 1; }
fi

# ------------------------------------------------------------------------------
# 7. Storage Symlink, Production Caches & File Permissions
# ------------------------------------------------------------------------------
$PHP_BIN artisan storage:link --force || true

if [[ "${ENV_TARGET}" != "local" ]]; then
  log_info "Caching configuration, routes, views, and events..."
  $PHP_BIN artisan config:cache
  $PHP_BIN artisan route:cache
  $PHP_BIN artisan view:cache
  $PHP_BIN artisan event:cache
  log_ok "Laravel production caches built"
fi

# Set secure permissions (works both as root with www-data and as non-root cPanel user)
chmod 600 .env || true
chmod -R ug+rwX storage bootstrap/cache
if [[ "$(id -u)" -eq 0 ]] && id "${WEB_USER}" >/dev/null 2>&1; then
  chown -R "${WEB_USER}:${WEB_USER}" storage bootstrap/cache
  log_ok "Ownership of storage & bootstrap/cache set to ${WEB_USER}"
fi

# Signal background queue workers to reload fresh code
$PHP_BIN artisan queue:restart || true

# Reload PHP-FPM if running as root on systemd VPS
if [[ "$(id -u)" -eq 0 ]] && command -v systemctl >/dev/null 2>&1; then
  for svc in php8.5-fpm php8.4-fpm php8.3-fpm php-fpm; do
    if systemctl is-active --quiet "$svc"; then
      systemctl reload "$svc"
      log_ok "Reloaded ${svc} OPcache"
      break
    fi
  done
fi

# ------------------------------------------------------------------------------
# 8. Exit Maintenance Mode & Run Internal Health Check
# ------------------------------------------------------------------------------
$PHP_BIN artisan up
MAINTENANCE_ACTIVE=false

HEALTH_JSON="$($PHP_BIN -r '
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(Illuminate\Http\Request::create("/api/health", "GET"));
echo $response->getContent();
')"

if echo "${HEALTH_JSON}" | grep -q '"ok":true'; then
  log_ok "Health check passed: ${HEALTH_JSON}"
else
  log_err "Health check returned unexpected response: ${HEALTH_JSON}"
  exit 1
fi

echo ""
log_ok "======================================================================"
log_ok " SmartEdge Tech Academy deployed successfully! [Env: ${ENV_TARGET}]"
log_ok " URL: $(read_env_val APP_URL)"
log_ok "======================================================================"
