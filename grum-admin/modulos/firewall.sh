#!/usr/bin/env bash

menu_firewall() {
    local op
    while true; do
        titulo "GESTIÓN DE FIREWALL (firewalld)"
        cat <<EOF
   1) Estado del firewall
   2) Ver reglas de la zona activa
   3) Abrir puerto
   4) Cerrar puerto
   5) Permitir servicio
   6) Quitar servicio
   7) Bloquear IP o red
   8) Desbloquear IP o red
   9) Ver IPs bloqueadas
  10) Aplicar configuración base del proyecto
  11) Iniciar / detener firewalld
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) fw_estado ;;
            2) fw_activo && firewall-cmd --list-all ;;
            3) fw_puerto add ;;
            4) fw_puerto remove ;;
            5) fw_servicio add ;;
            6) fw_servicio remove ;;
            7) # shellcheck disable=SC2119
               fw_bloquear_ip ;;
            8) fw_desbloquear_ip ;;
            9) fw_activo && { echo "Reglas de bloqueo:"; firewall-cmd --list-rich-rules; } ;;
           10) fw_config_base ;;
           11) fw_iniciar_detener ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

fw_activo() {
    requerir_comando firewall-cmd || return 1
    systemctl is-active --quiet firewalld || { error "firewalld no está activo (opción 11 para iniciarlo)"; return 1; }
}

fw_recargar() { firewall-cmd --reload >/dev/null; }

fw_estado() {
    requerir_comando firewall-cmd || return 1
    echo "Servicio firewalld: $(systemctl is-active firewalld) / arranque: $(systemctl is-enabled firewalld 2>/dev/null)"
    if systemctl is-active --quiet firewalld; then
        echo "Zona por defecto:   $(firewall-cmd --get-default-zone)"
        echo "Zonas activas:";    firewall-cmd --get-active-zones
        echo "Puertos abiertos:   $(firewall-cmd --list-ports)"
        echo "Servicios:          $(firewall-cmd --list-services)"
    fi
}

# fw_puerto add|remove
fw_puerto() {
    local accion=$1 puerto proto
    fw_activo || return 1
    leer_no_vacio puerto "Puerto (1-65535)"
    validar_puerto "$puerto" || { error "Puerto inválido"; return 1; }
    read -rp "Protocolo (tcp/udp) [tcp]: " proto; proto=${proto:-tcp}
    [[ $proto == tcp || $proto == udp ]] || { error "Protocolo inválido"; return 1; }
    if [[ $accion == remove && $puerto == 22 ]] && ! firewall-cmd --query-service=ssh &>/dev/null; then
        aviso "Cerrar el puerto 22 puede dejarlo sin acceso SSH al servidor."
        confirmar "¿Continuar de todos modos?" || return 0
    fi
    if firewall-cmd --permanent "--${accion}-port=$puerto/$proto" >/dev/null && fw_recargar; then
        if [[ $accion == add ]]; then ok "Puerto $puerto/$proto abierto"; else ok "Puerto $puerto/$proto cerrado"; fi
    else
        error "No se pudo modificar el puerto $puerto/$proto"
    fi
}

# fw_servicio add|remove
fw_servicio() {
    local accion=$1 s
    fw_activo || return 1
    echo "Servicios habilitados: $(firewall-cmd --list-services)"
    leer_no_vacio s "Servicio (ej. http, https, ssh, mysql)"
    firewall-cmd --get-services | tr ' ' '\n' | grep -qx "$s" || { error "Servicio desconocido: $s"; return 1; }
    if [[ $accion == remove && $s == ssh ]]; then
        aviso "Quitar ssh puede dejarlo sin acceso remoto."
        confirmar "¿Continuar?" || return 0
    fi
    firewall-cmd --permanent "--${accion}-service=$s" >/dev/null && fw_recargar \
        && ok "Servicio $s $([[ $accion == add ]] && echo permitido || echo quitado)"
}

fw_regla_bloqueo() { echo "rule family=\"ipv4\" source address=\"$1\" drop"; }

