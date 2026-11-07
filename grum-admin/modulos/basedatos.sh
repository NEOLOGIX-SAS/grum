#!/usr/bin/env bash

menu_basedatos() {
    local op
    while true; do
        titulo "GESTIÓN DE BASES DE DATOS (MySQL 8)"
        cat <<EOF
   1) Estado del servicio y conexión
   2) Configurar credenciales de conexión
   3) Listar bases de datos y tamaños
   4) Crear base de datos
   5) Eliminar base de datos
   6) Crear usuario de BD (para el sistema GRUM)
   7) Listar usuarios de BD y sus permisos
   8) Cambiar contraseña de un usuario de BD
   9) Eliminar usuario de BD
  10) Conexiones activas
  11) Verificar y optimizar tablas
  12) Respaldar una base ahora
  13) Restaurar una base desde respaldo
  14) Abrir consola SQL
  15) Cargar la base inicial del proyecto (estructura y datos)
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) db_estado ;;
            2) db_configurar_credenciales ;;
            3) db_tamanos ;;
            4) db_crear ;;
            5) db_eliminar ;;
            6) db_crear_usuario ;;
            7) db_listar_usuarios ;;
            8) db_cambiar_clave ;;
            9) db_eliminar_usuario ;;
           10) db_disponible && echo "SHOW FULL PROCESSLIST;" | db_sql -t ;;
           11) db_mantenimiento ;;
           12) respaldo_bd_interactivo ;;
           13) db_restaurar ;;
           14) db_consola ;;
           15) db_cargar_inicial ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

db_disponible() {
    requerir_comando mysql || return 1
    [[ -r $DB_CRED ]] || { error "No existe $DB_CRED (use la opción 'Configurar credenciales')"; return 1; }
    if ! echo "SELECT 1;" | db_sql >/dev/null 2>&1; then
        error "No se puede conectar a MySQL con las credenciales de $DB_CRED"; return 1
    fi
}

# ejecuta el SQL que llega por la entrada estándar con las credenciales de DB_CRED (permisos 600); los parámetros extra van al cliente (ej. -t)
db_sql()  { mysql --defaults-extra-file="$DB_CRED" "$@"; }

db_dump() {
    mysqldump --defaults-extra-file="$DB_CRED" --single-transaction --routines --triggers \
        --events --set-gtid-purged=OFF --databases "$1" 2>/dev/null \
    || mysqldump --defaults-extra-file="$DB_CRED" --single-transaction --routines --triggers \
        --events --databases "$1"
}

