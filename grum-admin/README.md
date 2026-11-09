# grum-admin

Script modular en Bash para administrar los servidores de GRUM. Se instala el mismo script en cada servidor, y el rol se indica en `config/grum.conf` (`SERVIDOR_ROL`).

| Rol | Dónde | Qué corre |
|---|---|---|
| `unico` | Una sola VM | Docker con todo el sistema: aplicaciones, MySQL y el contenedor de respaldo ([docker/README.md](../docker/README.md)) |
| `app` | 192.168.10.10 | Docker con los contenedores `frontend` y `backend` |
| `bd` | 192.168.10.20 | MySQL 8, base `grum` |
| `respaldo` | 192.168.10.30, o el contenedor `respaldo` | Repositorio en `/srv/respaldos`, una carpeta por servidor de origen |

`config/grum.conf` viene preparado para una sola VM (`unico`). Con tres servidores se cambian el rol, las IP y los puertos, como indican sus comentarios.

Pensado para Debian 13, con `ufw` como firewall y la red en `/etc/network/interfaces` (ifupdown).

## Estructura

```
grum-admin/
├── admin_servidor.sh      menú principal y modo automático (--respaldo-auto)
├── config/grum.conf       rol, IP, rutas y retenciones; sin contraseñas
├── modulos/               comun, usuarios, grupos, respaldos, redes, basedatos, firewall, logs, contenedores
└── usuarios_ejemplo.csv   ejemplo para la alta masiva (usuario;nombre completo;grupo)
```

## Instalación (en cada servidor)

```bash
sudo apt install -y rsync cron ufw openssh-server git wtmpdb
# una sola VM y servidor app: Docker se instala desde el menú (Contenedores > Instalar Docker)
# una sola VM: además el cliente de MySQL, sudo apt install -y default-mysql-client
# servidor bd: MySQL 8.0 desde el repositorio APT de MySQL (Debian 13 solo trae MariaDB)

sudo cp -r grum-admin /opt/
sudo chmod 750 /opt/grum-admin/admin_servidor.sh /opt/grum-admin/modulos/*.sh
sudo nano /opt/grum-admin/config/grum.conf      # SERVIDOR_ROL, IP, interfaz
sudo /opt/grum-admin/admin_servidor.sh
```

## Puesta en marcha en una sola VM

Los pasos de Docker, las credenciales de MySQL y la clave SSH hacia el contenedor de respaldo están en [docker/README.md](../docker/README.md). Además, en la VM: Redes > IP estática y SSH, Grupos > crear los grupos base, Usuarios > alta masiva con el CSV y Firewall > configuración base.

## Puesta en marcha con tres servidores

1. En los tres: Redes > IP estática > registrar los servidores en `/etc/hosts` > configurar SSH. Después Grupos > crear los grupos base, Usuarios > alta masiva con el CSV y Firewall > configuración base.
2. Servidor respaldo: Respaldos > preparar este equipo como servidor de respaldo.
3. Servidores app y bd: Respaldos > configurar la clave SSH. La clave pública que muestra se pega en el servidor respaldo (Respaldos > Autorizar clave de un servidor).
4. Servidor bd:
   - copiar la carpeta `database/` del repositorio: `scp -r database usuario@192.168.10.20:/tmp/`
   - Bases de datos > configurar credenciales > cargar la base inicial del proyecto
   - Bases de datos > crear usuario de BD: `grum_app`, host `192.168.10.10`, permisos de lectura y escritura
5. Servidor app:
   - Contenedores > instalar Docker > clonar la aplicación `grum` (queda en `/opt/neologix/grum`)
   - copiar `.env.example` a `.env` y completar la contraseña de `grum_app`
   - Contenedores > desplegar. El sistema queda en `http://192.168.10.10/`
6. En los tres: Respaldos > programar los respaldos automáticos (cron).

## Respaldos automáticos

| Rol | Qué hace cada día a la hora programada |
|---|---|
| `unico` | Lo mismo que `app` y `bd` juntos: archivos de `/opt/neologix` y `/etc`, y volcado de la base `grum`. Envío al contenedor de respaldo |
| `app` | Respaldo de `/opt/neologix` (código, fotos de `uploads/`, logs de nginx y PHP, `.env`) y `/etc`: completo el domingo, incremental el resto. Limpieza local y envío |
| `bd` | Volcado de la base `grum` (diario) y de la configuración y logs de MySQL (domingo). Limpieza local y envío |
| `respaldo` | Borra lo que tenga más de 30 días (RNF-08) y verifica la integridad de todo el repositorio. En el contenedor `respaldo` ya viene programado a las 02:30 |

Los respaldos se guardan 14 días en el servidor de origen y 30 en el de respaldo. Se cambia en `grum.conf`.
