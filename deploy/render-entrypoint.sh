#!/bin/sh
set -eu

port="${PORT:-10000}"
case "$port" in
    ''|*[!0-9]*)
        printf 'Invalid PORT: %s\n' "$port" >&2
        exit 64
        ;;
esac

printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
env PORT="$port" envsubst '${PORT}' \
    < /etc/apache2/sites-available/000-default.conf.template \
    > /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
