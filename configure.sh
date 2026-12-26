#!/usr/bin/env bash
set -eu
TOPDIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
# shellcheck source=Scripts/lib/logging.sh
. "$TOPDIR/Scripts/lib/logging.sh"
# shellcheck source=Scripts/lib/shell_prompt.sh
. "$TOPDIR/Scripts/lib/shell_prompt.sh"
# shellcheck source=Scripts/lib/util.sh
. "$TOPDIR/Scripts/lib/util.sh"

parse_args_lazy "$@" <<EOF
flag verbose -v --verbose
flag runner -r --runner
option password -p --password
option salt -s --salt
option file -f --file
flag migrate -m --mig-data
flag dev -x --dev
flag help -h --help
option group -g --group
end
EOF

# composer install (not update): reproducible from composer.lock, which is
# pinned to the PHP 7.4 / CakePHP 3.10 era of the image (php:7.4.33-fpm).
# A fresh update in 2026 resolves dev tools requiring PHP >= 8.2 and fails.
composer_args=( "-d" "$TOPDIR" "install" "--no-interaction" )
composer_nodev=( "--no-dev" )
usage() {
  printf "%s\n" \
  "Usage: ${BASH_SOURCE[0]} [-r|-d] [-p password -s hash [-f filename]]" \
  "          [[-m|--mig-database] [options]]" \
  "          -r,--runner    Production Mode with container runner" \
  "          -p,--password <password> -s <hash> [-f <save-filename>]" \
  "                         Setup administrator <password> with md5 <hash>. " \
  "                         (Optional) A filename to save secret to." \
  "          -m, --mig-data [options]" \
  "                         Migrate Database (see $0 --mig-data --help)" \
  "          -v,--verbose   steps progress" \
  "          -x,--dev       Install composer dependencies" \
  "          -g, --group    Temp Paths and Files permissions: Group name (HTTPD Log)" \
  "          -h, --help     Display Help" \
  ""
}
saved=( "$@" )
group_args=()
if [ "$help" -gt 0 ]; then 
  usage
  exit 0
fi
if [ ${#group} -gt 0 ]; then
  group_args=( "-g" "$group" )
fi
if [ "$dev" -gt 0 ]; then
  : # dev dependencies are installed by default
else
  composer_args=( "${composer_args[@]}" "${composer_nodev[@]}" )
fi
if [ "$verbose" -gt 0 ]; then
    set -x
    log_progress_msg "Verbose mode (arguments not printed: they may contain a password)"
fi
log_progress_msg "If the full set of the arguments exists, there won't be any prompt in the shell"
if [ ${#password} -gt 0 ]; then
  log_progress_msg "MASTER_PASSWORD"
  shell_prompt "$TOPDIR/Scripts/config_etc_pass.sh" \
 "Step 1. Get an encrypted password.\n" "-Y" \
 -p "$password" -s "$salt" -f "$file"
  show_password_status "admin" "MASTER_PASSWORD_HASH" "was set up."
fi
[ "$runner" -gt 0 ] && set -- "--runner" "$@"
# shellcheck source=Scripts/bootargs.sh
. "$TOPDIR/Scripts/bootargs.sh" "$@"
if [ "$migrate" -gt 0 ]; then
  log_progress_msg "MIGRATION"
  shell_prompt "$TOPDIR/migrate-database.sh" "Step 2. Migrate database\n" "-Y" "$@"
fi
log_progress_msg "Setup paths and file permissions"
# shellcheck source=Scripts/configure_path.sh
. "$TOPDIR/Scripts/configure_path.sh" "${group_args[@]}"
log_progress_msg "Filter templates"
# shellcheck source=Scripts/cp_bkp_old.sh
. "$TOPDIR/Scripts/cp_bkp_old.sh" "Config/" "app_local.template" "app_local.php"
log_progress_msg "Download plugins and dependencies"
# shellcheck source=Scripts/composer.sh
. "$TOPDIR/Scripts/composer.sh" "${composer_args[@]}"
log_progress_msg "Cake patches"
patches "Config/core.php"
patches "vendor/cakephp/cakephp/src/Console/ShellDispatcher.php"
patches "vendor/cakephp/cakephp/src/Console/ConsoleOutput.php" 
