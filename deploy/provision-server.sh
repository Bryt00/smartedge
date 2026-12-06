#!/usr/bin/env bash
# ==============================================================================
# SmartEdge Tech Academy — Full Ubuntu/Debian Server Provisioner
# ==============================================================================
# Provisions a fresh remote Ubuntu 22.04/24.04 or Debian 12 VPS end-to-end for
# either a Remote Test/Staging server OR a Live Production server:
#   - PHP 8.5-FPM + CLI + required extensions + hardened php.ini + OPcache
#   - PostgreSQL 16 + dedicated DB & user + automatic .env wiring
#   - Nginx HTTP/2 VirtualHost + security headers + Gzip + static caching
#   - Node.js 20 LTS + Composer 2
#   - Supervisor background queue worker + Cron (Laravel scheduler + DB backups)
#   - UFW Firewall + Optional Certbot Let's Encrypt HTTPS certificate
#
# Usage (run as root or via sudo on the remote server):
#   sudo ./deploy/provision-server.sh \
#     --env=staging \
#     --domain=staging.smartedgetech-academy.net \
#     --ssl-email=bright.agyemang@flexyridegh.com \
#     --seed
# ==============================================================================

set -Eeuo pipefail

if [[ "$(id -u)" -ne 0 ]]; then
  echo "[ERROR] Please run provision-server.sh as root (e.g. sudo ./deploy/provision-server.sh ...)" >&2
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
APP_DIR="${PROJECT_ROOT}/laravel"

ENV_MODE="staging"
DOMAIN=""
SSL_EMAIL=""
DB_NAME=""
DB_USER="smartedge_user"
DB_PASS=""
RUN_SEED=false

for arg in "$@"; do
  case "$arg" in
    --env=*)       ENV_MODE="${arg#*=}" ;;
    --domain=*)    DOMAIN="${arg#*=}" ;;
    --ssl-email=*) SSL_EMAIL="${arg#*=}" ;;
    --db-name=*)   DB_NAME="${arg#*=}" ;;
    --db-user=*)   DB_USER="${arg#*=}" ;;
    --db-pass=*)   DB_PASS="${arg#*=}" ;;
    --seed)        RUN_SEED=true ;;
    --help|-h)
      sed -n '2,20p' "${BASH_SOURCE[0]}"
      exit 0
      ;;
    *)
      echo "[ERROR] Unknown argument: $arg" >&2
      exit 1
      ;;
  esac
done

if [[ -z "${DOMAIN}" ]]; then
  echo "[ERROR] --domain=<your-domain-or-ip> is required (e.g. --domain=test.smartedgetech-academy.net)" >&2
  exit 1
fi

if [[ -z "${DB_NAME}" ]]; then
  DB_NAME="smartedge_${ENV_MODE}"
fi

if [[ -z "${DB_PASS}" ]]; then
  DB_PASS="$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 24)"
fi

export DEBIAN_FRONTEND=noninteractive

echo "[1/8] Installing OS packages, Nginx, PostgreSQL, Supervisor, Certbot, UFW..."
apt-get update -y
apt-get install -y software-properties-common curl ca-certificates gnupg lsb-release unzip git ufw supervisor nginx postgresql postgresql-contrib certbot python3-certbot-nginx

if ! apt-cache show php8.5-fpm >/dev/null 2>&1; then
  add-apt-repository -y ppa:ondrej/php || true
  apt-get update -y
fi

echo "[2/8] Installing PHP 8.5-FPM and required extensions..."
apt-get install -y \
  php8.5-fpm php8.5-cli php8.5-pgsql php8.5-gd php8.5-mbstring \
  php8.5-xml php8.5-zip php8.5-curl php8.5-bcmath php8.5-intl

# Harden PHP-FPM php.ini (OPcache is built into PHP 8.5 core)
PHP_INI="/etc/php/8.5/fpm/conf.d/99-smartedge.ini"
cat > "${PHP_INI}" <<EOF
expose_php = Off
upload_max_filesize = 16M
post_max_size = 20M
memory_limit = 256M
max_execution_time = 60
session.cookie_httponly = 1
session.use_strict_mode = 1
opcache.enable = 1
opcache.memory_consumption = 192
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = $( [[ "${ENV_MODE}" == "production" ]] && echo "0" || echo "1" )
EOF
systemctl enable --now php8.5-fpm
systemctl restart php8.5-fpm

echo "[3/8] Installing Composer 2 & Node.js 20 LTS..."
if ! command -v composer >/dev/null 2>&1; then
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

if ! command -v node >/dev/null 2>&1 || ! node -v | grep -qE '^v(20|22)\.'; then
  curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
  apt-get install -y nodejs
fi