# escapa una cadena para usarla entre comillas simples en SQL
sql_escapar() {
    local s=${1//\\/\\\\}
    printf '%s' "${s//\'/\'\'}"
}

validar_host_sql() { [[ $1 =~ ^[A-Za-z0-9._%-]+$ ]]; }

db_estado() {
    if [[ $SERVIDOR_ROL == bd ]]; then
        echo "Servicio $DB_SERVICIO: $(systemctl is-active "$DB_SERVICIO") / arranque: $(systemctl is-enabled "$DB_SERVICIO" 2>/dev/null)"
        ss -tlnp 2>/dev/null | grep -E ':3306\b' || aviso "MySQL no está escuchando en el puerto 3306"
    fi
    db_disponible || return 1
    ok "Conexión a MySQL correcta"
    db_sql -t <<'SQL'
SELECT VERSION() AS version, @@hostname AS servidor, NOW() AS hora,
       @@bind_address AS bind_address, @@max_connections AS max_conexiones;
SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime','Threads_connected','Questions','Slow_queries');
SQL
}

db_configurar_credenciales() {
    local host usuario clave tmp
    if [[ -f $DB_CRED ]]; then
        aviso "Ya existe $DB_CRED"
        confirmar "¿Reemplazarlo?" || return 0
    fi
    read -rp "Host de MySQL [$([[ $SERVIDOR_ROL == bd ]] && echo localhost || echo "$IP_BD")]: " host
    host=${host:-$([[ $SERVIDOR_ROL == bd ]] && echo localhost || echo "$IP_BD")}
    leer_no_vacio usuario "Usuario administrador de MySQL"
    read -rsp "Contraseña: " clave; echo
    tmp=$(umask 077; mktemp)
    printf '[client]\nhost=%s\nuser=%s\npassword="%s"\n' "$host" "$usuario" "$clave" > "$tmp"
    if mysql --defaults-extra-file="$tmp" -e "SELECT 1" &>/dev/null; then
        install -m 600 -o root -g root "$tmp" "$DB_CRED"
        ok "Credenciales guardadas en $DB_CRED (permisos 600)"
    else
        error "No se pudo conectar con esos datos; no se guardaron"
    fi
    rm -f "$tmp"
}

db_tamanos() {
    db_disponible || return 1
    db_sql -t <<'SQL'
SELECT s.schema_name AS base,
       IFNULL(ROUND(SUM(t.data_length + t.index_length) / 1024 / 1024, 2), 0) AS tamano_MB,
       COUNT(t.table_name) AS tablas
FROM information_schema.schemata s
LEFT JOIN information_schema.tables t ON t.table_schema = s.schema_name
GROUP BY s.schema_name
ORDER BY tamano_MB DESC;
SQL
}

db_crear() {
    local bd
    db_disponible || return 1
    leer_no_vacio bd "Nombre de la nueva base"
    validar_identificador "$bd" || { error "Nombre inválido (letras, números y _)"; return 1; }
    echo "CREATE DATABASE \`$bd\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;" | db_sql \
        && ok "Base de datos $bd creada"
}

db_eliminar() {
    local bd
    db_disponible || return 1
    leer_no_vacio bd "Base a eliminar"
    validar_identificador "$bd" || { error "Nombre inválido"; return 1; }
    [[ $bd =~ ^(mysql|information_schema|performance_schema|sys)$ ]] && { error "Base del sistema protegida"; return 1; }
    confirmar "¿Confirma ELIMINAR la base $bd? Se hará un respaldo antes." || return 0
    respaldo_bd "$bd" antes-eliminar || { error "No se elimina: falló el respaldo previo"; return 1; }
    echo "DROP DATABASE \`$bd\`;" | db_sql && ok "Base de datos $bd eliminada"
}

# usuarios del sistema: por defecto solo pueden conectarse desde el servidor app
db_crear_usuario() {
    local u host bd clave priv op
    db_disponible || return 1
    leer_no_vacio u "Usuario de BD (ej. grum_app)"
    validar_identificador "$u" || { error "Nombre inválido"; return 1; }
    read -rp "Host desde donde se conecta [$IP_APP = servidor de aplicaciones]: " host; host=${host:-$IP_APP}
    validar_host_sql "$host" || { error "Host inválido"; return 1; }
    [[ $host == % ]] && aviso "Con '%' el usuario puede conectarse desde cualquier equipo."
    read -rp "Base sobre la que tendrá permisos [$DB_NOMBRE]: " bd; bd=${bd:-$DB_NOMBRE}
    validar_identificador "$bd" || { error "Nombre de base inválido"; return 1; }
    echo "  1) Solo lectura (SELECT) - reportes"
    echo "  2) Lectura y escritura (SELECT, INSERT, UPDATE, DELETE) - sistema GRUM"
    echo "  3) Lectura, escritura y ejecución de procedimientos - mantenimiento"
    echo "  4) Todos los privilegios sobre la base - administración"
    read -rp "Permisos: " op
    case $op in
        1) priv="SELECT" ;;
        2) priv="SELECT, INSERT, UPDATE, DELETE" ;;
        3) priv="SELECT, INSERT, UPDATE, DELETE, EXECUTE, CREATE TEMPORARY TABLES" ;;
        4) priv="ALL PRIVILEGES" ;;
        *) error "Opción inválida"; return 1 ;;
    esac
    leer_clave clave
    db_sql <<SQL && ok "Usuario '$u'@'$host' creado con $priv sobre $bd"
