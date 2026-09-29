<?php
require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Método no permitido'], 405);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
$claveActual = $datos['actual'] ?? '';
$claveNueva = $datos['nueva'] ?? '';
$claveConfirmar = $datos['confirmar'] ?? '';

$consulta = $pdo->prepare('SELECT contrasenia_hash, salt FROM usuario WHERE id_usuario = ?');
$consulta->execute([$idUsuario]);
$usuario = $consulta->fetch();

// 403 y no 401: con 401 el navegador entiende que la sesión se perdió y redirige al login
if (!$usuario || !hash_equals($usuario['contrasenia_hash'], hashClave($claveActual, $usuario['salt']))) {
    json_response(['success' => false, 'message' => 'La contraseña actual no es correcta.'], 403);
}

if (!claveValida($claveNueva)) {
    json_response(['success' => false, 'message' => 'La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.'], 400);
}

if ($claveNueva !== $claveConfirmar) {
    json_response(['success' => false, 'message' => 'Las contraseñas no coinciden.'], 400);
}

// se genera un salt nuevo junto con la contraseña nueva
$salt = generarSalt();

try {
    $pdo->prepare(
        'UPDATE usuario SET contrasenia_hash = ?, salt = ?, cambio_clave_pendiente = FALSE,
         fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
    )->execute([hashClave($claveNueva, $salt), $salt, $idUsuario, $idUsuario]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['success' => false, 'message' => 'No se pudo cambiar la contraseña.'], 500);
}

json_response(['success' => true]);
