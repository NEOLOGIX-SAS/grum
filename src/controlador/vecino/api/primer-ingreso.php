<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/seguridad.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../perfil.php';

// RF-USR-03: la única acción de una sesión abierta con la contraseña generada
if (!tieneClavePendiente()) {
    responderJson(['success' => false, 'message' => 'La sesión no está activa o expiró.'], 401);
}
exigirMetodo('POST');
$datos = json_decode(file_get_contents('php://input'), true) ?? [];
cambiarClaveInicial($bd, (int) $_SESSION['usr_id'], $datos['nueva'] ?? '', $datos['confirmar'] ?? '');
responderJson(['success' => true]);
