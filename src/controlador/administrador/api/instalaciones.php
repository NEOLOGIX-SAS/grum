<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/seguridad.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../instalaciones.php';

$idUsuario = requerirSesion('vecino');

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filtros = [
        'id' => $_GET['id'] ?? null, 'estado' => $_GET['estado'] ?? null, 'tipo' => $_GET['tipo'] ?? null,
        'nombre' => trim($_GET['nombre'] ?? ''), 'tipoResiduo' => $_GET['tipoResiduo'] ?? null,
    ];
    responderJson(['success' => true, 'data' => instalaciones_buscar($bd, $idUsuario, $filtros)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => instalaciones_crear($bd, $idUsuario, $datos)], 201);
