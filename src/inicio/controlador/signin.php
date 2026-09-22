<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
exigirMetodo('POST');
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/seguridad.php';
require_once __DIR__ . '/../../scripts/sesion.php';

$email = trim($_POST['usr_email'] ?? '');
$clave = $_POST['usr_pass'] ?? '';

if ($email === '' || $clave === '') {
    responderJson(['success' => false, 'message' => 'Completá todos los campos para continuar.'], 400);
}

try {
    $consulta = $bd->prepare(
        'SELECT id_usuario, nombre, email, contrasenia_hash, salt, estado FROM usuario WHERE email = ?'
    );
    $consulta->execute([$email]);
    $usuario = $consulta->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo iniciar sesión, intentá de nuevo.'], 500);
}

// mismo mensaje si el usuario no existe o la clave no coincide, para no revelar qué emails están registrados
if (!$usuario || !hash_equals($usuario['contrasenia_hash'], hashClave($clave, $usuario['salt']))) {
    responderJson(['success' => false, 'message' => 'Email o contraseña incorrectos.'], 401);
}

if ($usuario['estado'] !== 'Activo') {
    responderJson(['success' => false, 'message' => 'La cuenta está suspendida o dada de baja.'], 403);
}

// todo usuario entra primero como vecino, sea cual sea su rol de gestión
abrirSesion($usuario['id_usuario'], $usuario['email'], $usuario['nombre'], 'vecino');

responderJson(['success' => true, 'message' => 'Sesión iniciada.']);
