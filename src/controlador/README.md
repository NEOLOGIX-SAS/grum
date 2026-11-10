# src/controlador

## Explicación

Esta carpeta es el controlador del MVC, junto con los modelos: recibe los pedidos de las páginas de `vista/`, consulta la base de datos y devuelve la respuesta.

Igual que en `vista/`, hay una carpeta por perfil (`administrador/`, `cuadrillero/`, `operario/` y `vecino/`), más `inicio/` para las páginas públicas y el acceso al sistema. Cada perfil se divide en dos partes:

- Los `.php` de la carpeta del perfil tienen las funciones de cada tema (camiones, rutas, incidencias...): validan los datos, controlan los permisos y hacen las consultas.
- `api/` tiene los endpoints, los únicos archivos que se pueden pedir desde el navegador. Cada uno lee la acción pedida, llama a las funciones de su tema y responde en JSON con el formato `{ success, data, message }`.

Lo que usan todos los perfiles va en dos carpetas aparte:

- `core/`: el código base del backend, como la conexión a la base, la sesión, las respuestas y la seguridad. Tiene su propio README.
- `modelos/`: una clase por tabla de la base de datos (`Usuario`, `Camion`, `Ruta`...), con las consultas y los valores fijos de esa tabla.

El `.htaccess` de esta carpeta bloquea todo el acceso desde el navegador; cada carpeta `api/` lo vuelve a abrir con el suyo.
