#!/usr/bin/env bash

menu_firewall() {
    local op
    while true; do
        titulo "GESTIÓN DE FIREWALL (ufw)"
        cat <<EOF
   1) Estado del firewall
   2) Ver reglas numeradas
   3) Abrir puerto
   4) Cerrar puerto
   5) Permitir servicio
   6) Quitar servicio
   7) Bloquear IP o red
   8) Desbloquear IP o red
   9) Ver IPs bloqueadas
  10) Aplicar configuración base del proyecto
  11) Activar / desactivar ufw
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) fw_estado ;;
            2) fw_activo && fw_ufw status numbered ;;
            3) fw_puerto allow ;;
            4) fw_puerto delete ;;
            5) fw_servicio allow ;;
            6) fw_servicio delete ;;
            7) # shellcheck disable=SC2119
               fw_bloquear_ip ;;
            8) fw_desbloquear_ip ;;
            9) fw_activo && { echo "Reglas de bloqueo:"; fw_ufw status | grep DENY; } ;;
           10) fw_config_base ;;
           11) fw_iniciar_detener ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

# ufw traduce sus mensajes al idioma del sistema; en inglés se pueden leer igual en cualquier instalación
fw_ufw() { LC_ALL=C ufw "$@"; }

fw_esta_activo() { fw_ufw status 2>/dev/null | grep -q '^Status: active'; }

fw_activo() {
    requerir_comando ufw || return 1
    fw_esta_activo || { error "ufw no está activo (opción 11 para activarlo)"; return 1; }
}

fw_estado() {
    requerir_comando ufw || return 1
    echo "Arranque con el sistema: $(systemctl is-enabled ufw 2>/dev/null)"
    fw_ufw status verbose
}

# fw_puerto allow|delete
fw_puerto() {
    local accion=$1 puerto proto
    fw_activo || return 1
    leer_no_vacio puerto "Puerto (1-65535)"
    validar_puerto "$puerto" || { error "Puerto inválido"; return 1; }
    read -rp "Protocolo (tcp/udp) [tcp]: " proto; proto=${proto:-tcp}
    [[ $proto == tcp || $proto == udp ]] || { error "Protocolo inválido"; return 1; }
    if [[ $accion == delete && $puerto == "$PUERTO_SSH" ]]; then
        aviso "Cerrar el puerto $puerto puede dejarlo sin acceso SSH al servidor."
        confirmar "¿Continuar de todos modos?" || return 0
    fi
    if [[ $accion == allow ]]; then
        fw_ufw allow "$puerto/$proto" >/dev/null && ok "Puerto $puerto/$proto abierto"
    else
        fw_ufw delete allow "$puerto/$proto" >/dev/null && ok "Puerto $puerto/$proto cerrado"
    fi || error "No se pudo modificar el puerto $puerto/$proto"
}

# fw_servicio allow|delete; los servicios son los nombres de /etc/services (http, https, ssh, mysql...)
fw_servicio() {
    local accion=$1 s
    fw_activo || return 1
    echo "Reglas actuales:"; fw_ufw status | tail -n +5
    leer_no_vacio s "Servicio (ej. http, https, ssh, mysql)"
    if [[ ! $s =~ ^[a-z0-9-]+$ ]] || ! getent services "$s" >/dev/null; then error "Servicio desconocido: $s"; return 1; fi
    if [[ $accion == delete && $s == ssh ]]; then
        aviso "Quitar ssh puede dejarlo sin acceso remoto."
        confirmar "¿Continuar?" || return 0
    fi
    if [[ $accion == allow ]]; then
        fw_ufw allow "$s" >/dev/null && ok "Servicio $s permitido"
    else
        fw_ufw delete allow "$s" >/dev/null && ok "Servicio $s quitado"
    fi || error "No se pudo modificar el servicio $s"
}

