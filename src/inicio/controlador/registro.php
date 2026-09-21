<?php
require_once __DIR__ . '/base.php';

// salt de 12 caracteres alfanuméricos elegidos con el generador aleatorio seguro del sistema
function generarSalt(int $largo = 12): string
{
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $salt = '';
    for ($i = 0; $i < $largo; $i++) {
        $salt .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    }
    return $salt;
}

$nombre = trim($_POST['usr_nombre'] ?? '');
$email = trim($_POST['usr_email'] ?? '');
$clave = $_POST['usr_pass'] ?? '';
$confirmar = $_POST['usr_pass_confirm'] ?? '';

if ($nombre === '' || $email === '' || $clave === '') {
    responder(false, 'Completá todos los campos para continuar.', 400);
}

if (!preg_match('/^[\p{L} ]+$/u', $nombre) || mb_strlen($nombre) > 100) {
    responder(false, 'El nombre solo puede tener letras y espacios.', 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    responder(false, 'Ingresá un correo electrónico válido.', 400);
}

if (
    mb_strlen($clave) < 12 || !preg_match('/\p{Ll}/u', $clave) || !preg_match('/\p{Lu}/u', $clave)
    || !preg_match('/[0-9]/', $clave) || !preg_match('/[^\p{L}\p{N}]/u', $clave)
) {
    responder(false, 'La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.', 400);
}

if ($clave !== $confirmar) {
    responder(false, 'Las contraseñas no coinciden.', 400);
}

$salt = generarSalt();

try {
    $bd->prepare('INSERT INTO usuario (nombre, email, contrasenia_hash, salt) VALUES (?, ?, ?, ?)')
        ->execute([$nombre, $email, hashClave($clave, $salt), $salt]);
} catch (PDOException $e) {
    // 1062: el email ya existe (clave única de la tabla usuario)
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        responder(false, 'Ya existe una cuenta con ese correo. Usá otro o iniciá sesión.', 409);
    }
    error_log($e->getMessage());
    responder(false, 'No se pudo crear la cuenta, intentá de nuevo.', 500);
}

responder(true, 'Cuenta creada. Ya podés iniciar sesión.', 201);
