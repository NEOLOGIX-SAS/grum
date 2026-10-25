<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../incidencias.php';

$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';

// acciones del administrador y del cuadrillero; sin acción, el vecino consulta y reporta las suyas
// la tabla de incidencias, y el historial de un contenedor con ?contenedor=ID, piden de a tramos
if ($accion === 'listar') {
    exigirMetodo('GET');
    $filtros = [
        'texto' => trim($_GET['texto'] ?? ''), 'motivos' => listarValoresFiltro('motivo'), 'estados' => listarValoresFiltro('estado'),
        'contenedor' => (int) ($_GET['contenedor'] ?? 0),
    ] + obtenerPedidoTabla();
    responderJson(['success' => true, 'data' => listarIncidencias($bd, $idUsuario, $filtros)]);
}
if ($accion === 'detalle') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => obtenerDetalleIncidencia($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);
}
// la foto llega como imagen, para usarla directo en un <img>
if ($accion === 'foto') {
    exigirMetodo('GET');
    enviarFotoIncidencia($bd, $idUsuario, (int) ($_GET['id'] ?? 0));
}
if ($accion === 'resumen') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => obtenerResumenIncidencias($bd, $idUsuario)]);
}
if ($accion === 'abiertas') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => listarIncidenciasAbiertas($bd, $idUsuario)]);
}
if ($accion === 'cancelar') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    cancelarIncidencia($bd, $idUsuario, (int) ($datos['idIncidencia'] ?? 0));
    responderJson(['success' => true]);
}
if ($accion === 'asignadas') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => listarIncidenciasAsignadas($bd, $idUsuario)]);
}
if ($accion === 'resolver') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    resolverIncidencia($bd, $idUsuario, (int) ($datos['idIncidencia'] ?? 0));
    responderJson(['success' => true]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => listarIncidenciasPropias($bd, $idUsuario)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => reportarIncidencia($bd, $idUsuario, $datos)], 201);
