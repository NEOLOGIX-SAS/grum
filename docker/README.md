# Docker de GRUM

GRUM corre en una sola máquina virtual con Linux. Los tres servidores que pide el proyecto (aplicaciones, base de datos y respaldo) son contenedores de un mismo `compose.yaml`, armados a partir del modelo de Docker del curso de Administración de Sistemas Operativos.

## Contenedores

| Servidor | Contenedor | Qué hace | Puerto en la VM |
|---|---|---|---|
| Aplicaciones | `frontend` | nginx: entrega `src/vista/` y le pasa las páginas `.php` al backend | `8080`, el único abierto hacia afuera |
| | `backend` | PHP 8.3 con Apache: `src/controlador/` y las páginas de `vista/` | - |
| Base de datos | `mysql` | MySQL 8.0, base `grum` | `127.0.0.1:3306` |
| | `mysql-replica` | Copia en vivo del primario, en solo lectura | `127.0.0.1:3307` |
| | `adminer` | Administración web de la base | `127.0.0.1:8081` |
| Monitoreo | `prometheus` | Guarda las métricas 30 días | `127.0.0.1:9090` |
| | `grafana` | Muestra las métricas | `127.0.0.1:3000` |
| | `cadvisor` | Mide el consumo de cada contenedor | - |
| Respaldo | `respaldo` | SSH, rsync y cron; recibe los respaldos que manda `grum-admin` desde la VM | `172.32.0.10:22`, solo desde la VM |

Lo que dice `127.0.0.1` solo se abre desde adentro de la VM. Desde otra computadora se llega con un túnel SSH (ver más abajo).

Dónde quedan los datos:

- **Volúmenes de Docker:** `grum_mysql_datos`, `grum_mysql_replica_datos`, `grum_respaldos` (el repositorio de respaldos), `grum_respaldo_home` y `grum_respaldo_claves` (las claves SSH del servidor de respaldo), `grum_grafana_datos`, `grum_prometheus_datos` y `grum_vista`.
- **Carpetas del repositorio:** `uploads/` (fotos de las incidencias) y `logs/` (nginx, PHP y respaldos).

## Instalación en la VM

La VM es Debian 13. Esto se hace una sola vez, con internet:

```bash
sudo apt install -y docker.io docker-compose git rsync default-mysql-client
sudo systemctl enable --now docker
```

```bash
sudo mkdir -p /opt/neologix
sudo git clone <URL del repositorio> /opt/neologix/grum
cd /opt/neologix/grum
sudo cp .env.ejemplo .env
sudo nano .env
sudo chmod 600 .env
```

En `.env` se completan las cuatro claves: root de MySQL, réplica, usuario del sistema y Grafana.

## Primer arranque

Siempre desde `/opt/neologix/grum`:

```bash
sudo docker compose build
sudo docker compose up -d mysql mysql-replica
sudo docker compose ps
sudo bash docker/scripts/configurar-replica.sh
sudo bash docker/scripts/crear-base.sh
sudo bash docker/scripts/importar-volcado.sh
sudo docker compose up -d
sudo docker builder prune -f
```

1. **`build` y `up -d mysql mysql-replica`:** construyen las imágenes y levantan solo los dos MySQL. Con `ps` se espera a que los dos digan `healthy`.
2. **`configurar-replica.sh`:** conecta la réplica al primario. Va una sola vez, antes de crear la base, así todo lo que se cargue después llega también a la réplica.
3. **`crear-base.sh`:** crea la base `grum` y el usuario del sistema. Ese usuario solo lee y escribe datos, y solo desde el backend.
4. **`importar-volcado.sh`:** carga `database/` en orden. También acepta otros volcados como parámetro.
5. **`up -d`:** levanta el resto de los contenedores.
6. **`builder prune -f`:** borra la caché de construcción (más de 1 GB), que no hace falta para usar el sistema.

El sistema queda en `http://<IP de la VM>:8080/`.

## Respaldos con grum-admin

`grum-admin` se instala en la VM con el rol `unico`, que es el que trae `config/grum.conf`.

1. **Credenciales de MySQL:** Bases de datos > Configurar credenciales: host `127.0.0.1`, usuario `root` y la clave de `.env`.
2. **Clave SSH:** Respaldos > Configurar clave SSH. La clave pública que muestra se autoriza en el contenedor de respaldo con `sudo docker compose exec respaldo /opt/grum-admin/admin_servidor.sh`, en Respaldos > Autorizar clave de un servidor.
3. **Respaldo diario:** Respaldos > Programar respaldos automáticos. Cada día respalda los archivos (completo el domingo, incremental el resto) y vuelca la base, y manda todo al contenedor de respaldo.

El contenedor de respaldo ya trae su propia tarea de las 02:30: borra lo que tenga más de 30 días (RNF-08) y verifica el SHA-256 de cada respaldo.

## Adminer, Grafana y Prometheus desde otra computadora

Con un túnel SSH hacia la VM, y después se abre `http://127.0.0.1:8081`, `:3000` o `:9090`:

```bash
ssh -p 2222 -L 8081:127.0.0.1:8081 -L 3000:127.0.0.1:3000 -L 9090:127.0.0.1:9090 usuario@127.0.0.1
```

## Ficha para la migración

| Dato | Valor |
|---|---|
| Ruta del proyecto | `/opt/neologix/grum` |
| Archivo Compose y opciones | `compose.yaml`, sin `-f`, `-p`, `--env-file` ni perfiles |
| Nombre del proyecto Compose | `grum` |
| Servicios y puertos publicados | `frontend` en `8080`; MySQL, réplica, Adminer, Prometheus y Grafana solo en `127.0.0.1` |
| Datos | Volúmenes `grum_*` y carpetas `uploads/` y `logs/` |
| Respaldos | Volumen `grum_respaldos` y carpeta `/respaldos` de la VM |