echo "[4/8] Provisioning PostgreSQL database (${DB_NAME}) and user (${DB_USER})..."
systemctl enable --now postgresql
sudo -u postgres psql -tc "SELECT 1 FROM pg_roles WHERE rolname='${DB_USER}'" | grep -q 1 \
  || sudo -u postgres psql -c "CREATE USER ${DB_USER} WITH ENCRYPTED PASSWORD '${DB_PASS}';"
sudo -u postgres psql -c "ALTER USER ${DB_USER} WITH ENCRYPTED PASSWORD '${DB_PASS}';"
sudo -u postgres psql -tc "SELECT 1 FROM pg_database WHERE datname='${DB_NAME}'" | grep -q 1 \
  || sudo -u postgres psql -c "CREATE DATABASE ${DB_NAME} OWNER ${DB_USER};"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE ${DB_NAME} TO ${DB_USER};"

echo "[5/8] Preparing laravel/.env for ${ENV_MODE}..."
if [[ ! -f "${APP_DIR}/.env" ]]; then
  if [[ "${ENV_MODE}" == "staging" ]]; then
    cp "${APP_DIR}/.env.staging.example" "${APP_DIR}/.env"
  else
    cp "${APP_DIR}/.env.example" "${APP_DIR}/.env"
  fi
fi

SCHEME_PREFIX="http"
[[ -n "${SSL_EMAIL}" ]] && SCHEME_PREFIX="https"

sed -i "s|^APP_ENV=.*|APP_ENV=${ENV_MODE}|" "${APP_DIR}/.env"
sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" "${APP_DIR}/.env"
sed -i "s|^APP_URL=.*|APP_URL=${SCHEME_PREFIX}://${DOMAIN}|" "${APP_DIR}/.env"
sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" "${APP_DIR}/.env"
sed -i "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "${APP_DIR}/.env"
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" "${APP_DIR}/.env"
sed -i "s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=$( [[ "${SCHEME_PREFIX}" == "https" ]] && echo "true" || echo "false" )|" "${APP_DIR}/.env"
sed -i "s|^SMARTEDGE_FORCE_HTTPS=.*|SMARTEDGE_FORCE_HTTPS=$( [[ "${SCHEME_PREFIX}" == "https" ]] && echo "true" || echo "false" )|" "${APP_DIR}/.env"

echo "[6/8] Configuring Nginx VirtualHost, Supervisor Worker & Cron..."
NGINX_SITE="/etc/nginx/sites-available/smartedge.conf"
sed \
  -e "s|__SERVER_NAME__|${DOMAIN}|g" \
  -e "s|__PUBLIC_ROOT__|${APP_DIR}/public|g" \
  "${SCRIPT_DIR}/configs/nginx-smartedge.conf" > "${NGINX_SITE}"

ln -sf "${NGINX_SITE}" /etc/nginx/sites-enabled/smartedge.conf
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable --now nginx
systemctl reload nginx

# Supervisor queue worker
sed \
  -e "s|__APP_DIR__|${APP_DIR}|g" \
  "${SCRIPT_DIR}/configs/supervisor-worker.conf" > /etc/supervisor/conf.d/smartedge-worker.conf
supervisorctl reread
supervisorctl update

# Cron (Scheduler + Nightly Backup)
sed \
  -e "s|__PROJECT_ROOT__|${PROJECT_ROOT}|g" \
  -e "s|__APP_DIR__|${APP_DIR}|g" \
  "${SCRIPT_DIR}/configs/cron-smartedge" > /etc/cron.d/smartedge
chmod 644 /etc/cron.d/smartedge

echo "[7/8] Configuring UFW Firewall & Optional Let's Encrypt SSL..."
ufw allow OpenSSH || true
ufw allow 'Nginx Full' || true
ufw --force enable || true

if [[ -n "${SSL_EMAIL}" ]]; then
  certbot --nginx -d "${DOMAIN}" --non-interactive --agree-tos -m "${SSL_EMAIL}" --redirect
fi

echo "[8/8] Running application deployment..."
DEPLOY_ARGS=("--env=${ENV_MODE}" "--web-user=www-data")
[[ "${RUN_SEED}" == "true" ]] && DEPLOY_ARGS+=("--seed")
bash "${SCRIPT_DIR}/deploy.sh" "${DEPLOY_ARGS[@]}"

echo ""
echo "======================================================================"
echo " Server Provisioning Complete!"
echo " Environment : ${ENV_MODE}"
echo " Live URL    : ${SCHEME_PREFIX}://${DOMAIN}"
echo " Database    : ${DB_NAME} (user: ${DB_USER})"
echo " Next Step   : Update MAIL_PASSWORD in ${APP_DIR}/.env and run:"
echo "               php ${APP_DIR}/artisan config:cache"
echo "======================================================================"