# fw_bloquear_ip [ip]  (puede recibir la IP como parámetro, ej. desde el módulo de logs)
# shellcheck disable=SC2120
fw_bloquear_ip() {
    local ip=${1:-} mi_ip=${SSH_CLIENT%% *}
    fw_activo || return 1
    [[ -n $ip ]] || leer_no_vacio ip "IP o red a bloquear (ej. 203.0.113.5 o 203.0.113.0/24)"
    validar_ip_cidr "$ip" || { error "IP/red inválida"; return 1; }
    if [[ -n $mi_ip && $ip == "$mi_ip" ]]; then error "Esa es la IP de su sesión SSH actual"; return 1; fi
    # va primera, porque ufw aplica la primera regla que coincide; sin reglas previas no hay posición 1 y se agrega al final
    { fw_ufw insert 1 deny from "$ip" >/dev/null 2>&1 || fw_ufw deny from "$ip" >/dev/null; } \
        && ok "IP/red $ip bloqueada"
}

fw_desbloquear_ip() {
    local ip
    fw_activo || return 1
    echo "Bloqueos actuales:"; fw_ufw status | grep DENY
    leer_no_vacio ip "IP o red a desbloquear"
    validar_ip_cidr "$ip" || { error "IP/red inválida"; return 1; }
    fw_ufw delete deny from "$ip" >/dev/null && ok "IP/red $ip desbloqueada"
}

# configuración base según el rol (grum.conf): app y unico abren SSH y sus puertos públicos, bd SSH y el 3306 solo para el servidor app, respaldo solo SSH
fw_config_base() {
    local p puertos
    requerir_comando ufw || return 1
    case $SERVIDOR_ROL in
        app|unico) puertos=$PUERTOS_APP ;;
        bd)       puertos=$PUERTOS_BD ;;
        respaldo) puertos=$PUERTOS_RESPALDO ;;
    esac

    echo "Servidor: $SERVIDOR_ROL"
    echo "  - Todo lo que entra se rechaza, salvo:"
    echo "  - SSH (puerto $PUERTO_SSH)"
    [[ -n $puertos ]] && echo "  - Puertos públicos: $puertos"
    [[ $SERVIDOR_ROL == bd ]] && echo "  - MySQL 3306 solo desde $IP_APP (servidor de aplicaciones)"
    confirmar "¿Aplicar?" || return 0

    fw_ufw default deny incoming >/dev/null
    fw_ufw default allow outgoing >/dev/null
    fw_ufw allow "$PUERTO_SSH/tcp" >/dev/null
    # Docker publica sus puertos por fuera de ufw; abrirlos igual deja registrado qué recibe el servidor
    for p in $puertos; do
        if fw_ufw allow "$p" >/dev/null; then echo "  abierto: $p"; else error "No se pudo abrir $p"; fi
    done
    if [[ $SERVIDOR_ROL == bd ]]; then
        fw_ufw delete allow 3306/tcp &>/dev/null
        fw_ufw allow from "$IP_APP" to any port 3306 proto tcp >/dev/null && echo "  MySQL permitido solo desde $IP_APP"
    fi
    # se activa recién ahora, con SSH ya permitido, para no cortar la sesión actual
    fw_ufw --force enable >/dev/null && ok "Configuración base del firewall ($SERVIDOR_ROL) aplicada"
    fw_ufw status verbose
}

fw_iniciar_detener() {
    requerir_comando ufw || return 1
    if fw_esta_activo; then
        aviso "Desactivar el firewall deja el servidor expuesto."
        confirmar "¿Desactivar ufw?" && fw_ufw disable >/dev/null && aviso "ufw desactivado"
    else
        # sin una regla para SSH, activar ufw cortaría la sesión actual
        fw_ufw allow "$PUERTO_SSH/tcp" >/dev/null
        fw_ufw --force enable >/dev/null && ok "ufw activado (SSH $PUERTO_SSH/tcp permitido) y habilitado en el arranque"
    fi
}
