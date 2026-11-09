#!/usr/bin/env bash

# shellcheck source=docker/scripts/comun.sh
source "$(dirname "$0")/comun.sh"

usuario=${DB_USUARIO:?falta DB_USUARIO en .env}
[[ $usuario =~ ^[A-Za-z0-9_]{1,32}$ ]] || { echo "DB_USUARIO inválido en .env: '$usuario'" >&2; exit 1; }

# privilegios mínimos: el usuario del sistema solo lee y escribe datos, y solo desde el backend
sql_en mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NOMBRE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$usuario'@'$IP_BACKEND' IDENTIFIED BY '$(sql_texto "${DB_CLAVE:?falta DB_CLAVE en .env}")';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`$DB_NOMBRE\`.* TO '$usuario'@'$IP_BACKEND';
SQL
echo "Base $DB_NOMBRE y usuario '$usuario'@'$IP_BACKEND' listos."
