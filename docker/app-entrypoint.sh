#!/bin/sh
set -eu

umask 077
key_file=/var/lib/tourism-residence/app.key

if [ ! -s "$key_file" ]; then
    temporary_key=$(mktemp "${key_file}.XXXXXX")
    php artisan key:generate --show --no-interaction --no-ansi > "$temporary_key"
    mv "$temporary_key" "$key_file"
fi

app_key=$(cat "$key_file")
db_password=$(cat /run/tourism-db/password)
printf "APP_KEY=%s\nDB_PASSWORD='%s'\n" "$app_key" "$db_password" > .env

php artisan migrate --force --no-interaction

if [ "${TOURISM_SEED_DEMO:-0}" = "1" ]; then
    php artisan db:seed --class=CatalogueDemoSeeder --no-interaction
fi

exec "$@"
