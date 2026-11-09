#!/usr/bin/env bash

if [[ -t 1 ]]; then
    ROJO=$'\e[31m'; VERDE=$'\e[32m'; AMARILLO=$'\e[33m'
    AZUL=$'\e[34m'; NEGRITA=$'\e[1m'; NC=$'\e[0m'
else
    ROJO=""; VERDE=""; AMARILLO=""; AZUL=""; NEGRITA=""; NC=""
fi

inicializar_logs() {
    mkdir -p "$DIR_LOG" && chmod 750 "$DIR_LOG"
    touch "$LOG_ADMIN" && chmod 640 "$LOG_ADMIN"
}

# log NIVEL mensaje...
log() {
    local nivel="$1"; shift
    printf '%s [%s] [%s] %s\n' "$(date '+%F %T')" "$nivel" \
        "${SUDO_USER:-${USER:-root}}" "$*" >> "$LOG_ADMIN" 2>/dev/null
}

ok()    { echo "${VERDE}[OK]${NC} $*";        log INFO  "$*"; }
aviso() { echo "${AMARILLO}[AVISO]${NC} $*";  log WARN  "$*"; }
error() { echo "${ROJO}[ERROR]${NC} $*" >&2;  log ERROR "$*"; }

titulo() {
    [[ -t 1 ]] && clear
    echo "${AZUL}${NEGRITA}============================================================${NC}"
    echo "${AZUL}${NEGRITA}  ${EMPRESA} - ${PROYECTO} | $1${NC}"
    echo "${AZUL}${NEGRITA}============================================================${NC}"
}

# sin entrada (Ctrl+D o una tubería que se terminó) los menús repetirían "Opción inválida" para siempre: se cierra la sesión
fin_de_entrada() { echo; log INFO "Fin de sesión del menú (se cerró la entrada)"; exit 0; }

pausa() { echo; read -rp "Presione ENTER para continuar..." _ || fin_de_entrada; }

# confirmar "pregunta" -> 0 si responde s/S
confirmar() {
    local r
    read -rp "$1 [s/N]: " r
    [[ $r =~ ^[sS]$ ]]
}

# leer_no_vacio VARIABLE "texto"
leer_no_vacio() {
    local __valor
    while true; do
        read -rp "$2: " __valor || fin_de_entrada
        [[ -n $__valor ]] && break
        aviso "El valor no puede estar vacío."
    done
    printf -v "$1" '%s' "$__valor"
}

# leer_clave VARIABLE  (pide dos veces, sin mostrar en pantalla)
leer_clave() {
    local c1 c2
    while true; do
        read -rsp "Contraseña: " c1 || fin_de_entrada; echo
        read -rsp "Repita la contraseña: " c2 || fin_de_entrada; echo
        if   [[ -z $c1 ]];          then aviso "La contraseña no puede estar vacía."
        elif (( ${#c1} < 8 ));      then aviso "Debe tener al menos 8 caracteres."
        elif [[ $c1 != "$c2" ]];    then aviso "Las contraseñas no coinciden."
        else break; fi
    done
    printf -v "$1" '%s' "$c1"
}

# generar_clave [largo] -> contraseña aleatoria alfanumérica
generar_clave() {
    local s
    s=$(head -c 300 /dev/urandom | LC_ALL=C tr -dc 'A-Za-z0-9')
    echo "${s:0:${1:-14}}"
}

requerir_root() {
    if [[ $EUID -ne 0 ]]; then
        echo "Este script debe ejecutarse como root (sudo $0)." >&2
        exit 1
    fi
}

requerir_comando() {
    local c
    for c in "$@"; do
        command -v "$c" &>/dev/null || { error "Comando no disponible: $c (instalar con apt)"; return 1; }
    done
}

validar_ip() {
    local o
    [[ $1 =~ ^([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})$ ]] || return 1
    for o in "${BASH_REMATCH[@]:1}"; do (( 10#$o <= 255 )) || return 1; done
}

# acepta IP o IP/máscara (CIDR)
validar_ip_cidr() {
    local ip=${1%/*} mascara
    validar_ip "$ip" || return 1
    if [[ $1 == */* ]]; then
        mascara=${1#*/}
        [[ $mascara =~ ^[0-9]{1,2}$ ]] && (( mascara <= 32 ))
    fi
}

validar_puerto()        { [[ $1 =~ ^[0-9]{1,5}$ ]] && (( 10#$1 >= 1 && 10#$1 <= 65535 )); }
validar_numero()        { [[ $1 =~ ^[0-9]+$ ]]; }
validar_nombre()        { [[ $1 =~ ^[a-z_][a-z0-9_-]{0,31}$ ]]; }      # usuarios y grupos Linux
validar_identificador() { [[ $1 =~ ^[A-Za-z0-9_]{1,64}$ ]]; }          # bases y usuarios SQL
