<?php
require_once __DIR__ . '/../../core/respuesta.php';
exigirMetodo('POST');
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/seguridad.php';
require_once __DIR__ . '/../../core/sesion.php';

$nombre = trim($_POST['usr_nombre'] ?? '');
$email = trim($_POST['usr_email'] ?? '');
$clave = $_POST['usr_pass'] ?? '';
$confirmar = $_POST['usr_pass_confirm'] ?? '';

if ($nombre === '' || $email === '' || $clave === '') {
    responderJson(['success' => false, 'message' => 'Completá todos los campos para continuar.'], 400);
}

if (!esNombreValido($nombre)) {
    responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
}

if (!esEmailValido($email)) {
    responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
}

if (!esClaveValida($clave)) {
    responderJson(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres, con una minúscula, una mayúscula y un número.'], 400);
}

if ($clave !== $confirmar) {
    responderJson(['success' => false, 'message' => 'Las contraseñas no coinciden.'], 400);
}

$salt = generarSalt();

try {
    $bd->prepare('INSERT INTO usuario (nombre, email, contrasenia_hash, salt) VALUES (?, ?, ?, ?)')
        ->execute([$nombre, $email, calcularHashClave($clave, $salt), $salt]);
} catch (PDOException $e) {
    // 1062: el email ya existe (clave única de la tabla usuario)
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        responderJson(['success' => false, 'message' => 'Ya existe una cuenta con ese correo. Usá otro o iniciá sesión.'], 409);
    }
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo crear la cuenta, intentá de nuevo.'], 500);
}

// CU-01: la cuenta nueva entra directo a su perfil vecino
$idUsuario = (int) $bd->lastInsertId();
abrirSesion($idUsuario, $email, $nombre, 'vecino', false);
Usuario::registrarAcceso($bd, $idUsuario);

responderJson(['success' => true, 'message' => 'Cuenta creada.'], 201);
