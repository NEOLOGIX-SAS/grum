<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../rutas.php';

$idUsuario = requerirSesion('vecino');

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => rutas_listar($bd, $idUsuario)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => rutas_crear($bd, $idUsuario, $datos)], 201);
