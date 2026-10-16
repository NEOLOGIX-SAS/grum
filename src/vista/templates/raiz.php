<?php
// ruta relativa desde la carpeta de la página hasta src/vista/, la carpeta padre de templates/: '../' en inicio/ o administrador/, '../../' en administrador/gestion/, '../../../' en administrador/gestion/usuarios/
$dirVista = realpath(__DIR__ . '/..');
$dirPagina = dirname(realpath($_SERVER['SCRIPT_FILENAME']));
$raiz = str_repeat('../', substr_count(substr($dirPagina, strlen($dirVista)), '/'));
