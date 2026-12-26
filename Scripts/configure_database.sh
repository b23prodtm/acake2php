#!/usr/bin/env bash
[ $# -lt 1 ] && echo "Usage : $0 [<file.template.or.php>]..." && exit 1
TOPDIR=$(cd "$(dirname "$(dirname "${BASH_SOURCE[0]}")")" && pwd)
sqlversion="5.7"
# shellcheck source=lib/logging.sh
. "${TOPDIR}/Scripts/lib/logging.sh"

function make_migration() {
        [ "$#" -lt 1 ] && printf "Usage: %s <in-schemafile.php>" "${FUNCNAME[0]}" && exit 1
	# schemaToMigration.php only PRINTS one "cake bake migration ..."
	# command per table; execute each printed command so the migration
	# files are actually created in Config/Migrations. Printing alone
	# left "migrations migrate" with nothing to run and no tables.
	mkdir -p "$TOPDIR/Config/Migrations"
	local commands line
	commands="$(php "$TOPDIR/Scripts/schemaToMigration.php" "$1")" || return 1
	local count=0
	while IFS= read -r line; do
		case "$line" in
		"cake bake migration "*)
			# Intentional word splitting: the printed line is a
			# command with field:type[index] arguments, no spaces
			# inside a single argument.
			# shellcheck disable=SC2086
			set -- ${line#cake }
			"$TOPDIR/bin/cake" "$@" || return 1
			count=$((count + 1))
			;;
		esac
	done <<EOF
$commands
EOF
	if [ "$count" -eq 0 ]; then
		echo "ERROR: no bake migration command generated from $1" >&2
		return 1
	fi
	echo "Generated $count migration file(s) from $1"
}

while [[ "$#" -gt 0 ]]; do case $1 in
	*.php|*.template)
		schemafile=$1
		file=$(echo "$schemafile" | cut -d . -f 1)
		make_migration "$schemafile" || exit 1
		;;
	 *);;
esac; shift; done
