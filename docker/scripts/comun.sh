#!/usr/bin/env bash
# shellcheck disable=SC2034
set -euo pipefail

if [[ ! -r .env || ! -r compose.yaml ]]; then
    echo "Ejecute el script desde la carpeta que tiene compose.yaml y .env (por ejemplo /opt/neologix/grum)" >&2
    exit 1
fi
# shellcheck disable=SC1091
source .env

DB_NOMBRE="grum"

# IP fija del backend en red_bd (compose.yaml): el usuario de la base solo se conecta desde ahí
IP_BACKEND="172.30.0.30"
IP_REPLICA="172.30.0.11"

# sql_en CONTENEDOR [opciones]: ejecuta en ese contenedor el SQL que llega por la entrada estándar; la clave de root la toma del propio contenedor, no viaja en ningún comando
sql_en() {
    local contenedor=$1; shift
    # shellcheck disable=SC2016
    docker compose exec -T "$contenedor" sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot --default-character-set=utf8mb4 "$@"' sql "$@"
}

# escapa comillas simples para usar un valor dentro de '...' en SQL
sql_texto() {
    printf '%s' "${1//\'/\'\'}"
}
