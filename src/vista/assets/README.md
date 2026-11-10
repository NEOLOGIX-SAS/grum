# src/vista/assets

## Explicación

Esta carpeta tiene todo lo que descarga el navegador y que comparten los perfiles. A diferencia de `templates/`, se puede abrir desde el navegador.

### js/

| Archivo | Contenido |
|---|---|
| `api.js` | `llamarApi()`, la función con la que las páginas piden datos a las APIs. Si la sesión venció, lleva al inicio de sesión; si la API rechaza el pedido, devuelve su mensaje como error. |
| `panel.js` | Las funciones comunes de los paneles: tablas con búsqueda, filtros y carga por tramos, mapas de Leaflet, recorridos de rutas trazados con OSRM, avisos, pop-ups de confirmación, formato de fechas y tiempos, modo oscuro y menú lateral. |
| `alta-rol.js` | El formulario que asigna un rol de gestión a un usuario elegido de una tabla. Va junto con `templates/alta-rol.php`. |

### styles/

| Archivo | Contenido |
|---|---|
| `root.css` | Los colores y demás variables de `:root`, y el modo oscuro. Lo cargan todas las páginas, antes que cualquier otra hoja. |
| `global.css` | Reset, elementos HTML, botones, formularios y páginas de texto largo (`.documento`). |
| `encabezado.css` | El encabezado de la landing y el del panel. |
| `pie.css` | El pie de la landing y el del panel. También declara la fuente Orbitron. |
| `panel-control.css` | La estructura del panel (menú lateral y contenido) y los componentes que usan todos los perfiles: tablas, filtros, pop-ups, mapas y tarjetas. |
| `administrador.css`, `cuadrillero.css`, `operario.css`, `vecino.css` | Los estilos propios de cada perfil. |
| `inicio.css` | El inicio de sesión y el registro. |
| `landing.css` | La landing (`inicio/index.php`). |
| `imagenes.css` | Evita que las imágenes se arrastren o se seleccionen. La cargan todas las páginas. |

En el panel, `templates/panel.php` carga `root`, `global`, `encabezado`, `panel-control`, la hoja del perfil y `pie`, en ese orden; si la página tiene estilos propios, van después.

### images/

Los logos de GRUM, los favicons y las imágenes de fondo. Tiene su propio README.

### fonts/

Orbitron, normal y negrita: la tipografía con la que se escribe el nombre GRUM.
