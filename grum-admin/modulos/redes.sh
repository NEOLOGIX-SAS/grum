#!/usr/bin/env bash

menu_redes() {
    local op
    while true; do
        titulo "GESTIÓN DE REDES"
        cat <<EOF
  1) Ver interfaces y direcciones IP
  2) Configurar IP estática
  3) Volver a DHCP
  4) Ver rutas y DNS
  5) Probar conectividad
  6) Ver puertos en escucha
  7) Cambiar nombre del servidor (hostname)
  8) Reaplicar configuración de una interfaz
  9) Ver conexiones activas
 10) Probar conexión con los otros servidores del proyecto
 11) Configurar servicio SSH
 12) Estado del servicio SSH
 13) Registrar los servidores del proyecto en /etc/hosts
  0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) red_interfaces ;;
            2) red_ip_estatica ;;
            3) red_dhcp ;;
            4) red_rutas_dns ;;
            5) red_conectividad ;;
            6) red_puertos ;;
            7) red_hostname ;;
            8) red_reaplicar ;;
            9) ss -tunp state established 2>/dev/null | head -40 ;;
           10) red_probar_servidores ;;
           11) red_configurar_ssh ;;
           12) red_estado_ssh ;;
           13) red_hosts_proyecto ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

red_interfaces() {
    echo; echo "${NEGRITA}Interfaces:${NC}"; ip -br address
    if command -v nmcli &>/dev/null; then
        echo; echo "${NEGRITA}Conexiones NetworkManager:${NC}"; nmcli -f NAME,DEVICE,TYPE,STATE connection show
    fi
}

# pide una interfaz y devuelve el nombre de su conexión NetworkManager en $2
red_elegir_interfaz() {
    local __iface __con
    ip -br link | grep -v '^lo '
    read -rp "Interfaz [$INTERFAZ_DEFECTO]: " __iface
    __iface=${__iface:-$INTERFAZ_DEFECTO}
    ip link show "$__iface" &>/dev/null || { error "La interfaz $__iface no existe"; return 1; }
    __con=$(nmcli -g GENERAL.CONNECTION device show "$__iface" 2>/dev/null)
    [[ -n $__con ]] || { error "La interfaz $__iface no tiene conexión de NetworkManager"; return 1; }
    printf -v "$1" '%s' "$__iface"
    printf -v "$2" '%s' "$__con"
}

red_respaldar_config() {
    local dest
    dest="$DIR_RESPALDOS/red/$(date +%Y%m%d_%H%M%S)"
    mkdir -p "$dest"
    cp -a /etc/NetworkManager/system-connections/. "$dest/" 2>/dev/null
    [[ -d /etc/sysconfig/network-scripts ]] && cp -a /etc/sysconfig/network-scripts/ifcfg-* "$dest/" 2>/dev/null
    log INFO "Configuración de red respaldada en $dest"
}

red_ip_estatica() {
    requerir_comando nmcli || return 1
    local iface con ip prefijo gw dns d
    red_elegir_interfaz iface con || return 1

    while true; do leer_no_vacio ip "Dirección IP (ej. 192.168.1.10)"; validar_ip "$ip" && break; aviso "IP inválida"; done
    while true; do
        read -rp "Prefijo de red [24]: " prefijo; prefijo=${prefijo:-24}
        validar_numero "$prefijo" && (( prefijo >= 1 && prefijo <= 32 )) && break; aviso "Prefijo inválido"
    done
    while true; do leer_no_vacio gw "Puerta de enlace (gateway)"; validar_ip "$gw" && break; aviso "IP inválida"; done
    while true; do
        read -rp "Servidores DNS separados por espacio [8.8.8.8 1.1.1.1]: " dns; dns=${dns:-8.8.8.8 1.1.1.1}
        for d in $dns; do validar_ip "$d" || { aviso "DNS inválido: $d"; continue 2; }; done
        break
    done

    echo; echo "Se aplicará en $iface ($con): $ip/$prefijo  gw $gw  dns $dns"
    [[ -n ${SSH_CONNECTION:-} ]] && aviso "Está conectado por SSH: si cambia la IP perderá la sesión."
    confirmar "¿Aplicar?" || return 0

    red_respaldar_config
    if nmcli connection modify "$con" ipv4.method manual ipv4.addresses "$ip/$prefijo" \
            ipv4.gateway "$gw" ipv4.dns "${dns// /,}" connection.autoconnect yes \
       && nmcli connection up "$con" >/dev/null; then
        ok "IP estática $ip/$prefijo configurada en $iface"
    else
        error "No se pudo aplicar la configuración (respaldo en $DIR_RESPALDOS/red)"
    fi
}

