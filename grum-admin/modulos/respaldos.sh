#!/usr/bin/env bash

menu_respaldos() {
    if [[ $SERVIDOR_ROL == respaldo ]]; then menu_servidor_respaldo; return; fi
    local op
    while true; do
        titulo "GESTIÓN DE RESPALDOS (servidor $SERVIDOR_ROL)"
        cat <<EOF
   1) Respaldo COMPLETO de archivos
   2) Respaldo INCREMENTAL de archivos
   3) Respaldo de la base de datos
   4) Respaldo total (archivos completo + base de datos)
   5) Listar respaldos locales
   6) Verificar integridad (SHA-256)
   7) Restaurar archivos
   8) Enviar respaldos al servidor de respaldo
   9) Traer un respaldo desde el servidor de respaldo
  10) Eliminar respaldos locales antiguos (más de $RETENCION_DIAS días)
  11) Programar respaldos automáticos (cron)
  12) Configurar clave SSH hacia el servidor de respaldo
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) respaldo_archivos completo ;;
            2) respaldo_archivos incremental ;;
            3) respaldo_bd_interactivo ;;
            4) respaldo_archivos completo; respaldo_bd "$DB_NOMBRE" ;;
            5) respaldo_listar ;;
            6) respaldo_verificar ;;
            7) respaldo_restaurar_archivos ;;
            8) respaldo_enviar_remoto ;;
            9) respaldo_traer_remoto ;;
           10) confirmar "¿Eliminar respaldos locales con más de $RETENCION_DIAS días?" && respaldo_limpiar_antiguos ;;
           11) respaldo_programar_cron ;;
           12) respaldo_configurar_ssh ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

preparar_dir_respaldos() {
    mkdir -p "$DIR_RESPALDOS"/{archivos,bd} && chmod 700 "$DIR_RESPALDOS"
}

generar_checksum() {
    ( cd "$(dirname "$1")" && sha256sum "$(basename "$1")" > "$(basename "$1").sha256" )
}

dirs_segun_rol() {
    case $SERVIDOR_ROL in
        bd) echo "$DIRS_A_RESPALDAR_BD" ;;
        *)  echo "$DIRS_A_RESPALDAR_APP" ;;
    esac
}

