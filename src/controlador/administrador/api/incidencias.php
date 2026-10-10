<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../incidencias.php';

$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';

// acciones del administrador y del cuadrillero; sin acción, el vecino consulta y reporta las suyas
if ($accion === 'todas') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => incidencias_todas($bd, $idUsuario, $_GET['orden'] ?? 'id')]);
}
if ($accion === 'cancelar') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    incidencias_cancelar($bd, $idUsuario, (int) ($datos['idIncidencia'] ?? 0));
    responderJson(['success' => true]);
}
if ($accion === 'asignadas') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => incidencias_asignadas($bd, $idUsuario)]);
}
if ($accion === 'resolver') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    incidencias_resolver($bd, $idUsuario, (int) ($datos['idIncidencia'] ?? 0));
    responderJson(['success' => true]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => incidencias_propias($bd, $idUsuario)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => incidencias_reportar($bd, $idUsuario, $datos)], 201);
