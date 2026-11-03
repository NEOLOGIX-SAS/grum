<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../rutas.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; cada función controla que sea operario
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    case 'dashboard':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDashboardOperario($bd, $idUsuario)]);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDetalleRutaOperario($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    case 'recepcion':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarRutasOperario($bd, $idUsuario)]);

    case 'finalizar':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => finalizarRuta($bd, $idUsuario, $datos)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
