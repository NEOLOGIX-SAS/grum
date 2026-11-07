#!/usr/bin/env bash

menu_grupos() {
    local op
    while true; do
        titulo "GESTIÓN DE GRUPOS"
        cat <<EOF
  1) Crear grupo
  2) Eliminar grupo
  3) Agregar usuario a un grupo
  4) Quitar usuario de un grupo
  5) Listar grupos
  6) Ver miembros de un grupo
  7) Crear directorio compartido para un grupo
  8) Otorgar / quitar permisos sudo a un grupo
  9) Crear grupos base del proyecto
  0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) grupo_crear ;;
            2) grupo_eliminar ;;
            3) grupo_agregar_usuario ;;
            4) grupo_quitar_usuario ;;
            5) grupo_listar ;;
            6) grupo_miembros ;;
            7) grupo_directorio_compartido ;;
            8) grupo_sudo ;;
            9) grupo_crear_base ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

grupo_existe() { getent group "$1" >/dev/null; }

grupo_protegido() {
    local gid
    gid=$(getent group "$1" | cut -d: -f3) || return 1
    (( gid < UID_MIN ))
}

grupo_crear() {
    local g
    leer_no_vacio g "Nombre del grupo"
    validar_nombre "$g" || { error "Nombre de grupo inválido"; return 1; }
    grupo_existe "$g" && { error "El grupo $g ya existe"; return 1; }
    groupadd "$g" && ok "Grupo $g creado (GID $(getent group "$g" | cut -d: -f3))"
}

grupo_eliminar() {
    local g gid principales
    leer_no_vacio g "Grupo a eliminar"
    grupo_existe "$g" || { error "El grupo $g no existe"; return 1; }
    grupo_protegido "$g" && { error "$g es un grupo del sistema y está protegido"; return 1; }
    gid=$(getent group "$g" | cut -d: -f3)
    principales=$(awk -F: -v gid="$gid" '$4==gid {print $1}' /etc/passwd | xargs)
    if [[ -n $principales ]]; then
        error "Es el grupo principal de: $principales. Cambie su grupo principal antes."; return 1
    fi
    confirmar "¿Confirma eliminar el grupo $g?" || return 0
    groupdel "$g" && ok "Grupo $g eliminado"
    [[ -f /etc/sudoers.d/grum_$g ]] && rm -f "/etc/sudoers.d/grum_$g" && ok "Permisos sudo del grupo eliminados"
}

grupo_agregar_usuario() {
    local u g
    leer_no_vacio u "Usuario"
    id "$u" &>/dev/null || { error "El usuario $u no existe"; return 1; }
    leer_no_vacio g "Grupo"
    grupo_existe "$g" || { error "El grupo $g no existe"; return 1; }
    if id -nG "$u" | tr ' ' '\n' | grep -qx "$g"; then aviso "$u ya pertenece a $g"; return 0; fi
    gpasswd -a "$u" "$g" >/dev/null && ok "Usuario $u agregado al grupo $g"
}

grupo_quitar_usuario() {
    local u g
    leer_no_vacio u "Usuario"
    leer_no_vacio g "Grupo"
    grupo_existe "$g" || { error "El grupo $g no existe"; return 1; }
    gpasswd -d "$u" "$g" >/dev/null && ok "Usuario $u quitado del grupo $g"
}

grupo_listar() {
    echo
    printf "${NEGRITA}%-22s %-7s %s${NC}\n" "GRUPO" "GID" "MIEMBROS"
    getent group | awk -F: -v min="$UID_MIN" '$3>=min && $3<65534 {printf "%-22s %-7s %s\n",$1,$3,$4}'
}

grupo_miembros() {
    local g gid
    leer_no_vacio g "Grupo"
    grupo_existe "$g" || { error "El grupo $g no existe"; return 1; }
    gid=$(getent group "$g" | cut -d: -f3)
    echo "Miembros secundarios: $(getent group "$g" | cut -d: -f4 | tr ',' ' ')"
    echo "Como grupo principal: $(awk -F: -v gid="$gid" '$4==gid {print $1}' /etc/passwd | xargs)"
}

# directorio con setgid (2770): todo lo creado dentro pertenece al grupo
grupo_directorio_compartido() {
    local g dir
    leer_no_vacio g "Grupo"
    grupo_existe "$g" || { error "El grupo $g no existe"; return 1; }
    dir="$DIR_COMPARTIDOS/$g"
    mkdir -p "$dir" || return 1
    chown root:"$g" "$dir"
    chmod 2770 "$dir"
    ok "Directorio compartido $dir (dueño root:$g, permisos 2770 con setgid)"
}

grupo_sudo() {
    local g archivo tmp
    leer_no_vacio g "Grupo"
    grupo_existe "$g" || { error "El grupo $g no existe"; return 1; }
    archivo="/etc/sudoers.d/grum_$g"
    if [[ -f $archivo ]]; then
        echo "El grupo $g TIENE permisos sudo."
        confirmar "¿Quitárselos?" && rm -f "$archivo" && ok "Permisos sudo quitados a $g"
        return 0
    fi
    confirmar "¿Otorgar permisos sudo completos al grupo $g?" || return 0
    tmp=$(mktemp)
    echo "%$g ALL=(ALL) ALL" > "$tmp"
    if visudo -cf "$tmp" >/dev/null; then     # validar sintaxis antes de instalar
        install -m 440 -o root -g root "$tmp" "$archivo" && ok "Permisos sudo otorgados a $g"
    else
        error "La regla sudo no es válida; no se aplicó"
    fi
    rm -f "$tmp"
}

grupo_crear_base() {
    local g
    for g in $GRUPOS_BASE; do
        if grupo_existe "$g"; then
            echo "  ya existe: $g"
        else
            groupadd "$g" && ok "Grupo $g creado"
        fi
    done
}
