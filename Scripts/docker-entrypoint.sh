#!/usr/bin/env bash
# php-fpm container entrypoint: runtime configuration from environment
# variables only (fleet variables on balenaCloud). No secret is baked into
# the image and none is printed here; only variable NAMES are reported.
set -u
# Installed in the image at /usr/local/bin (outside the shared www
# volume, whose first-mount copy-up must not hide the entrypoint):
# the application directory comes from HTDOCS, not the script path.
TOPDIR="${HTDOCS:-/var/www/cakephp}"
# The shared www volume may have been copy-up initialized from the
# httpd image (no application code) or hold stale code from a
# previous release: sync the application from the image stash.
# Runtime files not in the stash (uploads) are left untouched.
if [ -d /usr/src/acake2php-app ]; then
  mkdir -p "$TOPDIR"
  cp -a /usr/src/acake2php-app/. "$TOPDIR"/
fi
cd "$TOPDIR" || exit 1

# CakePHP 3 (Config/app_local.php) reads SECURITY_SALT while the legacy
# Config/core.php reads CAKEPHP_SECURITY_SALT: accept either, export both.
: "${SECURITY_SALT:=${CAKEPHP_SECURITY_SALT:-}}"
: "${CAKEPHP_SECURITY_SALT:=${SECURITY_SALT:-}}"
export SECURITY_SALT CAKEPHP_SECURITY_SALT
: "${MYSQL_HOST:=db}"
: "${MYSQL_TCP_PORT:=3306}"
export MYSQL_HOST MYSQL_TCP_PORT
: "${SERVER_NAME:=acake2php.local}"
export SERVER_NAME

missing=""
for var in MYSQL_DATABASE MYSQL_USER MYSQL_PASSWORD MYSQL_ROOT_PASSWORD \
           CAKEPHP_SECURITY_SALT CAKEPHP_SECURITY_CIPHER_SEED; do
  [ -z "${!var:-}" ] && missing="$missing $var"
done
if [ -n "$missing" ]; then
  echo "ERROR: missing required runtime environment variables:$missing" >&2
  echo "Set them as fleet variables in balenaCloud (or in your local .env" >&2
  echo "for docker compose) before first boot; see README. Refusing to" >&2
  echo "start with empty/default secrets." >&2
  exit 1
fi

# Administrator (php-cms) password: prefer a precomputed MASTER_PASSWORD_HASH
# fleet variable; otherwise derive it once from MASTER_PASSWORD at runtime.
# The hash is exported for constantes.properties ({MASTER_PASSWORD_HASH})
# and never printed. Without either, the site runs but admin login is off.
if [ -z "${MASTER_PASSWORD_HASH:-}" ] && [ -n "${MASTER_PASSWORD:-}" ]; then
  # Modern password_hash(); the plain password is read from the
  # environment by PHP, never passed in argv and never printed.
  # shellcheck disable=SC2016 # single-quoted PHP code, $p is a PHP variable
  if MASTER_PASSWORD_HASH="$(php -r '
    $p = getenv("MASTER_PASSWORD");
    echo $p ? password_hash($p, PASSWORD_DEFAULT) : "";
  ')" && [ -n "$MASTER_PASSWORD_HASH" ]; then
    export MASTER_PASSWORD_HASH
    echo "MASTER_PASSWORD_HASH derived from MASTER_PASSWORD at runtime."
  else
    echo "WARNING: could not derive MASTER_PASSWORD_HASH; admin login disabled." >&2
  fi
  unset MASTER_PASSWORD
elif [ -z "${MASTER_PASSWORD_HASH:-}" ]; then
  echo "WARNING: neither MASTER_PASSWORD_HASH nor MASTER_PASSWORD is set;" >&2
  echo "the site will run but php-cms admin login is disabled." >&2
fi

# Wait for MariaDB, then run the schema migration that used to run (and
# fail, without a database) at image build time. A migration failure is
# fatal: starting php-fpm without tables only masks the failure
# behind a broken site. Exit non-zero so the orchestrator restarts
# the service and the failure stays visible in the logs.
echo "Waiting for database at ${MYSQL_HOST}:${MYSQL_TCP_PORT} ..."
db_ready=0
for _ in $(seq 1 60); do
  # shellcheck disable=SC2016 # single-quoted PHP code, $m is a PHP variable
  if php -r '
    $m = @new mysqli(getenv("MYSQL_HOST"), getenv("MYSQL_USER"),
                     getenv("MYSQL_PASSWORD"), getenv("MYSQL_DATABASE"),
                     (int) getenv("MYSQL_TCP_PORT"));
    exit($m->connect_errno ? 1 : 0);' 2>/dev/null; then
    db_ready=1
    break
  fi
  sleep 2
done
if [ "$db_ready" -eq 1 ]; then
  echo "Database reachable; running migration (first boot creates tables)."
  if ./migrate-database.sh --runner -i -u "${MIGRATE_OPTION:--v}"; then
    echo "Migration finished."
  else
    echo "ERROR: database migration failed; refusing to start php-fpm." >&2
    echo "Check the log above, fix the cause and restart this service." >&2
    exit 1
  fi
else
  echo "ERROR: database not reachable after 120s; refusing to start php-fpm." >&2
  exit 1
fi

exec "$@"
