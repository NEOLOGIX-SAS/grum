#!/usr/bin/env bash

# shellcheck source=docker/scripts/comun.sh
source "$(dirname "$0")/comun.sh"

archivos=("$@")
# sin parámetros, la estructura y los datos de prueba de database/; las rutas van antes que las incidencias, porque estas usan rutas con ID fijo
if (( ${#archivos[@]} == 0 )); then
    for f in grum grum-datos-iniciales-prueba grum-usuarios-prueba grum-instalaciones-prueba \
             grum-contenedores-prueba grum-rutas-prueba grum-incidencias-prueba; do
        archivos+=("database/$f.sql")
    done
fi

for archivo in "${archivos[@]}"; do
    [[ -r $archivo ]] || { echo "No se puede leer $archivo" >&2; exit 1; }
done

for archivo in "${archivos[@]}"; do
    echo "Importando $archivo ..."
    if [[ $archivo == *.gz ]]; then leer=(gunzip -c "$archivo"); else leer=(cat "$archivo"); fi
    # los volcados de MariaDB (XAMPP) traen intercalaciones utf8mb4_uca1400_* y DEFINER con usuarios que en MySQL no existen
    # shellcheck disable=SC2016
    "${leer[@]}" \
        | sed -E 's/utf8mb4_uca1400_[a-z_]+/utf8mb4_unicode_ci/g; s/DEFINER=`[^`]+`@`[^`]+`//g' \
        | sql_en mysql "$DB_NOMBRE"
done

echo "Volcado importado en $DB_NOMBRE. Tablas:"
echo "SHOW TABLES;" | sql_en mysql "$DB_NOMBRE"
