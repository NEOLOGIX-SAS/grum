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

// el reporte llega como formulario (multipart) porque puede traer la foto
responderJson(['success' => true, 'data' => reportarIncidencia($bd, $idUsuario, $_POST, $_FILES['foto'] ?? null)], 201);
