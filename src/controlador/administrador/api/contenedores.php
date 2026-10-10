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
    responderJson(['success' => true, 'data' => contenedores_registrarRecogida($bd, $idUsuario, $datos)]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filtros = ['id' => $_GET['id'] ?? null, 'tipo' => $_GET['tipo'] ?? null, 'estado' => $_GET['estado'] ?? null];
    responderJson(['success' => true, 'data' => contenedores_buscar($bd, $idUsuario, $filtros)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => contenedores_crear($bd, $idUsuario, $datos)], 201);
