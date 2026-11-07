#!/usr/bin/env bash

menu_usuarios() {
    local op
    while true; do
        titulo "GESTIÓN DE USUARIOS"
        cat <<EOF
  1) Crear usuario
  2) Eliminar usuario
  3) Modificar usuario
  4) Cambiar contraseña
  5) Bloquear / desbloquear usuario
  6) Política de expiración de contraseña
  7) Listar usuarios del sistema
  8) Ver información de un usuario
  9) Alta masiva desde archivo CSV
  0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) usuario_crear ;;
            2) usuario_eliminar ;;
            3) usuario_modificar ;;
            4) usuario_cambiar_clave ;;
            5) usuario_bloqueo ;;
            6) usuario_expiracion ;;
            7) usuario_listar ;;
            8) usuario_info ;;
            9) usuario_alta_masiva ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

usuario_existe() { id "$1" &>/dev/null; }

# los usuarios del sistema (root o UID < UID_MIN) no se pueden eliminar ni modificar
usuario_protegido() {
    local uid
    uid=$(id -u "$1" 2>/dev/null) || return 1
    [[ $1 == root ]] || (( uid < UID_MIN ))
}

# pide un usuario existente y no protegido; lo deja en la variable indicada
pedir_usuario_gestionable() {
    local __u
    leer_no_vacio __u "Usuario"
    if ! usuario_existe "$__u"; then error "El usuario $__u no existe"; return 1; fi
    if usuario_protegido "$__u"; then error "$__u es un usuario del sistema y está protegido"; return 1; fi
    printf -v "$1" '%s' "$__u"
}

usuario_crear() {
    local nombre comentario grupo clave
    local opts=(-m -s /bin/bash)
    leer_no_vacio nombre "Nombre de usuario"
    if ! validar_nombre "$nombre"; then
        error "Nombre inválido: minúsculas, números, _ o - (máx. 32, sin empezar con número)"; return 1
    fi
    if usuario_existe "$nombre"; then error "El usuario $nombre ya existe"; return 1; fi

    read -rp "Nombre completo / descripción: " comentario
    read -rp "Grupo secundario (ENTER para ninguno): " grupo
    if [[ -n $grupo ]] && ! getent group "$grupo" >/dev/null; then
        if confirmar "El grupo $grupo no existe. ¿Crearlo?"; then
            groupadd "$grupo" || { error "No se pudo crear el grupo $grupo"; return 1; }
        else
            grupo=""
        fi
    fi
    [[ -n $comentario ]] && opts+=(-c "$comentario")
    [[ -n $grupo ]] && opts+=(-G "$grupo")

    if ! useradd "${opts[@]}" "$nombre"; then error "No se pudo crear el usuario $nombre"; return 1; fi
    leer_clave clave
    if printf '%s:%s\n' "$nombre" "$clave" | chpasswd; then
        chage -d 0 "$nombre"    # obliga a cambiar la contraseña en el primer ingreso
        ok "Usuario $nombre creado${grupo:+ (grupo $grupo)}. Deberá cambiar la contraseña al ingresar."
    else
        error "Usuario creado pero falló la asignación de contraseña"
    fi
}

usuario_eliminar() {
    local nombre opts=() destino
    pedir_usuario_gestionable nombre || return 1
    if [[ $nombre == "${SUDO_USER:-}" ]]; then error "No puede eliminar su propio usuario"; return 1; fi

    if confirmar "¿Eliminar también su directorio personal?"; then
        opts+=(-r)
        if confirmar "¿Respaldar el directorio personal antes de borrarlo?"; then
            mkdir -p "$DIR_RESPALDOS/usuarios_eliminados" && chmod 700 "$DIR_RESPALDOS/usuarios_eliminados"
            destino="$DIR_RESPALDOS/usuarios_eliminados/${nombre}_$(date +%Y%m%d_%H%M%S).tar.gz"
            tar -czpf "$destino" -C / "$(getent passwd "$nombre" | cut -d: -f6 | sed 's|^/||')" 2>/dev/null \
                && ok "Directorio respaldado en $destino"
        fi
    fi
    confirmar "¿Confirma eliminar el usuario $nombre?" || { aviso "Operación cancelada"; return 0; }

    pkill -KILL -u "$nombre" 2>/dev/null
    if userdel "${opts[@]}" "$nombre"; then
        ok "Usuario $nombre eliminado"
    else
        error "No se pudo eliminar el usuario $nombre"
    fi
}

