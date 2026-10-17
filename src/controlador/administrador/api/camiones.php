<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../camiones.php';

$idUsuario = requerirSesion('vecino');

// la tabla de camiones pide de a tramos; el alta de rutas los pide a todos con un GET sin acción
if (($_GET['accion'] ?? '') === 'listar') {
    exigirMetodo('GET');
    $filtros = ['texto' => trim($_GET['texto'] ?? ''), 'tipos' => listarValoresFiltro('tipo'), 'estados' => listarValoresFiltro('estado')] + obtenerPedidoTabla();
    responderJson(['success' => true, 'data' => listarCamiones($bd, $idUsuario, $filtros)]);
}

if (($_GET['accion'] ?? '') === 'detalle') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => obtenerDetalleCamion($bd, $idUsuario, strtoupper(trim($_GET['matricula'] ?? '')))]);
}

if (($_GET['accion'] ?? '') === 'modificar') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    modificarCamion($bd, $idUsuario, $datos);
    responderJson(['success' => true]);
}

if (($_GET['accion'] ?? '') === 'baja') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    darBajaCamion($bd, $idUsuario, strtoupper(trim($datos['matricula'] ?? '')));
    responderJson(['success' => true]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filtros = ['matricula' => strtoupper(trim($_GET['matricula'] ?? '')), 'estado' => $_GET['estado'] ?? null];
    responderJson(['success' => true, 'data' => buscarCamiones($bd, $idUsuario, $filtros)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => crearCamion($bd, $idUsuario, $datos)], 201);
