#!/usr/bin/env bash
incFOO_ARGS=${incFOO_ARGS:-0}; if [ "$incFOO_ARGS" -eq 0 ]; then
  export incFOO_ARGS=1
  set -eu
parse_args_lazy "$@" <<EOF
flag docker -d --docker
flag verbose -v --verbose
end
EOF
  log_daemon_msg  "TEST MODE, $0...: $*"
  #; Common Environment profile
  env_file=".env"
  if [[ ! -e "$env_file" ]]; then
    env_file="${BALENA_ARCH:-x86_64}.env"
  fi
  [[ ! -e "$env_file" || ! -e common.env ]] \
  && printf "Missing environment configuration, please run ./deploy.sh %s --nobuild first." "$(arch)" \
  && exit 1
  eval "$(cat "$env_file" common.env | awk 'BEGIN{ FS="\n" }{ print "export " $1 }')"
  #; To change  Model/Datasource/Database
  export DB=${DB:-Mysql}
  # Test units :
  #             - Web interface:
  #               URL: http://localhost:8000/index.php?test=1
  #             - Built-in cake Console
  #               $ ./test_cake.sh
  #             - Continuous Integration
  #               GitHub Actions: .github/workflows/build.yml
  #
  if [ "${docker:-0}" -eq 1 ]; then
    export MYSQL_HOST=${MYSQL_HOST:-$(hostname)}
    export PGSQL_HOST=${MYSQL_HOST:-$(hostname)}
  fi
  export MYSQL_HOST=${MYSQL_HOST:-'localhost'}
  export PGSQL_HOST=${PGSQL_HOST:-'localhost'}
  export MYSQL_TCP_PORT=${MYSQL_TCP_PORT:-'3306'}
  export MYSQL_USER=${MYSQL_USER:-'maria'}
  #; To override, use shell parameter -t <password> instead
  export MYSQL_PASSWORD=${MYSQL_PASSWORD:-}
  export MYSQL_DATABASE=${MYSQL_DATABASE:-'aria_db'}
  #; To override, use shell parameter -dbase=<name> instead
  export MYSQL_ROOT_USER=${MYSQL_ROOT_USER:-'root'}
  #; To override, shell parameter -p=<password> instead
  export MYSQL_ROOT_PASSWORD=${MYSQL_ROOT_PASSWORD:-}
  #; To override, use shell parameter -tbase=<name> instead
  export TEST_MYSQL_DATABASE=${TEST_MYSQL_DATABASE:-'test'}
  export MASTER_PASSWORD=${MASTER_PASSWORD:-}
  if [ "${verbose:-0}" -eq 1 ]; then
    :
  fi
  export SERVER_NAME=${SERVER_NAME:-$(hostname)}
fi
