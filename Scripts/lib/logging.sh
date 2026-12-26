#!/usr/bin/env bash
TOPDIR=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
. init_functions .
# shellcheck source=lib/parsing.sh
. "${TOPDIR}/Scripts/lib/parsing.sh"
parse_args_lazy "$@" <<EOF
flag runner -r --runner
end
EOF
# ---------------------------------------------------------------------------
# PUBLIC API (backward compatible)
# ---------------------------------------------------------------------------

function log_msg_daemon() {
  log_daemon_msg "$*"
}
function log_msg_progress() {
  log_progress_msg "$*"
}
function log_msg_success() {
  log_success_msg "$*"
}
function log_msg_failure() {
  log_failure_msg "$*"
}

# Debug logging
function debug() {
  log_debug "$*"
}

# ---------------------------------------------------------------------------
# LOG FILE SUPPORT (optional)
# ---------------------------------------------------------------------------

#; Make logs folders available
function new_cake_log() {
  local a
  a="$(new_log)" || return 1
  [ -n "$a" ] || return 1
  mkdir -p "$(dirname "$a")"
  touch "$a"
  ln -sf "$a" "$(basename "$a")"
  # Callers capture stdout as the log path (LOG=$(new_cake_log)):
  # it must be printed, otherwise LOG is empty and every
  # `command >> "$LOG"` redirection fails before the command runs.
  printf "%s\n" "$a"
}

# init_functions (balena-cloud-apps) provides log_daemon_msg,
# log_progress_msg, log_success_msg, log_failure_msg, log_debug and
# new_log, but no warning level and no log checker: define both here so
# every script sourcing this library can call them.
function log_warning_msg() {
  log_failure_msg "WARNING: $*"
}

# Colour variables used by entrypoint.sh messages; empty when unset so
# `set -u` callers do not abort on them.
: "${orange:=}"
export orange

# Final verification of a run log: the log file must exist, its tail is
# shown for diagnosis, and explicit failure markers fail the caller.
# Command failures themselves are already propagated by run_ps.
function check_log() {
  local log_file="${1:-}"
  if [ -z "$log_file" ] || [ ! -f "$log_file" ]; then
    log_failure_msg "check_log: log file '${log_file}' not found"
    return 1
  fi
  log_progress_msg "----- tail of ${log_file} -----"
  tail -n 50 "$log_file"
  if grep -Eq '\[FAILURE\]|command not found|unbound variable' "$log_file"; then
    log_failure_msg "check_log: failure markers found in ${log_file}"
    return 1
  fi
  log_success_msg "check_log: ${log_file} OK"
}