# fw_bloquear_ip [ip]  (puede recibir la IP como parámetro, ej. desde el módulo de logs)
# shellcheck disable=SC2120
fw_bloquear_ip() {
    local ip=${1:-} mi_ip=${SSH_CLIENT%% *}
    fw_activo || return 1
    [[ -n $ip ]] || leer_no_vacio ip "IP o red a bloquear (ej. 203.0.113.5 o 203.0.113.0/24)"
    validar_ip_cidr "$ip" || { error "IP/red inválida"; return 1; }
    if [[ -n $mi_ip && $ip == "$mi_ip" ]]; then error "Esa es la IP de su sesión SSH actual"; return 1; fi
    firewall-cmd --permanent --add-rich-rule="$(fw_regla_bloqueo "$ip")" >/dev/null && fw_recargar \
        && ok "IP/red $ip bloqueada"
}

fw_desbloquear_ip() {
    local ip
    fw_activo || return 1
    echo "Bloqueos actuales:"; firewall-cmd --list-rich-rules | grep drop
    leer_no_vacio ip "IP o red a desbloquear"
    validar_ip_cidr "$ip" || { error "IP/red inválida"; return 1; }
    firewall-cmd --permanent --remove-rich-rule="$(fw_regla_bloqueo "$ip")" >/dev/null && fw_recargar \
        && ok "IP/red $ip desbloqueada"
}

# configuración base según el rol (grum.conf): app abre SSH y sus puertos públicos, bd SSH y el 3306 solo para el servidor app, respaldo solo SSH
fw_config_base() {
    local p puertos regla_mysql
    fw_activo || return 1
    case $SERVIDOR_ROL in
        app)      puertos=$PUERTOS_APP ;;
        bd)       puertos=$PUERTOS_BD ;;
        respaldo) puertos=$PUERTOS_RESPALDO ;;
    esac
    regla_mysql="rule family=\"ipv4\" source address=\"$IP_APP\" port port=\"3306\" protocol=\"tcp\" accept"

    echo "Servidor: $SERVIDOR_ROL"
    echo "  - SSH (puerto $PUERTO_SSH)"
    [[ -n $puertos ]] && echo "  - Puertos públicos: $puertos"
    [[ $SERVIDOR_ROL == bd ]] && echo "  - MySQL 3306 solo desde $IP_APP (servidor de aplicaciones)"
    confirmar "¿Aplicar?" || return 0

    if [[ $PUERTO_SSH == 22 ]]; then
        firewall-cmd --permanent --add-service=ssh >/dev/null
    else
        firewall-cmd --permanent --add-port="$PUERTO_SSH/tcp" >/dev/null
    fi
    for p in $puertos; do
        if firewall-cmd --permanent --add-port="$p" >/dev/null; then echo "  abierto: $p"; else error "No se pudo abrir $p"; fi
    done
    if [[ $SERVIDOR_ROL == bd ]]; then
        firewall-cmd --permanent --remove-service=mysql &>/dev/null
        firewall-cmd --permanent --remove-port=3306/tcp &>/dev/null
        firewall-cmd --permanent --add-rich-rule="$regla_mysql" >/dev/null && echo "  MySQL permitido solo desde $IP_APP"
    fi
    # servicios que no se usan en ningún servidor del proyecto
    firewall-cmd --permanent --remove-service=cockpit &>/dev/null
    firewall-cmd --permanent --remove-service=dhcpv6-client &>/dev/null
    fw_recargar && ok "Configuración base del firewall ($SERVIDOR_ROL) aplicada"
    firewall-cmd --list-all
}

fw_iniciar_detener() {
    requerir_comando firewall-cmd || return 1
    if systemctl is-active --quiet firewalld; then
        aviso "Detener el firewall deja el servidor expuesto."
        confirmar "¿Detener firewalld?" && systemctl stop firewalld && aviso "firewalld detenido"
    else
        systemctl enable --now firewalld && ok "firewalld iniciado y habilitado en el arranque"
    fi
}
