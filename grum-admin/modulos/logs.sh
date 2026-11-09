#!/usr/bin/env bash

menu_logs() {
    local op
    while true; do
        titulo "GESTIÓN DE LOGS DEL SISTEMA"
        cat <<EOF
   1) Ver log de este script
   2) Errores del sistema (arranque actual)
   3) Intentos fallidos de acceso SSH
   4) Últimos inicios de sesión
   5) Logs de un servicio
   6) Logs de un contenedor Docker
   7) Buscar texto en los logs
   8) Espacio ocupado por los logs
   9) Configurar rotación de logs del script
  10) Generar reporte del sistema
  11) Limpiar journal antiguo
  12) Log de errores y consultas lentas de MySQL
  13) Log de respaldos automáticos
  14) Logs del sistema GRUM (nginx y PHP)
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) logs_script ;;
            2) journalctl -p err -b --no-pager | tail -50 ;;
            3) logs_ssh_fallidos ;;
            4) logs_ingresos ;;
            5) logs_servicio ;;
            6) logs_contenedor ;;
            7) logs_buscar ;;
            8) logs_espacio ;;
            9) logs_rotacion ;;
           10) logs_reporte ;;
           11) logs_limpiar_journal ;;
           12) logs_mysql ;;
           13) logs_respaldos ;;
           14) logs_aplicacion ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

logs_script() {
    local n filtro
    read -rp "Cantidad de líneas [30]: " n; n=${n:-30}
    validar_numero "$n" || n=30
    read -rp "Filtrar por nivel (INFO/WARN/ERROR, ENTER = todos): " filtro
    if [[ -n $filtro ]]; then
        grep -F "[${filtro^^}]" "$LOG_ADMIN" | tail -n "$n"
    else
        tail -n "$n" "$LOG_ADMIN"
    fi
}

logs_ssh_fallidos() {
    local datos ip
    datos=$(journalctl -u ssh --since "7 days ago" --no-pager 2>/dev/null)
    [[ -z $datos && -r /var/log/auth.log ]] && datos=$(cat /var/log/auth.log)
    echo; echo "${NEGRITA}Intentos fallidos por IP (últimos 7 días):${NC}"
    grep -E 'Failed password|Invalid user|authentication failure' <<<"$datos" \
        | grep -oE 'from [0-9]{1,3}(\.[0-9]{1,3}){3}' | awk '{print $2}' \
        | sort | uniq -c | sort -rn | head -15
    echo; echo "${NEGRITA}Usuarios inexistentes probados:${NC}"
    grep -oE 'Invalid user [^ ]+' <<<"$datos" | awk '{print $3}' | sort | uniq -c | sort -rn | head -10

    if confirmar "¿Bloquear alguna de estas IP en el firewall?"; then
        leer_no_vacio ip "IP a bloquear"
        fw_bloquear_ip "$ip"
    fi
}

logs_ingresos() {
    echo; echo "${NEGRITA}Últimos ingresos correctos:${NC}"; last -n 15 -a 2>/dev/null || echo "(todavía no hay ingresos registrados)"
    # Debian 13 ya no registra los fallidos en btmp (no hay lastb): salen del journal de SSH
    echo; echo "${NEGRITA}Últimos ingresos fallidos:${NC}"
    journalctl -u ssh --since "7 days ago" --no-pager -q 2>/dev/null | grep -E 'Failed password|Invalid user' | tail -10
    echo; echo "${NEGRITA}Usuarios conectados ahora:${NC}"; who
}

logs_servicio() {
    local s n
    leer_no_vacio s "Servicio (ej. ssh, ufw, docker, cron, mysql)"
    read -rp "Cantidad de líneas [50]: " n; n=${n:-50}
    validar_numero "$n" || n=50
    journalctl -u "$s" -n "$n" --no-pager
}

logs_contenedor() {
    local c n
    requerir_comando docker || return 1
    docker ps -a --format 'table {{.Names}}\t{{.Status}}'
    leer_no_vacio c "Contenedor"
    read -rp "Cantidad de líneas [50]: " n; n=${n:-50}
    validar_numero "$n" || n=50
    docker logs --tail "$n" --timestamps "$c"
}

logs_aplicacion() {
    local f encontrado=0 n
    read -rp "Cantidad de líneas por archivo [30]: " n; n=${n:-30}
    validar_numero "$n" || n=30
    for f in "$DIR_APPS"/*/logs/*/*.log; do
        [[ -r $f ]] || continue
        encontrado=1
        echo "${NEGRITA}== $f ==${NC}"; tail -n "$n" "$f"; echo
    done
    (( encontrado )) || aviso "No hay logs de aplicaciones en $DIR_APPS (¿este es el servidor app?)"
}

logs_buscar() {
    local texto horas
    leer_no_vacio texto "Texto a buscar"
    read -rp "Buscar en las últimas N horas [24]: " horas; horas=${horas:-24}
    validar_numero "$horas" || horas=24
    echo "Resultados (máx. 50):"
    journalctl --since "$horas hours ago" --no-pager 2>/dev/null | grep -i -F -- "$texto" | tail -50
    echo "--- En el log del script ---"
    grep -i -F -- "$texto" "$LOG_ADMIN" | tail -20
}