red_dhcp() {
    requerir_comando nmcli || return 1
    local iface con
    red_elegir_interfaz iface con || return 1
    confirmar "¿Configurar $iface por DHCP?" || return 0
    red_respaldar_config
    nmcli connection modify "$con" ipv4.method auto ipv4.addresses "" ipv4.gateway "" ipv4.dns "" \
        && nmcli connection up "$con" >/dev/null && ok "$iface configurada por DHCP"
}

red_rutas_dns() {
    echo; echo "${NEGRITA}Tabla de rutas:${NC}"; ip route
    echo; echo "${NEGRITA}DNS (/etc/resolv.conf):${NC}"; grep -E '^(nameserver|search)' /etc/resolv.conf
}

red_conectividad() {
    local gw host puerto
    gw=$(ip route | awk '/^default/ {print $3; exit}')
    echo
    if [[ -n $gw ]]; then
        if ping -c 2 -W 2 "$gw" &>/dev/null; then ok "Gateway $gw responde"; else error "Gateway $gw no responde"; fi
    else
        error "No hay ruta por defecto"
    fi
    if ping -c 2 -W 2 8.8.8.8 &>/dev/null; then ok "Salida a Internet (8.8.8.8)"; else error "Sin salida a Internet"; fi
    if getent hosts github.com &>/dev/null; then ok "Resolución DNS funcionando"; else error "Falla la resolución DNS"; fi

    if confirmar "¿Probar un host y puerto específico?"; then
        leer_no_vacio host "Host o IP"
        leer_no_vacio puerto "Puerto"
        validar_puerto "$puerto" || { error "Puerto inválido"; return 1; }
        if timeout 3 bash -c "</dev/tcp/$host/$puerto" 2>/dev/null; then
            ok "$host:$puerto accesible"
        else
            error "$host:$puerto no accesible"
        fi
    fi
}

red_puertos() {
    echo; printf "${NEGRITA}%s${NC}\n" "Puertos TCP/UDP en escucha:"
    ss -tulpn | awk 'NR==1 || /LISTEN|UNCONN/'
}

red_hostname() {
    local h
    echo "Nombre actual: $(hostnamectl --static 2>/dev/null || hostname)"
    leer_no_vacio h "Nuevo hostname"
    [[ $h =~ ^[a-zA-Z0-9]([a-zA-Z0-9.-]{0,61}[a-zA-Z0-9])?$ ]] || { error "Hostname inválido"; return 1; }
    hostnamectl set-hostname "$h" && ok "Hostname cambiado a $h"
    grep -q "[[:space:]]$h\$" /etc/hosts || echo "127.0.1.1   $h" >> /etc/hosts
}

red_reaplicar() {
    requerir_comando nmcli || return 1
    local iface con
    red_elegir_interfaz iface con || return 1
    nmcli device reapply "$iface" && ok "Configuración de $iface reaplicada"
}

red_probar_servidores() {
    local nombre ip puerto
    echo
    while read -r nombre ip puerto; do
        if ping -c 1 -W 2 "$ip" &>/dev/null; then
            ok "$nombre ($ip) responde al ping"
        else
            error "$nombre ($ip) no responde al ping"
        fi
        if timeout 3 bash -c "</dev/tcp/$ip/$puerto" 2>/dev/null; then
            ok "  $nombre puerto $puerto accesible"
        else
            aviso "  $nombre puerto $puerto no accesible desde este equipo"
        fi
    done <<LISTA
servidor-app $IP_APP 80
servidor-bd $IP_BD 3306
servidor-respaldo $IP_RESPALDO $PUERTO_SSH
LISTA
}

red_hosts_proyecto() {
    local nombre ip
    while read -r nombre ip; do
        sed -i "/[[:space:]]$nombre\$/d" /etc/hosts
        printf '%-15s %s\n' "$ip" "$nombre" >> /etc/hosts
    done <<LISTA
grum-app $IP_APP
grum-bd $IP_BD
grum-respaldo $IP_RESPALDO
LISTA
    ok "Servidores registrados en /etc/hosts (grum-app, grum-bd, grum-respaldo)"
}

