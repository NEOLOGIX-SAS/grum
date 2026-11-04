<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../incidencias.php';

$idUsuario = requerirSesion('vecino');
exigirMetodo('GET', 'POST');

// con ?accion=detalle&id=N, una incidencia; sin acción, todas las del vecino
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['accion'] ?? '') === 'detalle') {
        responderJson(['success' => true, 'data' => obtenerIncidenciaPropia($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);
    }
    responderJson(['success' => true, 'data' => listarIncidenciasPropias($bd, $idUsuario)]);
}

// el reporte llega como formulario (multipart) porque puede traer la foto
responderJson(['success' => true, 'data' => reportarIncidencia($bd, $idUsuario, $_POST, $_FILES['foto'] ?? null)], 201);
