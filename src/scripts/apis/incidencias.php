<?php
require_once __DIR__ . '/../respuesta.php';
require_once __DIR__ . '/../database_connection.php';
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/../controladores/incidencias.php';

// TODO: cuando cuadrillero/admin consulten incidencias, ampliar a esos roles (RF-INC-02)
$idUsuario = requerirSesion('vecino');

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => incidencias_propias($bd, $idUsuario)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => incidencias_reportar($bd, $idUsuario, $datos)], 201);
