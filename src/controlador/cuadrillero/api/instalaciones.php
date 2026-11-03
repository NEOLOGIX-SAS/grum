<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../instalaciones.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; la función controla que sea cuadrillero
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    case '':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarInstalacionesCuadrillero($bd, $idUsuario)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
