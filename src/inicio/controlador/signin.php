<?php
require_once __DIR__ . '/base.php';

$email = trim($_POST['usr_email'] ?? '');
$clave = $_POST['usr_pass'] ?? '';

if ($email === '' || $clave === '') {
    responder(false, 'Completá todos los campos para continuar.', 400);
}

try {
    $consulta = $bd->prepare(
        'SELECT id_usuario, nombre, email, contrasenia_hash, salt, estado FROM usuario WHERE email = ?'
    );
    $consulta->execute([$email]);
    $usuario = $consulta->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    responder(false, 'No se pudo iniciar sesión, intentá de nuevo.', 500);
}

// mismo mensaje si el usuario no existe o la clave no coincide, para no revelar qué emails están registrados
if (!$usuario || !hash_equals($usuario['contrasenia_hash'], hashClave($clave, $usuario['salt']))) {
    responder(false, 'Email o contraseña incorrectos.', 401);
}

if ($usuario['estado'] !== 'Activo') {
    responder(false, 'La cuenta está suspendida o dada de baja.', 403);
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
session_regenerate_id(true);
$_SESSION['usr_id'] = $usuario['id_usuario'];
$_SESSION['usr_email'] = $usuario['email'];
$_SESSION['usr_nombre'] = $usuario['nombre'];
$_SESSION['ultima_actividad'] = time();
// todo usuario entra primero como vecino, sea cual sea su rol de gestión
$_SESSION['usr_rol'] = 'vecino';

responder(true, 'Sesión iniciada.');
