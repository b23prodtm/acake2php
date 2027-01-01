#!/bin/sh
# /docker-entrypoint-initdb.d/init-db.sh
# Runs once on first startup. All values come from runtime environment
# variables (fleet variables on balenaCloud); nothing is baked into the
# image and no value is printed here.

set -e

# Fail fast if any required secret is missing (indirect expansion: the
# previous version tested the variable NAME, which is never empty).
for var in MYSQL_ROOT_PASSWORD MYSQL_USER MYSQL_PASSWORD MYSQL_DATABASE; do
  eval "value=\${$var:-}"
  if [ -z "$value" ]; then
    {
      echo "ERROR: $var is not set. Secrets must be provided at runtime"
      echo "as fleet variables before first boot; see README."
    } >&2
    exit 1
  fi
done

# Escape single quotes for SQL string literals.
esc() { printf '%s' "$1" | sed "s/'/''/g"; }
MYSQL_USER_SQL=$(esc "$MYSQL_USER")
MYSQL_PASSWORD_SQL=$(esc "$MYSQL_PASSWORD")
MYSQL_ROOT_PASSWORD_SQL=$(esc "$MYSQL_ROOT_PASSWORD")

cat <<EOF > /tmp/init.sql
CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '${MYSQL_ROOT_PASSWORD_SQL}';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;
CREATE USER IF NOT EXISTS '${MYSQL_USER_SQL}'@'%' IDENTIFIED BY '${MYSQL_PASSWORD_SQL}';
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}\`.* TO '${MYSQL_USER_SQL}'@'%';
FLUSH PRIVILEGES;
EOF

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root < /tmp/init.sql
rm -f /tmp/init.sql
