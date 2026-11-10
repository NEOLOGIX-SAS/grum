# src/vista/templates

## Explicación

Esta carpeta tiene las piezas de PHP que las páginas de `vista/` incluyen con `require` o `include`. No son páginas que funcionen solas, y su `.htaccess` impide abrirlas desde el navegador. Antes de incluir una pieza, la página define las variables que esa pieza necesita; el primer comentario de cada archivo dice cuáles son.

| Archivo | Contenido |
|---|---|
| `raiz.php` | Calcula `$raiz`, la ruta relativa desde la página hasta `src/vista/`, con la que los demás templates arman sus enlaces. También tiene la versión de GRUM que muestran los pies de página. |
| `cabecera.php` | El `<head>` de todas las páginas: título, descripción, favicons y hojas de estilo. |
| `panel.php` | El panel de un perfil: controla la sesión y el rol, carga los estilos y muestra el encabezado y el menú lateral con las opciones del perfil. Lo incluyen todas las páginas de los perfiles. |
| `panel-pie.php` | El cierre del panel: el pie de página y el pop-up de confirmación. |
| `footer.php` | El pie de las páginas públicas de `inicio/`. |
| `tabla.php` | Una tabla de datos con buscador, filtros por columna, orden y carga por tramos. La página la describe en `$tabla`. |
| `alta-rol.php` | El formulario para dar un rol de gestión (administrador, cuadrillero u operario) a un usuario. Va junto con `assets/js/alta-rol.js`. |
| `selector-ubicacion.php` | Un mapa para elegir un punto dentro de Montevideo, con su latitud y longitud. También puede mostrar el punto sin dejar cambiarlo. |
| `aviso-exito.php` | El cartel de éxito que aparece debajo del título de la página. |
