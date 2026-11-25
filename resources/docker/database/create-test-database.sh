#!/bin/sh
set -eu

if [ "$MYSQL_DATABASE" = testing ]; then
    echo "'testing' is reserved for tests." >&2
    exit 1
fi

mysql --user=root --password="$MYSQL_ROOT_PASSWORD" <<-EOSQL
    CREATE DATABASE IF NOT EXISTS testing;
    GRANT ALL PRIVILEGES ON \`testing\`.* TO '$MYSQL_USER'@'%';
EOSQL
