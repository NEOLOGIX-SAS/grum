<p align="center">
  <img src="src/vista/assets/images/favicons/logo-256x256.png" alt="Logo de GRUM" />
</p>

<h1 align="center">Gestor de Residuos Urbanos de Montevideo</h1>


## Introducción

GRUM es un sistema web para gestionar la recolección de residuos urbanos de Montevideo. Los vecinos reportan incidencias sobre los contenedores de la ciudad, y el personal las atiende, planifica las rutas de recolección de los camiones y controla las instalaciones donde se descargan los residuos, como los vertederos y los centros de acopio.

Es el proyecto de egreso de la UTU de Informática de Buceo. Lo desarrolla un equipo de cuatro estudiantes que, como pide la consigna, trabaja como la empresa de software Neologix.

> GRUM es un proyecto académico y no tiene relación con la Intendencia de Montevideo. Neologix es una empresa ficticia creada para la consigna. Las contraseñas de `database/` son de demostración. El correo y los números de teléfono que aparecen en el sistema son de ejemplo y no pertenecen a Neologix ni a ninguna empresa real.

## Perfiles

Todo usuario que se registra es vecino. Los empleados también entran como vecinos y, desde ese perfil, pasan al panel de su rol de gestión.

- **Vecino:** reporta incidencias sobre los contenedores (en un mapa, por calle y esquina o por el ID del contenedor) y sigue su estado.
- **Administrador:** gestiona usuarios, empleados, contenedores, camiones, instalaciones, rutas e incidencias, y consulta el mapa general y los reportes. Solo el administrador raíz puede dar de alta a otros administradores.
- **Cuadrillero:** ve las rutas que tiene asignadas, las inicia y las recorre, y sigue las incidencias que le toca resolver.
- **Operario:** trabaja en una instalación. Recibe los camiones al final de cada ruta, da la ruta por finalizada y actualiza la ocupación de la instalación.

## Tecnologías

HTML, CSS, JavaScript y PHP, con MySQL como base de datos. Los mapas usan Leaflet con las calles de OpenStreetMap, los recorridos de las rutas se trazan con OSRM y los gráficos de los reportes se hacen con Chart.js.

## Estructura del repositorio

| Carpeta o archivo | Contenido |
|---|---|
| `src/` | El código del sistema, con arquitectura MVC: [`vista/`](src/vista/README.md) y [`controlador/`](src/controlador/README.md). |
| [`database/`](database/README.md) | El script que crea la base (`grum.sql`) y los datos de prueba. |
| [`docs/`](docs/README.md) | Los requerimientos y los diagramas. |
| [`docker/`](docker/README.md) | La instalación en el servidor con Docker. |
| [`grum-admin/`](grum-admin/README.md) | El script para administrar los servidores. |
| `compose.yaml`, `.env.ejemplo` | Los contenedores del despliegue y el ejemplo de sus variables de entorno. |
| `iniciar.sh` | El arranque local con XAMPP. |

## Ejecución local

Hace falta XAMPP instalado en su ruta por defecto (`/opt/lampp`, en Linux).

1. Importar `database/grum.sql` en el MySQL de XAMPP, desde phpMyAdmin o con su cliente `mysql`; el script crea la base `grum`. Para tener datos de prueba, importar después los `grum-*-prueba.sql` en este orden: datos iniciales, usuarios, instalaciones, contenedores, rutas e incidencias.
2. Ejecutar `./iniciar.sh` desde la raíz del repositorio. Inicia el MySQL de XAMPP (pide la contraseña de `sudo`) y un servidor de PHP en el puerto 8000.
3. Abrir <http://localhost:8000/vista/inicio/index.php>.

Para instalarlo en un servidor, ver [docker/README.md](docker/README.md).

## Derechos de autor

© 2026 Santiago Rodríguez, Matías Marconi, Facundo González y Joaquín Solano. Todos los derechos reservados.

Se permite descargar el código y ejecutarlo en una computadora propia para conocer el sistema o estudiarlo. No se permite usarlo en una operación real, distribuirlo ni publicar versiones modificadas, con o sin fines de lucro, sin permiso escrito de los autores. Las fuentes Orbitron y las bibliotecas externas que carga el sistema tienen sus propias licencias.
