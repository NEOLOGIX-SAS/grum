# src/controlador/core

## Explicación

Esta carpeta tiene el código base del backend, el que usan los controladores de todos los perfiles. Sus archivos se incluyen con `require_once`; ninguno es un endpoint, y el `.htaccess` de `controlador/` impide pedirlos desde el navegador.

| Archivo | Contenido |
|---|---|
| `conexion-bd.php` | Abre la conexión PDO a la base `grum` en `$bd`. En Docker toma el servidor, el usuario y la clave de las variables de entorno; si no están, usa la base de XAMPP. |
| `respuesta.php` | `responderJson()`, que envía la respuesta con el formato común `{ success, data, message }`, y `exigirMetodo()`, que rechaza los métodos HTTP no permitidos. |
| `sesion.php` | El inicio, la apertura y el cierre de la sesión, con su duración según el perfil, y los controles de acceso: `requerirSesion()` para los endpoints, `exigirRol()`, `exigirRaiz()` y `exigirOperario()` para el rol de gestión, y `exigirRolPagina()` para las páginas del panel. |
| `seguridad.php` | El hash de las contraseñas con salt (SHA-256), la generación de salts y contraseñas temporales, y la validación de nombres, emails, contraseñas, CI y RUT. |
| `pedido-tabla.php` | Lee y valida lo que pide una tabla de `templates/tabla.php` (filtros, orden y tramo) y arma el `ORDER BY` y el `LIMIT` de la consulta. |
| `ubicacion.php` | Los límites de Montevideo y los bordes de sus municipios: comprueba que un punto caiga dentro del departamento y dice en qué municipio está. |
| `estado-ruta.php` | El estado de una ruta (programada, en curso, finalizada o cancelada) y su próximo inicio, calculados con la hora de la base de datos. |
| `datos-instalacion.php` | La ocupación de una instalación, el aviso de capacidad y la validación de la ocupación y de la maquinaria. |
| `baja-usuario.php` | `aplicarBaja()`, que suspende, elimina o reactiva un usuario. La usan el administrador y el vecino cuando se da de baja. |
