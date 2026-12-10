#!/bin/bash
set -eu

umask 077

initialize_password_file() {
    local variable_name=$1
    local password_file=$2
    local configured_password=${!variable_name:-}
    local temporary_password

    if [ -s "$password_file" ]; then
        if [ -n "$configured_password" ] && [ "$configured_password" != "$(cat "$password_file")" ]; then
            printf '%s differs from the stored MySQL password. Use the original password or rotate it explicitly.\n' "$variable_name" >&2
            return 1
        fi

        return
    fi

    if [ -d /var/lib/mysql/data/mysql ]; then
        echo 'MySQL is already initialized. Restore its original password volumes before restarting.' >&2
        return 1
    fi

    # The official image inserts these values into single-quoted SQL strings.
    case "$configured_password" in
        *"'"*|*\\*|*$'\n'*|*$'\r'*)
            printf '%s must not contain single quotes, backslashes, or line breaks.\n' "$variable_name" >&2
            return 1
            ;;
    esac

    temporary_password=$(mktemp "${password_file}.XXXXXX")
    if [ -n "$configured_password" ]; then
        printf '%s\n' "$configured_password" > "$temporary_password"
    else
        openssl rand -hex 32 > "$temporary_password"
    fi
    mv "$temporary_password" "$password_file"
}

initialize_password_file TOURISM_MYSQL_PASSWORD "$MYSQL_PASSWORD_FILE"
initialize_password_file TOURISM_MYSQL_ROOT_PASSWORD "$MYSQL_ROOT_PASSWORD_FILE"

exec /usr/local/bin/docker-entrypoint.sh "$@"
