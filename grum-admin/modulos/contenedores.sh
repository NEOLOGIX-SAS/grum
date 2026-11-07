#!/usr/bin/env bash

menu_contenedores() {
    local op
    while true; do
        titulo "GESTIÓN DE CONTENEDORES (Docker)"
        cat <<EOF
   1) Estado de Docker y de las aplicaciones
   2) Listar contenedores
   3) Levantar una aplicación
   4) Detener una aplicación
   5) Reiniciar una aplicación
   6) Desplegar / actualizar una aplicación (git pull + build)
   7) Desplegar TODAS las aplicaciones
   8) Clonar una aplicación desde GitHub
   9) Ver logs de una aplicación
  10) Consumo de recursos (CPU / memoria)
  11) Entrar a un contenedor (shell)
  12) Listar imágenes y volúmenes
  13) Limpiar imágenes y recursos sin uso
  14) Instalar Docker y habilitarlo en el arranque
   0) Volver
EOF
        read -rp "Opción: " op
        case $op in
            1) cont_estado ;;
            2) docker_ok && docker ps -a --format 'table {{.Names}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}' ;;
            3) cont_accion_app up ;;
            4) cont_accion_app down ;;
            5) cont_accion_app restart ;;
            6) cont_desplegar_interactivo ;;
            7) cont_desplegar_todas ;;
            8) cont_clonar ;;
            9) cont_accion_app logs ;;
           10) docker_ok && docker stats --no-stream --format 'table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.NetIO}}' ;;
           11) cont_shell ;;
           12) docker_ok && { docker images; echo; docker volume ls; echo; docker system df; } ;;
           13) cont_limpiar ;;
           14) cont_instalar_docker ;;
            0) return ;;
            *) aviso "Opción inválida" ;;
        esac
        pausa
    done
}

docker_ok() {
    requerir_comando docker || return 1
    docker info &>/dev/null || { error "El servicio Docker no está activo (systemctl start docker)"; return 1; }
    docker compose version &>/dev/null || { error "Falta el plugin docker compose"; return 1; }
}

# compose APP argumentos...  (ejecuta docker compose dentro del directorio de la app)
compose() {
    local app=$1; shift
    docker compose --project-directory "$DIR_APPS/$app" "$@"
}

app_valida() {
    [[ " $APLICACIONES " == *" $1 "* ]] || { error "Aplicación desconocida: $1"; return 1; }
    [[ -d $DIR_APPS/$1 ]] || { error "No existe $DIR_APPS/$1 (use la opción 'Clonar')"; return 1; }
    compgen -G "$DIR_APPS/$1/*compose.y*ml" >/dev/null \
        || { error "$DIR_APPS/$1 no tiene docker-compose.yml"; return 1; }
}

# muestra la lista de aplicaciones y deja la elegida en la variable indicada
elegir_app() {
    local __app
    PS3="Aplicación: "
    select __app in $APLICACIONES; do [[ -n $__app ]] && break; done
    [[ -n $__app ]] || { aviso "Selección cancelada"; return 1; }
    app_valida "$__app" || return 1
    printf -v "$1" '%s' "$__app"
}

cont_estado() {
    local app estado
    docker_ok || return 1
    echo "Docker: $(docker --version | cut -d, -f1) | Compose: $(docker compose version --short)"
    echo "Servicio: $(systemctl is-active docker) / arranque: $(systemctl is-enabled docker 2>/dev/null)"
    echo
    printf "${NEGRITA}%-18s %-10s %s${NC}\n" "APLICACIÓN" "ESTADO" "CONTENEDORES"
    for app in $APLICACIONES; do
        if [[ ! -d $DIR_APPS/$app ]]; then
            printf "%-18s %s\n" "$app" "${AMARILLO}no instalada${NC}"; continue
        fi
        estado=$(compose "$app" ps --format '{{.Name}}:{{.State}}' 2>/dev/null | xargs)
        if [[ -z $estado ]]; then
            printf "%-18s %s\n" "$app" "${ROJO}detenida${NC}"
        elif [[ $estado == *exited* || $estado == *restarting* ]]; then
            printf "%-18s %-19s %s\n" "$app" "${AMARILLO}con fallas${NC}" "$estado"
        else
            printf "%-18s %-19s %s\n" "$app" "${VERDE}activa${NC}" "$estado"
        fi
    done
}

# cont_accion_app up|down|restart|logs
cont_accion_app() {
    local accion=$1 app
    docker_ok || return 1
    elegir_app app || return 1
    case $accion in
        up)      compose "$app" up -d && ok "Aplicación $app levantada" ;;
        down)    confirmar "¿Detener $app?" && compose "$app" down && ok "Aplicación $app detenida" ;;
        restart) compose "$app" restart && ok "Aplicación $app reiniciada" ;;
        logs)    compose "$app" logs --tail 100 --timestamps ;;
    esac
}