# configuración endurecida de SSH en un archivo propio (sshd_config.d/50-grum.conf), validada con sshd -t
red_configurar_ssh() {
    local archivo=/etc/ssh/sshd_config.d/50-grum.conf puerto clave_pw grupos g tmp
    requerir_comando sshd || return 1
    grep -qE '^\s*Include\s+/etc/ssh/sshd_config\.d/\*\.conf' /etc/ssh/sshd_config \
        || { error "sshd_config no incluye sshd_config.d/*.conf"; return 1; }

    read -rp "Puerto SSH [$PUERTO_SSH]: " puerto; puerto=${puerto:-$PUERTO_SSH}
    validar_puerto "$puerto" || { error "Puerto inválido"; return 1; }

    clave_pw=yes
    if confirmar "¿Permitir solo acceso con clave pública (deshabilitar contraseñas)?"; then
        if [[ -n ${SUDO_USER:-} && ! -s $(getent passwd "$SUDO_USER" | cut -d: -f6)/.ssh/authorized_keys ]]; then
            aviso "Su usuario ($SUDO_USER) no tiene authorized_keys: quedaría sin acceso. Se mantienen las contraseñas."
        else
            clave_pw=no
        fi
    fi

    grupos="grum_admin wheel"
    [[ $SERVIDOR_ROL == respaldo ]] && grupos+=" $USUARIO_RESPALDO"
    read -rp "Grupos con acceso SSH [$grupos]: " g; grupos=${g:-$grupos}
    if [[ -n ${SUDO_USER:-} ]] && ! id -nG "$SUDO_USER" | tr ' ' '\n' | grep -qxF -f <(tr ' ' '\n' <<<"$grupos"); then
        error "Su usuario ($SUDO_USER) no está en ninguno de esos grupos: quedaría sin acceso"; return 1
    fi

    tmp=$(mktemp)
    cat > "$tmp" <<CONF
# configuración SSH de GRUM, generada por admin_servidor.sh el $(date '+%F %T')
Port $puerto
PermitRootLogin no
PasswordAuthentication $clave_pw
PubkeyAuthentication yes
PermitEmptyPasswords no
MaxAuthTries 3
LoginGraceTime 30
ClientAliveInterval 300
ClientAliveCountMax 2
X11Forwarding no
AllowGroups $grupos
Banner /etc/issue.net
CONF
    echo; cat "$tmp"; echo
    confirmar "¿Aplicar esta configuración?" || { rm -f "$tmp"; return 0; }

    [[ -f $archivo ]] && cp -a "$archivo" "$archivo.bak"
    install -m 600 "$tmp" "$archivo"; rm -f "$tmp"
    [[ -f /etc/issue.net ]] || echo "Acceso restringido a personal autorizado de $EMPRESA. Toda actividad es registrada." > /etc/issue.net

    if ! sshd -t; then
        error "Configuración inválida: se restaura la anterior"
        if [[ -f $archivo.bak ]]; then mv "$archivo.bak" "$archivo"; else rm -f "$archivo"; fi
        return 1
    fi
    if [[ $puerto != 22 ]]; then
        command -v semanage &>/dev/null && { semanage port -a -t ssh_port_t -p tcp "$puerto" 2>/dev/null \
            || semanage port -m -t ssh_port_t -p tcp "$puerto"; }
        systemctl is-active --quiet firewalld && firewall-cmd --permanent --add-port="$puerto/tcp" >/dev/null && firewall-cmd --reload >/dev/null
        aviso "Actualice PUERTO_SSH=$puerto en grum.conf"
    fi
    systemctl reload sshd 2>/dev/null || systemctl reload ssh
    ok "SSH configurado: puerto $puerto, root deshabilitado, contraseñas=$clave_pw, grupos: $grupos"
    aviso "No cierre esta sesión hasta probar el ingreso desde otra terminal."
}

red_estado_ssh() {
    echo "Servicio: $(systemctl is-active sshd 2>/dev/null || systemctl is-active ssh)"
    echo; echo "${NEGRITA}Configuración efectiva:${NC}"
    sshd -T 2>/dev/null | grep -E '^(port|permitrootlogin|passwordauthentication|pubkeyauthentication|maxauthtries|allowgroups|x11forwarding) '
    echo; echo "${NEGRITA}Sesiones SSH activas:${NC}"; who
}
