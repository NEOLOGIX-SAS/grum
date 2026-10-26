<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../reportes.php';

$idUsuario = requerirSesion('vecino');

// el dashboard pide el estado actual y sus advertencias; sin acción, la página de reportes pide las estadísticas
exigirMetodo('GET');
if (($_GET['accion'] ?? '') === 'dashboard') {
    responderJson(['success' => true, 'data' => obtenerDashboard($bd, $idUsuario)]);
}
responderJson(['success' => true, 'data' => obtenerReportes($bd, $idUsuario)]);
