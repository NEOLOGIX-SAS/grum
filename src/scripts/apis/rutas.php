<?php
require_once __DIR__ . '/../respuesta.php';
require_once __DIR__ . '/../database_connection.php';
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/../controladores/rutas.php';

$idUsuario = requerirSesion('vecino');

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => rutas_listar($bd, $idUsuario)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => rutas_crear($bd, $idUsuario, $datos)], 201);
