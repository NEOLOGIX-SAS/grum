# database

## Explicación

Esta carpeta tiene los scripts de la base de datos de GRUM: el que crea la base y los que la llenan con datos de prueba.

`grum.sql` crea la base `grum` con todas sus tablas, carga el catálogo de tipos de maquinaria y crea al administrador raíz (`admin@grum.uy`, contraseña `admin`).

Los demás archivos son datos de prueba y se importan después de `grum.sql`, en este orden, porque cada uno usa datos de los anteriores:

| Archivo | Contenido |
|---|---|
| `grum-datos-iniciales-prueba.sql` | Un ejemplo de cada cosa: contenedores, camiones, una instalación, una incidencia, dos cuadrilleros, un operario y una ruta. |
| `grum-usuarios-prueba.sql` | 250 usuarios, de los cuales 22 son empleados. |
| `grum-instalaciones-prueba.sql` | Instalaciones que cubren los estados, los niveles de ocupación, los tipos de residuo y la maquinaria. |
| `grum-contenedores-prueba.sql` | Unos 10.500 contenedores, con su ubicación real en Montevideo. |
| `grum-rutas-prueba.sql` | Rutas de los dos tipos y en todos sus estados, con sus camiones, cuadrillas e incidencias. |
| `grum-incidencias-prueba.sql` | Unas 120.000 incidencias. |

Todos los usuarios de prueba tienen la contraseña `Prueba-Grum1`.

## Origen de los datos de prueba

Los contenedores y las incidencias de prueba se armaron con datos de las páginas públicas de la Intendencia de Montevideo, en su [catálogo de datos abiertos](https://ckan.montevideo.gub.uy/). De ahí salen la ubicación de los contenedores y los reclamos de los vecinos que se cargan como incidencias. Los usuarios, las instalaciones, los camiones y las rutas se crearon a mano para probar los casos del sistema.
