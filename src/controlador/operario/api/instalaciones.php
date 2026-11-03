<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../instalaciones.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; cada función controla que sea operario
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    case 'propia':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => consultarInstalacionPropia($bd, $idUsuario)]);

    case 'ocupacion':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => actualizarOcupacion($bd, $idUsuario, $datos['capacidadOcupada'] ?? null)]);

    case 'maquinaria':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => actualizarMaquinaria($bd, $idUsuario, (array) ($datos['cantidades'] ?? []))]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