logs_espacio() {
    echo "Journal: $(journalctl --disk-usage 2>/dev/null)"
    echo "Total /var/log: $(du -sh /var/log 2>/dev/null | cut -f1)"
    echo; echo "${NEGRITA}Elementos más grandes en /var/log:${NC}"
    du -sh /var/log/* 2>/dev/null | sort -h | tail -10
}

logs_rotacion() {
    local archivo=/etc/logrotate.d/grum
    cat > "$archivo" <<EOF
$DIR_LOG/*.log {
    weekly
    rotate 8
    compress
    delaycompress
    missingok
    notifempty
    create 0640 root root
}
EOF
    # los logs de nginx y PHP los tienen abiertos los contenedores: se copian y se vacían en lugar de moverse
    [[ $SERVIDOR_ROL == app || $SERVIDOR_ROL == unico ]] && cat >> "$archivo" <<EOF
$DIR_APPS/*/logs/*/*.log {
    weekly
    rotate 8
    compress
    delaycompress
    missingok
    notifempty
    copytruncate
}
EOF
    chmod 644 "$archivo"
    if logrotate -d "$archivo" &>/dev/null; then
        ok "Rotación configurada: semanal, se conservan 8 semanas comprimidas ($archivo)"
    else
        error "La configuración de logrotate tiene errores"
    fi
}

logs_reporte() {
    local reporte
    reporte="$DIR_LOG/reporte_$(hostname)_$(date +%Y%m%d_%H%M%S).txt"
    {
        echo "REPORTE DEL SERVIDOR - $EMPRESA / $PROYECTO"
        echo "Generado: $(date '+%d/%m/%Y %H:%M:%S') por ${SUDO_USER:-root}"
        echo "Servidor: $(hostname) - $(grep PRETTY_NAME /etc/os-release | cut -d'"' -f2) - kernel $(uname -r)"
        echo; echo "== Actividad =="; uptime
        echo; echo "== Memoria =="; free -h
        echo; echo "== Discos =="; df -hT -x tmpfs -x devtmpfs
        echo; echo "== Red =="; ip -br address
        echo; echo "== Servicios con fallas =="; systemctl --failed --no-legend --no-pager
        echo; echo "== Errores últimas 24 h =="; echo "$(journalctl -p err --since '24 hours ago' --no-pager -q 2>/dev/null | wc -l) líneas de error"
        echo; echo "== Intentos SSH fallidos últimas 24 h =="
        journalctl -u ssh --since '24 hours ago' --no-pager 2>/dev/null | grep -c 'Failed password'
        echo; echo "== Últimos ingresos =="; last -n 10 2>/dev/null
        echo; echo "== Firewall =="; LC_ALL=C ufw status verbose 2>/dev/null || echo "ufw no instalado"
        echo; echo "== Rol del servidor =="; echo "$SERVIDOR_ROL"
        echo; echo "== Contenedores =="; docker ps -a --format 'table {{.Names}}\t{{.Status}}' 2>/dev/null || echo "Docker no disponible"
        echo; echo "== Respaldos =="
        find "$DIR_RESPALDOS"/archivos "$DIR_RESPALDOS"/bd -maxdepth 1 -type f \( -name '*.tar.gz' -o -name '*.sql.gz' \) \
            -printf '%TY-%Tm-%Td %TH:%TM  %f\n' 2>/dev/null | sort -r | head -5
    } > "$reporte" 2>&1
    chmod 640 "$reporte"
    ok "Reporte generado: $reporte"
    confirmar "¿Mostrarlo ahora?" && less "$reporte"
}

logs_limpiar_journal() {
    local dias
    read -rp "Conservar los últimos N días [30]: " dias; dias=${dias:-30}
    validar_numero "$dias" || { error "Valor inválido"; return 1; }
    confirmar "¿Eliminar entradas del journal con más de $dias días?" || return 0
    journalctl --vacuum-time="${dias}d" && ok "Journal limpiado (se conservan $dias días)"
}

logs_mysql() {
    local f=/var/log/mysql/error.log encontrado=0
    if [[ -r $f ]]; then
        encontrado=1
        echo "${NEGRITA}== $f (últimos errores y advertencias) ==${NC}"
        grep -E '\[(ERROR|Warning)\]' "$f" | tail -30
    fi
    # en una sola VM, MySQL es un contenedor y escribe su log en la salida de Docker
    if (( ! encontrado )) && docker ps --format '{{.Names}}' 2>/dev/null | grep -qx grum-mysql; then
        encontrado=1
        echo "${NEGRITA}== Contenedor grum-mysql (últimos errores y advertencias) ==${NC}"
        docker logs --tail 500 grum-mysql 2>&1 | grep -E '\[(ERROR|Warning)\]' | tail -30
    fi
    (( encontrado )) || journalctl -u "$DB_SERVICIO" -n 40 --no-pager 2>/dev/null \
        || aviso "No se encontró el log de MySQL (¿este es el servidor de base de datos?)"
    f=$(mysql --defaults-extra-file="$DB_CRED" -Nse "SELECT IF(@@slow_query_log, @@slow_query_log_file, '')" 2>/dev/null)
    if [[ -n $f && -r $f ]]; then
        echo; echo "${NEGRITA}== Consultas lentas ($f) ==${NC}"; tail -30 "$f"
    fi
}

logs_respaldos() {
    local f=$DIR_LOG/respaldo_auto.log
    [[ -r $f ]] || { aviso "Todavía no hay ejecuciones automáticas de respaldo"; return 0; }
    echo "${NEGRITA}Últimas ejecuciones:${NC}"
    grep -E 'Inicio de tarea|Fin de tarea' "$LOG_ADMIN" | tail -14
    echo; echo "${NEGRITA}Errores recientes:${NC}"
    grep -E '\[ERROR\]' "$f" | tail -15
}