usuario_modificar() {
    local nombre op valor nuevo
    pedir_usuario_gestionable nombre || return 1
    echo
    echo "  1) Cambiar descripción"
    echo "  2) Cambiar shell"
    echo "  3) Cambiar grupo principal"
    echo "  4) Renombrar usuario"
    read -rp "Opción: " op
    case $op in
        1) read -rp "Nueva descripción: " valor
           usermod -c "$valor" "$nombre" && ok "Descripción de $nombre actualizada" ;;
        2) echo "Shells disponibles:"; grep -v '^#' /etc/shells
           leer_no_vacio valor "Nueva shell"
           if grep -qx "$valor" /etc/shells; then
               usermod -s "$valor" "$nombre" && ok "Shell de $nombre cambiada a $valor"
           else
               error "Shell no válida"
           fi ;;
        3) leer_no_vacio valor "Nuevo grupo principal"
           if getent group "$valor" >/dev/null; then
               usermod -g "$valor" "$nombre" && ok "Grupo principal de $nombre: $valor"
           else
               error "El grupo $valor no existe"
           fi ;;
        4) leer_no_vacio nuevo "Nuevo nombre de usuario"
           if ! validar_nombre "$nuevo" || usuario_existe "$nuevo"; then
               error "Nombre inválido o ya existente"; return 1
           fi
           if pgrep -u "$nombre" >/dev/null; then error "El usuario tiene procesos activos; cierre su sesión primero"; return 1; fi
           usermod -l "$nuevo" -d "/home/$nuevo" -m "$nombre" && ok "Usuario $nombre renombrado a $nuevo" ;;
        *) aviso "Opción inválida" ;;
    esac
}

usuario_cambiar_clave() {
    local nombre clave
    pedir_usuario_gestionable nombre || return 1
    leer_clave clave
    if printf '%s:%s\n' "$nombre" "$clave" | chpasswd; then
        confirmar "¿Obligar a cambiarla en el próximo ingreso?" && chage -d 0 "$nombre"
        ok "Contraseña de $nombre actualizada"
    else
        error "No se pudo cambiar la contraseña"
    fi
}

usuario_bloqueo() {
    local nombre estado
    pedir_usuario_gestionable nombre || return 1
    estado=$(passwd -S "$nombre" 2>/dev/null | awk '{print $2}')
    if [[ $estado == L || $estado == LK ]]; then
        echo "El usuario $nombre está BLOQUEADO."
        if confirmar "¿Desbloquearlo?"; then
            usermod -U "$nombre" && chage -E -1 "$nombre" && ok "Usuario $nombre desbloqueado"
        fi
    else
        echo "El usuario $nombre está ACTIVO."
        if confirmar "¿Bloquearlo?"; then
            # -L bloquea la contraseña; -E 0 expira la cuenta (bloquea también acceso por clave SSH)
            usermod -L "$nombre" && chage -E 0 "$nombre" && pkill -KILL -u "$nombre" 2>/dev/null
            ok "Usuario $nombre bloqueado"
        fi
    fi
}

