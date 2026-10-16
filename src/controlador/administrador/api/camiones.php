<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../camiones.php';

$idUsuario = requerirSesion('vecino');

// la tabla de camiones pide de a tramos; el alta de rutas los pide a todos con un GET sin acción
if (($_GET['accion'] ?? '') === 'listar') {
    exigirMetodo('GET');
    $filtros = ['texto' => trim($_GET['texto'] ?? ''), 'tipos' => listarValoresFiltro('tipo'), 'estados' => listarValoresFiltro('estado')] + obtenerPedidoTabla();
    responderJson(['success' => true, 'data' => listarCamiones($bd, $idUsuario, $filtros)]);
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
