<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../incidencias.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; cada función controla que sea cuadrillero.
// La foto la entrega administrador/api/incidencias.php?accion=foto, que también se la muestra al cuadrillero que tiene la incidencia
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    case '':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarIncidenciasAsignadas($bd, $idUsuario)]);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerIncidenciaAsignada($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    case 'resolver':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        resolverIncidencia($bd, $idUsuario, (int) ($datos['idIncidencia'] ?? 0));
        responderJson(['success' => true]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
