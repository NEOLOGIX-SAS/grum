#!/usr/bin/env bash

SCRIPT_DIR=$(cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")" && pwd)
CONFIG="$SCRIPT_DIR/config/grum.conf"
MODULOS="comun usuarios grupos respaldos redes basedatos firewall logs contenedores"

[[ -r $CONFIG ]] || { echo "No se encuentra la configuración $CONFIG" >&2; exit 1; }
# shellcheck source=config/grum.conf
source "$CONFIG"
[[ $SERVIDOR_ROL =~ ^(unico|app|bd|respaldo)$ ]] \
    || { echo "SERVIDOR_ROL inválido en $CONFIG: '$SERVIDOR_ROL' (unico, app, bd o respaldo)" >&2; exit 1; }

# comun va primero porque los demás módulos usan sus funciones
for modulo in $MODULOS; do
    # shellcheck source=/dev/null
    source "$SCRIPT_DIR/modulos/$modulo.sh" || { echo "No se pudo cargar el módulo $modulo" >&2; exit 1; }
done

menu_principal() {
    local op
    while true; do
        titulo "MENÚ PRINCIPAL (servidor $SERVIDOR_ROL: $(hostname -s))"
        cat <<EOF
  1) Gestión de usuarios
  2) Gestión de grupos
  3) Gestión de respaldos
  4) Gestión de redes y SSH
  5) Gestión de bases de datos
  6) Gestión de firewall
  7) Gestión de logs
  8) Gestión de contenedores
  0) Salir
EOF
        read -rp "Opción: " op
        case $op in
            1) menu_usuarios ;;
            2) menu_grupos ;;
            3) menu_respaldos ;;
            4) menu_redes ;;
            5) menu_basedatos ;;
            6) menu_firewall ;;
            7) menu_logs ;;
            8) menu_contenedores ;;
            0) log INFO "Fin de sesión del menú"; exit 0 ;;
            *) aviso "Opción inválida"; pausa ;;
        esac
    done
}

requerir_root
inicializar_logs

# sin parámetros abre el menú; --respaldo-auto es la tarea diaria que programa cron
case ${1:-} in
    --respaldo-auto) respaldo_automatico; exit $? ;;
    "") log INFO "Inicio de sesión del menú"; menu_principal ;;
    *) echo "Uso: $0 [--respaldo-auto]" >&2; exit 1 ;;
esac