# respaldo_archivos completo|incremental: con tar --listed-incremental, el completo reinicia el snapshot y cada incremental guarda solo lo que cambió
respaldo_archivos() {
    local tipo=${1:-completo} fecha destino snar d rc
    local rutas=()
    preparar_dir_respaldos || return 1
    snar="$DIR_RESPALDOS/archivos/.snapshot.snar"

    for d in $(dirs_segun_rol); do
        if [[ -e $d ]]; then rutas+=("${d#/}"); else aviso "No existe $d, se omite"; fi
    done
    (( ${#rutas[@]} )) || { error "No hay directorios para respaldar"; return 1; }

    if [[ $tipo == incremental && ! -f $snar ]]; then
        aviso "No hay respaldo completo previo: se realizará uno completo"
        tipo=completo
    fi
    [[ $tipo == completo ]] && rm -f "$snar"

    fecha=$(date +%Y%m%d_%H%M%S)
    destino="$DIR_RESPALDOS/archivos/archivos_${tipo}_${fecha}.tar.gz"
    echo "Creando respaldo $tipo de: ${rutas[*]} ..."
    tar --listed-incremental="$snar" --exclude="${DIR_RESPALDOS#/}" \
        -czpf "$destino" -C / "${rutas[@]}" 2>>"$LOG_ADMIN"
    rc=$?
    # tar devuelve 1 si algún archivo cambió mientras se leía (respaldo igual válido)
    if (( rc > 1 )); then
        error "Falló el respaldo $tipo (código $rc). Ver $LOG_ADMIN"
        rm -f "$destino"; return 1
    fi
    generar_checksum "$destino"
    ok "Respaldo $tipo creado: $destino ($(du -h "$destino" | cut -f1))"
}

# respaldo_bd [base] [etiqueta]  -> base_[etiqueta_]AAAAMMDD_HHMMSS.sql.gz
respaldo_bd() {
    local bd=${1:-$DB_NOMBRE} etiqueta=${2:+$2_} destino
    validar_identificador "$bd" || { error "Nombre de base inválido: $bd"; return 1; }
    preparar_dir_respaldos || return 1
    db_disponible || return 1
    destino="$DIR_RESPALDOS/bd/${bd}_${etiqueta}$(date +%Y%m%d_%H%M%S).sql.gz"
    echo "Respaldando base de datos $bd ..."
    if db_dump "$bd" | gzip > "$destino" && (( $(stat -c %s "$destino") > 100 )); then
        generar_checksum "$destino"
        ok "Respaldo de BD creado: $destino ($(du -h "$destino" | cut -f1))"
    else
        error "Falló el respaldo de la base $bd"
        rm -f "$destino"; return 1
    fi
}

respaldo_bd_interactivo() {
    local bd
    read -rp "Base de datos [$DB_NOMBRE]: " bd
    respaldo_bd "${bd:-$DB_NOMBRE}"
}

respaldo_listar() {
    local sub
    preparar_dir_respaldos
    for sub in archivos bd; do
        echo; echo "${NEGRITA}== $DIR_RESPALDOS/$sub ==${NC}"
        find "$DIR_RESPALDOS/$sub" -maxdepth 1 -type f \( -name '*.tar.gz' -o -name '*.sql.gz' \) \
            -printf '%TY-%Tm-%Td %TH:%TM  %10s bytes  %f\n' | sort
    done
    echo; echo "Espacio total usado: $(du -sh "$DIR_RESPALDOS" | cut -f1)"
    echo "Espacio libre en el disco: $(df -h "$DIR_RESPALDOS" | awk 'NR==2 {print $4}')"
}

# respaldo_verificar [directorio]
respaldo_verificar() {
    local dir=${1:-$DIR_RESPALDOS} f bien=0 mal=0
    while IFS= read -r f; do
        if ( cd "$(dirname "$f")" && sha256sum -c --quiet "$(basename "$f")" 2>/dev/null ); then
            bien=$((bien + 1))
        else
            mal=$((mal + 1)); error "Integridad FALLIDA: ${f%.sha256}"
        fi
    done < <(find "$dir" -type f -name '*.sha256' 2>/dev/null)
    if (( mal == 0 )); then ok "Verificación: $bien respaldos correctos"; else error "Verificación: $bien correctos, $mal con errores"; fi
    (( mal == 0 ))
}

respaldo_restaurar_archivos() {
    local archivos=() elegido destino
    mapfile -t archivos < <(find "$DIR_RESPALDOS/archivos" -maxdepth 1 -name '*.tar.gz' | sort)
    (( ${#archivos[@]} )) || { aviso "No hay respaldos de archivos"; return 1; }
    echo "Respaldos disponibles (para incrementales: restaurar primero el completo y luego cada incremental en orden):"
    PS3="Número de respaldo: "
    select elegido in "${archivos[@]}"; do [[ -n $elegido ]] && break; done
    [[ -n $elegido ]] || { aviso "Selección cancelada"; return 1; }

    if [[ -f $elegido.sha256 ]] && ! ( cd "$(dirname "$elegido")" && sha256sum -c --quiet "$(basename "$elegido").sha256" ); then
        error "El respaldo no pasó la verificación de integridad"; return 1
    fi

    read -rp "Directorio destino [/tmp/restauracion]: " destino
    destino=${destino:-/tmp/restauracion}
    if [[ $destino == / ]]; then
        aviso "Restaurar sobre / sobrescribe los archivos actuales del sistema."
        confirmar "¿Está seguro?" || return 0
    fi
    mkdir -p "$destino"
    if tar --listed-incremental=/dev/null -xzpf "$elegido" -C "$destino"; then
        ok "Restaurado $(basename "$elegido") en $destino"
    else
        error "Falló la restauración"
    fi
}

respaldo_ssh_opts() { echo "-i $CLAVE_SSH -p $PUERTO_SSH -o BatchMode=yes -o ConnectTimeout=10 -o StrictHostKeyChecking=accept-new"; }

respaldo_enviar_remoto() {
    [[ -n $SERVIDOR_RESPALDO ]] || { aviso "No hay servidor de respaldo configurado"; return 1; }
    requerir_comando rsync ssh || return 1
    [[ -f $CLAVE_SSH ]] || { error "No existe la clave $CLAVE_SSH (opción 'Configurar clave SSH')"; return 1; }
    echo "Enviando respaldos a $SERVIDOR_RESPALDO:$DESTINO_REMOTO ..."
    # shellcheck disable=SC2046
    if ssh -n $(respaldo_ssh_opts) "$SERVIDOR_RESPALDO" "mkdir -p '$DESTINO_REMOTO'" 2>>"$LOG_ADMIN" \
       && rsync -az --partial --exclude='.snapshot.snar' -e "ssh $(respaldo_ssh_opts)" \
                "$DIR_RESPALDOS/" "$SERVIDOR_RESPALDO:$DESTINO_REMOTO/" 2>>"$LOG_ADMIN"; then
        ok "Respaldos sincronizados con el servidor de respaldo ($IP_RESPALDO)"
    else
        error "No se pudo enviar al servidor de respaldo (ver $LOG_ADMIN)"; return 1
    fi
}

respaldo_traer_remoto() {
    local lista=() elegido
    requerir_comando rsync ssh || return 1
    # shellcheck disable=SC2046
    mapfile -t lista < <(ssh -n $(respaldo_ssh_opts) "$SERVIDOR_RESPALDO" \
        "cd '$DESTINO_REMOTO' && find . -type f \( -name '*.tar.gz' -o -name '*.sql.gz' \) | sort" 2>/dev/null)
    (( ${#lista[@]} )) || { error "No se encontraron respaldos remotos (o no hay conexión)"; return 1; }
    PS3="Respaldo a traer: "
    select elegido in "${lista[@]}"; do [[ -n $elegido ]] && break; done
    [[ -n $elegido ]] || { aviso "Selección cancelada"; return 1; }
    preparar_dir_respaldos
    if rsync -az -e "ssh $(respaldo_ssh_opts)" \
            "$SERVIDOR_RESPALDO:$DESTINO_REMOTO/${elegido#./}" "$SERVIDOR_RESPALDO:$DESTINO_REMOTO/${elegido#./}.sha256" \
            "$DIR_RESPALDOS/$(dirname "${elegido#./}")/"; then
        ok "Respaldo traído a $DIR_RESPALDOS/${elegido#./}. Restáurelo desde el menú."
    else
        error "No se pudo traer el respaldo"
    fi
}

respaldo_limpiar_antiguos() {
    local dir=${1:-$DIR_RESPALDOS} dias=${2:-$RETENCION_DIAS} n
    n=$(find "$dir" -type f \( -name '*.tar.gz' -o -name '*.sql.gz' -o -name '*.sha256' \) \
            -mtime +"$dias" -print -delete 2>/dev/null | wc -l)
    ok "Limpieza: $n archivos con más de $dias días eliminados de $dir"
}

respaldo_programar_cron() {
    local archivo=/etc/cron.d/grum-respaldos hora minuto descripcion
    [[ -d /etc/cron.d ]] || { error "No existe /etc/cron.d: instale cron (apt install cron)"; return 1; }
    if [[ -f $archivo ]]; then
        echo "Programación actual:"; grep -v '^#' "$archivo"; echo
        if confirmar "¿Eliminar la programación existente?"; then rm -f "$archivo"; ok "Programación eliminada"; return 0; fi
    fi
    read -rp "Hora de ejecución (0-23) [2]: " hora;   hora=${hora:-2}
    read -rp "Minuto (0-59) [30]: " minuto;           minuto=${minuto:-30}
    if ! validar_numero "$hora" || ! validar_numero "$minuto" || (( 10#$hora > 23 || 10#$minuto > 59 )); then
        error "Hora inválida"; return 1
    fi
    case $SERVIDOR_ROL in
        unico)    descripcion="archivos de las aplicaciones (completo día $DIA_RESPALDO_COMPLETO, incremental el resto), volcado diario de MySQL y envío al contenedor de respaldo" ;;
        app)      descripcion="archivos de las aplicaciones (completo día $DIA_RESPALDO_COMPLETO, incremental el resto) y envío al servidor de respaldo" ;;
        bd)       descripcion="volcado diario de MySQL, configuración y envío al servidor de respaldo" ;;
        respaldo) descripcion="retención ($RETENCION_DIAS_REMOTO días) y verificación del repositorio de respaldos" ;;
    esac
    cat > "$archivo" <<EOF
# respaldos automáticos de GRUM ($SERVIDOR_ROL), generado por admin_servidor.sh
# $descripcion
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
$minuto $hora * * * root $SCRIPT_DIR/admin_servidor.sh --respaldo-auto >> $DIR_LOG/respaldo_auto.log 2>&1
EOF
    chmod 644 "$archivo"
    systemctl enable --now cron &>/dev/null
    ok "Tarea automática programada todos los días a las $(printf '%02d:%02d' "$((10#$hora))" "$((10#$minuto))")"
}

respaldo_configurar_ssh() {
    if [[ ! -f $CLAVE_SSH ]]; then
        mkdir -p "$(dirname "$CLAVE_SSH")" && chmod 700 "$(dirname "$CLAVE_SSH")"
        ssh-keygen -q -t ed25519 -N "" -C "respaldos-$(hostname -s)" -f "$CLAVE_SSH" && ok "Clave SSH generada: $CLAVE_SSH"
    fi
    echo
    echo "En el servidor de respaldo ($IP_RESPALDO), entre a:"
    echo "  Respaldos > Autorizar clave de un servidor"
    echo "y pegue esta clave pública:"
    echo
    cat "$CLAVE_SSH.pub"
    echo
    read -rp "Cuando la haya autorizado presione ENTER para probar la conexión..." _
    # shellcheck disable=SC2046
    if ssh -n $(respaldo_ssh_opts) "$SERVIDOR_RESPALDO" true 2>/dev/null; then
        ok "Conexión sin contraseña con el servidor de respaldo funcionando"
    else
        error "La conexión por clave no funciona todavía"
    fi
}

menu_servidor_respaldo() {
    local op
    while true; do
        titulo "SERVIDOR DE RESPALDO"
        cat <<EOF
   1) Preparar este equipo como servidor de respaldo
   2) Autorizar clave de un servidor (app / bd)
   3) Ver claves autorizadas
   4) Estado del repositorio de respaldos
   5) Verificar integridad de todos los respaldos
   6) Aplicar retención (borrar respaldos de más de $RETENCION_DIAS_REMOTO días)
   7) Programar retención y verificación automática (cron)
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) srv_resp_preparar ;;
            2) srv_resp_autorizar_clave ;;
            3) srv_resp_ver_claves ;;
            4) srv_resp_estado ;;
            5) respaldo_verificar "$DIR_REPOSITORIO_RESPALDOS" ;;
            6) confirmar "¿Borrar respaldos con más de $RETENCION_DIAS_REMOTO días?" \
                   && respaldo_limpiar_antiguos "$DIR_REPOSITORIO_RESPALDOS" "$RETENCION_DIAS_REMOTO" ;;
            7) respaldo_programar_cron ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

