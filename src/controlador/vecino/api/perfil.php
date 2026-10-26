<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/seguridad.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../perfil.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol
$idUsuario = requerirSesion('vecino');

switch ($_GET['accion'] ?? '') {
    case 'clave':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        cambiarClave($bd, $idUsuario, $datos['actual'] ?? '', $datos['nueva'] ?? '', $datos['confirmar'] ?? '');
        responderJson(['success' => true]);

    case 'baja':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        solicitarBajaPropia($bd, $idUsuario, $datos['clave'] ?? '');
        responderJson(['success' => true]);

    case '':
        exigirMetodo('GET', 'POST');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            responderJson(['success' => true, 'data' => obtenerPerfil($bd, $idUsuario)]);
        }
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => actualizarPerfil($bd, $idUsuario, $datos)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
