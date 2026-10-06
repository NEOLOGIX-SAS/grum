<?php
require_once __DIR__ . '/../respuesta.php';
require_once __DIR__ . '/../database_connection.php';
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/../controladores/camiones.php';

$idUsuario = requerirSesion('vecino');

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filtros = ['matricula' => strtoupper(trim($_GET['matricula'] ?? '')), 'estado' => $_GET['estado'] ?? null];
    responderJson(['success' => true, 'data' => camiones_buscar($bd, $idUsuario, $filtros)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => camiones_crear($bd, $idUsuario, $datos)], 201);
