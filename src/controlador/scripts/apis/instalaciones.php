<?php
require_once __DIR__ . '/../respuesta.php';
require_once __DIR__ . '/../database_connection.php';
require_once __DIR__ . '/../seguridad.php';
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/../controladores/instalaciones.php';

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
