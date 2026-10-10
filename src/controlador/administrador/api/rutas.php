<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../rutas.php';

$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';
$datos = json_decode(file_get_contents('php://input'), true) ?? [];

// acciones del cuadrillero y del operario; sin acción, el administrador consulta y crea rutas
switch ($accion) {
    case 'asignadas':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => rutas_deCuadrillero($bd, $idUsuario)]);

    case 'iniciar':
        exigirMetodo('POST');
        rutas_iniciar($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0));
        responderJson(['success' => true]);

    case 'liberar-camion':
        exigirMetodo('POST');
        rutas_liberarCamion($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0));
        responderJson(['success' => true]);

    case 'recepcion':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => rutas_deOperario($bd, $idUsuario)]);

    case 'finalizar':
        exigirMetodo('POST');
        responderJson(['success' => true, 'data' => rutas_finalizar($bd, $idUsuario, $datos)]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => rutas_listar($bd, $idUsuario)]);
}

responderJson(['success' => true, 'data' => rutas_crear($bd, $idUsuario, $datos)], 201);
