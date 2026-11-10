# src/vista

## Explicación

Esta carpeta es la vista del MVC: las páginas que ve el usuario y lo que el navegador necesita para mostrarlas.

Hay una carpeta por perfil del sistema: `administrador/`, `cuadrillero/`, `operario/` y `vecino/`. Cada una tiene solo las páginas de ese perfil. `inicio/` sigue la misma idea con las páginas públicas, las que se abren sin haber iniciado sesión.

Dentro de un perfil, cada opción del menú tiene su carpeta. El `index.php` es la página principal de esa opción y, si hacen falta, la acompañan `ver.php`, `nuevo.php` y `modificar.php`. Las páginas que piden datos tienen al lado un `.js`, en general con el mismo nombre, que es el que llama a las APIs de `controlador/`; el HTML nunca llama a una API directamente. El código que comparten varias páginas de un mismo perfil va en un `.js` en la raíz de la carpeta del perfil.

Lo que usan todos los perfiles va en dos carpetas aparte, cada una con su README:

- `assets/`: lo que descarga el navegador (scripts, hojas de estilo, imágenes y fuentes).
- `templates/`: las piezas de PHP con las que se arman las páginas, como el panel, la cabecera o las tablas. No se pueden abrir desde el navegador.
