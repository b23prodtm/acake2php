#!/usr/bin/env bash
TOPDIR=$(cd "$(dirname "$(dirname "${BASH_SOURCE[0]}")")" && pwd)
incBOOT_ARGS=${incBOOT_ARGS:-0}; if [ "$incBOOT_ARGS" -eq 0 ]; then
  export incBOOT_ARGS=1
  log_daemon_msg "PRODUCTION MODE $0...: $*"
  # .env is a committed symlink to an absolute path on the author's machine,
  # broken in Docker/balena: fall back to the per-architecture env file so
  # all three archs (armhf, aarch64, x86_64) configure identically.
  env_file="$TOPDIR/.env"
  if [[ ! -e "$env_file" ]]; then
    env_file="$TOPDIR/${BALENA_ARCH:-x86_64}.env"
  fi
  [[ ! -e "$env_file" || ! -e "$TOPDIR/common.env" ]] \
  && printf "Missing environment configuration files.\n" && exit 1
  eval "$(cat "$env_file" "$TOPDIR/common.env" | awk 'BEGIN{ FS="\n" }{ print "export " $1 }')"
fi