usuario_expiracion() {
    local nombre max aviso_d inactivo
    pedir_usuario_gestionable nombre || return 1
    echo "Configuración actual:"; chage -l "$nombre"; echo
    read -rp "Días máximos de validez de la contraseña [90]: " max;      max=${max:-90}
    read -rp "Días de aviso antes de expirar [7]: " aviso_d;             aviso_d=${aviso_d:-7}
    read -rp "Días de inactividad tras expirar antes de bloquear [30]: " inactivo; inactivo=${inactivo:-30}
    if ! validar_numero "$max" || ! validar_numero "$aviso_d" || ! validar_numero "$inactivo"; then
        error "Los valores deben ser números enteros"; return 1
    fi
    chage -M "$max" -W "$aviso_d" -I "$inactivo" "$nombre" \
        && ok "Política aplicada a $nombre: máx $max días, aviso $aviso_d, inactividad $inactivo"
}

usuario_listar() {
    echo
    printf "${NEGRITA}%-16s %-7s %-26s %-22s %s${NC}\n" "USUARIO" "UID" "DESCRIPCIÓN" "HOME" "SHELL"
    awk -F: -v min="$UID_MIN" '$3>=min && $3<65534 {printf "%-16s %-7s %-26s %-22s %s\n",$1,$3,substr($5,1,25),$6,$7}' /etc/passwd
    echo
    echo "Total: $(awk -F: -v min="$UID_MIN" '$3>=min && $3<65534' /etc/passwd | wc -l) usuarios"
}

usuario_info() {
    local nombre home
    leer_no_vacio nombre "Usuario"
    usuario_existe "$nombre" || { error "El usuario $nombre no existe"; return 1; }
    home=$(getent passwd "$nombre" | cut -d: -f6)
    echo
    echo "${NEGRITA}Identidad:${NC}  $(id "$nombre")"
    echo "${NEGRITA}Estado:${NC}     $(passwd -S "$nombre" 2>/dev/null)"
    echo "${NEGRITA}Home:${NC}       $home ($(du -sh "$home" 2>/dev/null | cut -f1))"
    echo "${NEGRITA}Procesos:${NC}   $(pgrep -c -u "$nombre" 2>/dev/null || echo 0)"
    echo; echo "${NEGRITA}Contraseña:${NC}"; chage -l "$nombre"
    echo; echo "${NEGRITA}Últimos ingresos:${NC}"; last -n 5 "$nombre" 2>/dev/null | head -5
}

# formato del CSV (separador ;): usuario;nombre completo;grupo
usuario_alta_masiva() {
    local archivo salida u c g clave creados=0 fallidos=0
    local opts
    leer_no_vacio archivo "Ruta del archivo CSV (usuario;nombre completo;grupo)"
    [[ -r $archivo ]] || { error "No se puede leer $archivo"; return 1; }

    salida="/root/altas_$(date +%Y%m%d_%H%M%S).txt"
    ( umask 077; echo "usuario;contraseña_inicial" > "$salida" )

    while IFS=';' read -r u c g || [[ -n $u ]]; do
        u=${u//$'\r'/}; c=${c//$'\r'/}; g=${g//$'\r'/}
        [[ -z $u || $u == \#* || $u == usuario ]] && continue
        if ! validar_nombre "$u" || usuario_existe "$u"; then
            aviso "Omitido: $u (nombre inválido o ya existe)"; fallidos=$((fallidos + 1)); continue
        fi
        opts=(-m -s /bin/bash)
        [[ -n $c ]] && opts+=(-c "$c")
        if [[ -n $g ]]; then
            getent group "$g" >/dev/null || groupadd "$g"
            opts+=(-G "$g")
        fi
        clave=$(generar_clave 14)
        if useradd "${opts[@]}" "$u" && printf '%s:%s\n' "$u" "$clave" | chpasswd && chage -d 0 "$u"; then
            echo "$u;$clave" >> "$salida"
            echo "  creado: $u"
            creados=$((creados + 1))
        else
            aviso "Falló la creación de $u"; fallidos=$((fallidos + 1))
        fi
    done < "$archivo"

    ok "Alta masiva: $creados creados, $fallidos omitidos/fallidos"
    echo "Contraseñas iniciales en $salida (solo lectura para root). Entréguelas y luego borre el archivo."
}
