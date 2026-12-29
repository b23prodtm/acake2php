#!/usr/bin/env bash
[ $# -lt 3 ] && echo "Usage: ${BASH_SOURCE[0]} <port> <user@host> <container-name>" && exit 0
# shellcheck disable=SC2029 # ${3} is the local <container-name> argument, expanded client-side on purpose
ssh -ttp "$1" "$2" "balena exec -it \$(balena-engine ps | grep ${3} | awk '{print \$1}') /bin/sh"