CREATE USER IF NOT EXISTS '$u'@'$host' IDENTIFIED BY '$(sql_escapar "$clave")';
GRANT $priv ON \`$bd\`.* TO '$u'@'$host';
FLUSH PRIVILEGES;
SQL
}

db_listar_usuarios() {
    local u
    db_disponible || return 1
    echo "SELECT User, Host, account_locked AS bloqueado, password_last_changed AS clave_cambiada
          FROM mysql.user WHERE User NOT LIKE 'mysql.%' ORDER BY User;" | db_sql -t
    read -rp "Ver permisos de un usuario (usuario@host, ENTER para omitir): " u
    [[ -z $u ]] && return 0
    [[ $u =~ ^([A-Za-z0-9_]+)@([A-Za-z0-9._%-]+)$ ]] || { error "Formato: usuario@host"; return 1; }
    echo "SHOW GRANTS FOR '${BASH_REMATCH[1]}'@'${BASH_REMATCH[2]}';" | db_sql -t
}

db_cambiar_clave() {
    local u host clave
    db_disponible || return 1
    leer_no_vacio u "Usuario de BD"
    validar_identificador "$u" || { error "Nombre inválido"; return 1; }
    read -rp "Host [$IP_APP]: " host; host=${host:-$IP_APP}
    validar_host_sql "$host" || { error "Host inválido"; return 1; }
    leer_clave clave
    echo "ALTER USER '$u'@'$host' IDENTIFIED BY '$(sql_escapar "$clave")';" | db_sql \
        && ok "Contraseña de '$u'@'$host' cambiada (actualice el .env de la aplicación que lo usa)"
}

db_eliminar_usuario() {
    local u host
    db_disponible || return 1
    leer_no_vacio u "Usuario de BD a eliminar"
    validar_identificador "$u" || { error "Nombre inválido"; return 1; }
    [[ $u == root ]] && { error "No se puede eliminar root"; return 1; }
    read -rp "Host [$IP_APP]: " host; host=${host:-$IP_APP}
    validar_host_sql "$host" || { error "Host inválido"; return 1; }
    confirmar "¿Eliminar '$u'@'$host'?" || return 0
    echo "DROP USER '$u'@'$host'; FLUSH PRIVILEGES;" | db_sql && ok "Usuario de BD '$u'@'$host' eliminado"
}

db_mantenimiento() {
    local bd
    db_disponible || return 1
    requerir_comando mysqlcheck || return 1
    read -rp "Base [$DB_NOMBRE]: " bd; bd=${bd:-$DB_NOMBRE}
    validar_identificador "$bd" || { error "Nombre inválido"; return 1; }
    echo "Verificando tablas de $bd ..."
    mysqlcheck --defaults-extra-file="$DB_CRED" --check "$bd" | grep -v ' OK$'
    if confirmar "¿Optimizar las tablas (puede bloquearlas unos segundos)?"; then
        mysqlcheck --defaults-extra-file="$DB_CRED" --optimize "$bd" >/dev/null && ok "Tablas de $bd optimizadas"
    fi
    ok "Verificación de $bd terminada"
}

db_restaurar() {
    local archivos=() elegido bd
    db_disponible || return 1
    mapfile -t archivos < <(find "$DIR_RESPALDOS/bd" -maxdepth 1 -name '*.sql.gz' 2>/dev/null | sort)
    (( ${#archivos[@]} )) || { aviso "No hay respaldos de base de datos en $DIR_RESPALDOS/bd"; return 1; }
    PS3="Número de respaldo: "
    select elegido in "${archivos[@]}"; do [[ -n $elegido ]] && break; done
    [[ -n $elegido ]] || { aviso "Selección cancelada"; return 1; }

    if [[ -f $elegido.sha256 ]] && ! ( cd "$(dirname "$elegido")" && sha256sum -c --quiet "$(basename "$elegido").sha256" ); then
        error "El respaldo no pasó la verificación de integridad"; return 1
    fi
    [[ $(basename "$elegido") =~ ^(.+)_(antes-restaurar_|antes-eliminar_)?[0-9]{8}_[0-9]{6}\.sql\.gz$ ]] \
        || { error "Nombre de respaldo no reconocido"; return 1; }
    bd=${BASH_REMATCH[1]}
    aviso "Se reemplazará el contenido actual de la base $bd."
    confirmar "¿Continuar? (antes se respalda el estado actual)" || return 0
    respaldo_bd "$bd" antes-restaurar || aviso "No se pudo respaldar el estado actual (¿la base no existe?)"
    if gunzip -c "$elegido" | db_sql; then
        ok "Base $bd restaurada desde $(basename "$elegido")"
    else
        error "Falló la restauración"
    fi
}

db_consola() {
    db_disponible || return 1
    echo "Escriba 'exit' para salir de la consola SQL."
    log INFO "Sesión de consola SQL en $DB_NOMBRE"
    mysql --defaults-extra-file="$DB_CRED" "$DB_NOMBRE"
}

# carga grum.sql en una base nueva y, si se elige, los datos de prueba; rutas va antes que incidencias porque crea incidencias con ID fijo
db_cargar_inicial() {
    local dir f
    local archivos=(grum.sql)
    db_disponible || return 1
    validar_identificador "$DB_NOMBRE" || { error "Nombre de base inválido: $DB_NOMBRE"; return 1; }
    read -rp "Carpeta con los .sql del proyecto (database/ del repositorio) [$DIR_SQL_PROYECTO]: " dir
    dir=${dir:-$DIR_SQL_PROYECTO}
    [[ -r $dir/grum.sql ]] || { error "No se encuentra $dir/grum.sql"; return 1; }
    if [[ -n $(echo "SHOW DATABASES LIKE '$DB_NOMBRE';" | db_sql -N) ]]; then
        error "La base $DB_NOMBRE ya existe: elimínela antes (se respalda) o use 'Restaurar'"; return 1
    fi
    confirmar "¿Cargar también los datos de prueba (usuarios, instalaciones, contenedores, rutas e incidencias)?" \
        && archivos+=(grum-datos-iniciales-prueba.sql grum-usuarios-prueba.sql grum-instalaciones-prueba.sql
                      grum-contenedores-prueba.sql grum-rutas-prueba.sql grum-incidencias-prueba.sql)
    for f in "${archivos[@]}"; do
        [[ -r $dir/$f ]] || { error "Falta $dir/$f"; return 1; }
    done
    for f in "${archivos[@]}"; do
        echo "Cargando $f ..."
        db_sql --default-character-set=utf8mb4 < "$dir/$f" 2>>"$LOG_ADMIN" \
            || { error "Falló la carga de $f (ver $LOG_ADMIN); elimine la base y vuelva a cargarla"; return 1; }
    done
    ok "Base $DB_NOMBRE cargada desde $dir (${#archivos[@]} archivos)"
}
