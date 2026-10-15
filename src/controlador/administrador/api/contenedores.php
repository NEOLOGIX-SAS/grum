<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/seguridad.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../contenedores.php';

$idUsuario = requerirSesion('vecino');

// el cuadrillero registra la recogida; sin acción, el administrador consulta y da de alta
if (($_GET['accion'] ?? '') === 'recogida') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    responderJson(['success' => true, 'data' => registrarRecogida($bd, $idUsuario, $datos)]);
}

// la tabla de contenedores pide de a tramos; el mapa los pide a todos con un GET sin acción
if (($_GET['accion'] ?? '') === 'listar') {
    exigirMetodo('GET');
    $filtros = ['texto' => trim($_GET['texto'] ?? ''), 'tipos' => listarValoresFiltro('tipo'), 'estados' => listarValoresFiltro('estado')] + obtenerPedidoTabla();
    responderJson(['success' => true, 'data' => listarContenedores($bd, $idUsuario, $filtros)]);
}

if (($_GET['accion'] ?? '') === 'detalle') {
    exigirMetodo('GET');
    responderJson(['success' => true, 'data' => obtenerDetalleContenedor($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);
}

if (($_GET['accion'] ?? '') === 'modificar') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    modificarContenedor($bd, $idUsuario, $datos);
    responderJson(['success' => true]);
}

if (($_GET['accion'] ?? '') === 'eliminar') {
    exigirMetodo('POST');
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    eliminarContenedor($bd, $idUsuario, (int) ($datos['idContenedor'] ?? 0));
    responderJson(['success' => true]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filtros = ['id' => $_GET['id'] ?? null, 'tipo' => $_GET['tipo'] ?? null, 'estado' => $_GET['estado'] ?? null];
    responderJson(['success' => true, 'data' => buscarContenedores($bd, $idUsuario, $filtros)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => crearContenedor($bd, $idUsuario, $datos)], 201);
