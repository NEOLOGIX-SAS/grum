<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../camiones.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; la función controla que sea operario
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    // la tabla de camiones pide de a tramos, como la del administrador
    case 'listar':
        exigirMetodo('GET');
        $filtros = ['texto' => trim($_GET['texto'] ?? ''), 'tipos' => listarValoresFiltro('tipo'), 'estados' => listarValoresFiltro('estado')] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarCamionesOperario($bd, $idUsuario, $filtros)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
