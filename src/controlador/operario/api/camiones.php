<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../camiones.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol; la función controla que sea operario
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    // la matrícula se acepta con minúsculas, espacios o guiones
    case '':
        exigirMetodo('GET');
        $matricula = strtoupper(preg_replace('/[\s-]/', '', $_GET['matricula'] ?? ''));
        responderJson(['success' => true, 'data' => obtenerCamionOperario($bd, $idUsuario, $matricula)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
