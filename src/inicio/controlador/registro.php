<?php

require_once __DIR__ . '/../../scripts/database_connection.php';

function volverConError(string $errorMsg): void
{
    header('Location: ../vista/registro.html?msg=' . urlencode($errorMsg));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vista/registro.html');
    exit();
}

$nombreUsr     = trim($_POST['usr_nombre'] ?? '');
$apellidoUsr   = trim($_POST['usr_apellido'] ?? '');
$emailUsr      = trim($_POST['usr_email'] ?? '');
$contraseniaUsr = $_POST['usr_pass'] ?? '';
$confirmarUsr  = $_POST['usr_pass_confirm'] ?? '';

$nombreCompleto = trim($nombreUsr . ' ' . $apellidoUsr);

if ($nombreCompleto === '' || $emailUsr === '' || $contraseniaUsr === '') {
    volverConError('Faltan campos obligatorios.');
}

if (!preg_match('/^[\p{L} ]+$/u', $nombreCompleto) || mb_strlen($nombreCompleto) > 100) {
    volverConError('El nombre solo puede contener letras y espacios.');
}

if (!filter_var($emailUsr, FILTER_VALIDATE_EMAIL) || strlen($emailUsr) > 254) {
    volverConError('El correo electrónico no es válido.');
}

$contraseniaValida = strlen($contraseniaUsr) >= 12
    && preg_match('/[a-z]/', $contraseniaUsr)
    && preg_match('/[A-Z]/', $contraseniaUsr)
    && preg_match('/[0-9]/', $contraseniaUsr)
    && preg_match('/[^a-zA-Z0-9]/', $contraseniaUsr);

if (!$contraseniaValida) {
    volverConError('La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.');
}

if ($contraseniaUsr !== $confirmarUsr) {
    volverConError('Las contraseñas no coinciden.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$conexion = Database::conectar();

$stmt = $conexion->prepare('SELECT id_usuario FROM usuario WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $emailUsr);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $conexion->close();
    volverConError('Ya existe una cuenta registrada con ese correo. Usá otro correo.');
}
$stmt->close();

// salt aleatorio de 12 caracteres alfanuméricos
$caracteres = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
$salt = '';
for ($i = 0; $i < 12; $i++) {
    $salt .= $caracteres[random_int(0, strlen($caracteres) - 1)];
}
$hashContrasenia = hash('sha256', $contraseniaUsr . $salt);

$stmt = $conexion->prepare('INSERT INTO usuario (nombre, email, contrasenia_hash, salt) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $nombreCompleto, $emailUsr, $hashContrasenia, $salt);

if (!$stmt->execute()) {
    $duplicado = $stmt->errno === 1062;
    $stmt->close();
    $conexion->close();
    volverConError($duplicado ? 'Ya existe una cuenta registrada con ese correo. Usá otro correo.' : 'No se pudo crear la cuenta. Intentá de nuevo.');
}

$stmt->close();
$conexion->close();

header('Location: ../../vecinos/controlador/signin.php?msg=' . urlencode('Cuenta creada correctamente. Ya podés iniciar sesión.'));
exit();
