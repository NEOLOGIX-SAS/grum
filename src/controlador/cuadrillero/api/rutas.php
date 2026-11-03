<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../rutas.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; cada función controla que sea cuadrillero
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    case 'dashboard':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDashboardCuadrillero($bd, $idUsuario)]);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDetalleRutaCuadrillero($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    case 'asignadas':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarRutasCuadrillero($bd, $idUsuario)]);

    case 'iniciar':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        iniciarRuta($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0));
        responderJson(['success' => true]);

    case 'liberar-camion':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        liberarCamion($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0), $datos['resuelta'] ?? null);
        responderJson(['success' => true]);

    case 'recogida':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        registrarRecogida($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0), (int) ($datos['idContenedor'] ?? 0));
        responderJson(['success' => true]);

    case 'saltear':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        saltearParada($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0), (int) ($datos['idContenedor'] ?? 0));
        responderJson(['success' => true]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
