<?php
// versión de GRUM que muestran los pies de página
const VERSION_GRUM = '1.0';

// ruta relativa desde la carpeta de la página hasta src/vista/, la carpeta padre de templates/: '../' en inicio/ o vecino/, '../../' en las carpetas de cada menú del administrador (administrador/usuarios/...)
$dirVista = realpath(__DIR__ . '/..');
$dirPagina = dirname(realpath($_SERVER['SCRIPT_FILENAME']));
$raiz = str_repeat('../', substr_count(substr($dirPagina, strlen($dirVista)), '/'));
