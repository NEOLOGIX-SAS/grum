<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../incidencias.php';

$idUsuario = requerirSesion('vecino');
exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => listarIncidenciasPropias($bd, $idUsuario)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => reportarIncidencia($bd, $idUsuario, $datos)], 201);