srv_resp_home() { getent passwd "$USUARIO_RESPALDO" | cut -d: -f6; }

srv_resp_preparar() {
    local u=$USUARIO_RESPALDO
    echo "Se creará el usuario '$u' (sin contraseña, solo acceso por clave SSH)"
    echo "y el repositorio $DIR_REPOSITORIO_RESPALDOS."
    confirmar "¿Continuar?" || return 0
    requerir_comando rsync || { aviso "Instale rsync (apt install rsync)"; return 1; }

    if ! id "$u" &>/dev/null; then
        useradd -m -d "/home/$u" -s /bin/bash -c "Receptor de respaldos GRUM" "$u" || return 1
        ok "Usuario $u creado"
    fi
    passwd -l "$u" &>/dev/null                      # sin login por contraseña
    mkdir -p "$DIR_REPOSITORIO_RESPALDOS"
    chown "$u:$u" "$DIR_REPOSITORIO_RESPALDOS"
    chmod 750 "$DIR_REPOSITORIO_RESPALDOS"
    install -d -m 700 -o "$u" -g "$u" "$(srv_resp_home)/.ssh"
    touch "$(srv_resp_home)/.ssh/authorized_keys"
    chown "$u:$u" "$(srv_resp_home)/.ssh/authorized_keys"; chmod 600 "$(srv_resp_home)/.ssh/authorized_keys"
    ok "Repositorio $DIR_REPOSITORIO_RESPALDOS listo (dueño $u, permisos 750)"

    if command -v ufw &>/dev/null && fw_esta_activo && confirmar "¿Limitar SSH a la red interna $RED_INTERNA?"; then
        fw_ufw allow from "$RED_INTERNA" to any port "$PUERTO_SSH" proto tcp >/dev/null \
            && fw_ufw delete allow "$PUERTO_SSH/tcp" >/dev/null && ok "SSH accesible solo desde $RED_INTERNA"
    fi
    echo "Siguiente paso: en los servidores app y bd usar 'Configurar clave SSH' y autorizarla aquí (opción 2)."
}