# cont_desplegar APP : actualiza el código y reconstruye los contenedores
cont_desplegar() {
    local app=$1 antes despues
    app_valida "$app" || return 1
    echo "== Desplegando $app =="
    if [[ -d $DIR_APPS/$app/.git ]]; then
        antes=$(git -C "$DIR_APPS/$app" rev-parse --short HEAD)
        if ! git -C "$DIR_APPS/$app" pull --ff-only origin "$GIT_RAMA"; then
            error "git pull falló en $app (¿cambios locales?)"; return 1
        fi
        despues=$(git -C "$DIR_APPS/$app" rev-parse --short HEAD)
        echo "Versión: $antes -> $despues"
    fi
    if compose "$app" up -d --build --remove-orphans; then
        ok "Aplicación $app desplegada${despues:+ (versión $despues)}"
        # la imagen anterior queda sin nombre y ocupa espacio en disco: se borra después de cada despliegue
        docker image prune -f >/dev/null
    else
        error "Falló el despliegue de $app"; return 1
    fi
}

cont_desplegar_interactivo() {
    local app
    docker_ok || return 1
    elegir_app app || return 1
    cont_desplegar "$app"
}

cont_desplegar_todas() {
    local app fallos=0
    docker_ok || return 1
    confirmar "¿Desplegar todas las aplicaciones ($APLICACIONES)?" || return 0
    for app in $APLICACIONES; do
        [[ -d $DIR_APPS/$app ]] || { aviso "$app no está instalada, se omite"; continue; }
        cont_desplegar "$app" || fallos=$((fallos + 1))
    done
    if (( fallos == 0 )); then ok "Todas las aplicaciones desplegadas"; else error "$fallos aplicaciones con errores"; fi
}

cont_clonar() {
    local app url
    requerir_comando git || return 1
    PS3="Aplicación: "
    select app in $APLICACIONES; do [[ -n $app ]] && break; done
    [[ -n $app ]] || { aviso "Selección cancelada"; return 1; }
    [[ -e $DIR_APPS/$app ]] && { error "$DIR_APPS/$app ya existe"; return 1; }
    leer_no_vacio url "URL del repositorio en GitHub (https://github.com/organizacion/$app.git)"
    [[ $url =~ ^(https://|git@)[A-Za-z0-9._/:@-]+$ ]] || { error "URL inválida"; return 1; }
    mkdir -p "$DIR_APPS"
    if git clone --branch "$GIT_RAMA" "$url" "$DIR_APPS/$app"; then
        chgrp -R grum_dev "$DIR_APPS/$app" 2>/dev/null
        ok "Repositorio clonado en $DIR_APPS/$app"
        [[ -f $DIR_APPS/$app/.env.example && ! -f $DIR_APPS/$app/.env ]] \
            && aviso "Copie .env.example a .env y complete los datos de conexión antes de levantarla"
    else
        error "No se pudo clonar el repositorio"
    fi
}

cont_shell() {
    local c
    docker_ok || return 1
    docker ps --format 'table {{.Names}}\t{{.Image}}'
    leer_no_vacio c "Contenedor"
    docker inspect "$c" &>/dev/null || { error "El contenedor $c no existe"; return 1; }
    log INFO "Acceso a shell del contenedor $c"
    docker exec -it "$c" sh -c 'command -v bash >/dev/null && exec bash || exec sh'
}

cont_limpiar() {
    docker_ok || return 1
    docker system df
    echo
    confirmar "¿Eliminar contenedores detenidos, imágenes sin uso y caché de build? (no borra volúmenes)" || return 0
    docker container prune -f >/dev/null
    docker image prune -af >/dev/null
    docker builder prune -f >/dev/null
    ok "Limpieza de Docker realizada"
    docker system df
}

cont_instalar_docker() {
    if command -v docker &>/dev/null; then
        ok "Docker ya está instalado: $(docker --version)"
    elif command -v dnf &>/dev/null; then
        if ! { dnf -y install dnf-plugins-core \
                 && dnf config-manager --add-repo https://download.docker.com/linux/centos/docker-ce.repo \
                 && dnf -y install docker-ce docker-ce-cli containerd.io docker-compose-plugin; }; then
            error "Falló la instalación de Docker"; return 1
        fi
    elif command -v apt-get &>/dev/null; then
        if ! { apt-get update && apt-get install -y docker.io docker-compose-v2; }; then
            error "Falló la instalación de Docker"; return 1
        fi
    else
        error "Gestor de paquetes no soportado"; return 1
    fi
    systemctl enable --now docker && ok "Docker habilitado en el arranque"
    getent group grum_dev >/dev/null && aviso "Para que grum_dev use Docker sin sudo: Grupos > agregar usuario al grupo docker"
}