srv_resp_autorizar_clave() {
    local clave archivo
    id "$USUARIO_RESPALDO" &>/dev/null || { error "Primero prepare el servidor (opción 1)"; return 1; }
    archivo="$(srv_resp_home)/.ssh/authorized_keys"
    read -rp "Pegue la clave pública (ssh-ed25519 ...): " clave
    [[ $clave =~ ^ssh-(ed25519|rsa)\ [A-Za-z0-9+/=]+(\ [^\"]*)?$ ]] || { error "Formato de clave inválido"; return 1; }
    if grep -qF "$(cut -d' ' -f2 <<<"$clave")" "$archivo"; then aviso "Esa clave ya está autorizada"; return 0; fi
    # restrict: sin terminal, sin reenvío de puertos ni agente; rsync/mkdir siguen funcionando
    echo "restrict $clave" >> "$archivo"
    ok "Clave autorizada: $(awk '{print $NF}' <<<"$clave")"
}

srv_resp_ver_claves() {
    local archivo
    archivo="$(srv_resp_home)/.ssh/authorized_keys"
    [[ -s $archivo ]] || { aviso "No hay claves autorizadas"; return 0; }
    awk '{print NR") " $NF " (" $2 ")"}' "$archivo"
    if confirmar "¿Revocar alguna?"; then
        local n
        read -rp "Número: " n
        validar_numero "$n" && sed -i "${n}d" "$archivo" && ok "Clave $n revocada"
    fi
}

srv_resp_estado() {
    local d ultimo
    [[ -d $DIR_REPOSITORIO_RESPALDOS ]] || { error "No existe $DIR_REPOSITORIO_RESPALDOS (opción 1)"; return 1; }
    echo
    printf "${NEGRITA}%-18s %-8s %-8s %s${NC}\n" "SERVIDOR ORIGEN" "TAMAÑO" "ARCHIVOS" "ÚLTIMO RESPALDO"
    for d in "$DIR_REPOSITORIO_RESPALDOS"/*/; do
        [[ -d $d ]] || continue
        ultimo=$(find "$d" -type f \( -name '*.tar.gz' -o -name '*.sql.gz' \) -printf '%TY-%Tm-%Td %TH:%TM\n' | sort | tail -1)
        printf "%-18s %-8s %-8s %s\n" "$(basename "$d")" "$(du -sh "$d" | cut -f1)" \
            "$(find "$d" -type f \( -name '*.tar.gz' -o -name '*.sql.gz' \) | wc -l)" "${ultimo:-nunca}"
        # alerta si el último respaldo tiene más de 2 días
        if [[ -z $(find "$d" -type f \( -name '*.tar.gz' -o -name '*.sql.gz' \) -mtime -2 | head -1) ]]; then
            aviso "$(basename "$d"): no recibe respaldos hace más de 2 días"
        fi
    done
    echo; echo "Disco: $(df -h "$DIR_REPOSITORIO_RESPALDOS" | awk 'NR==2 {print $3 " usados de " $2 " (" $5 "), libres " $4}')"
}

# ejecutado por cron: admin_servidor.sh --respaldo-auto
respaldo_automatico() {
    local fallos=0
    exec 9>/var/lock/grum-respaldo.lock || { error "No se pudo crear el bloqueo /var/lock/grum-respaldo.lock"; return 1; }
    flock -n 9 || { error "Ya hay un respaldo automático en ejecución"; return 1; }

    log INFO "===== Inicio de tarea automática de respaldo ($SERVIDOR_ROL) ====="
    # con ;;& el rol unico entra en los dos casos: respalda los archivos como app y la base como bd
    case $SERVIDOR_ROL in
        app|unico)
            if [[ $(date +%u) -eq $DIA_RESPALDO_COMPLETO ]]; then
                respaldo_archivos completo || fallos=$((fallos + 1))
            else
                respaldo_archivos incremental || fallos=$((fallos + 1))
            fi ;;&
        bd|unico)
            respaldo_bd "$DB_NOMBRE" || fallos=$((fallos + 1))
            if [[ $SERVIDOR_ROL == bd && $(date +%u) -eq $DIA_RESPALDO_COMPLETO ]]; then
                respaldo_archivos completo || fallos=$((fallos + 1))
            fi ;;
        respaldo)
            respaldo_limpiar_antiguos "$DIR_REPOSITORIO_RESPALDOS" "$RETENCION_DIAS_REMOTO"
            respaldo_verificar "$DIR_REPOSITORIO_RESPALDOS" || fallos=$((fallos + 1))
            log INFO "===== Fin de tarea automática ($fallos fallos) ====="
            (( fallos == 0 )); return ;;
    esac
    respaldo_limpiar_antiguos
    respaldo_enviar_remoto || fallos=$((fallos + 1))
    log INFO "===== Fin de tarea automática ($fallos fallos) ====="
    (( fallos == 0 ))
}
