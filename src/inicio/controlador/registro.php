<?php
<<<<<<< HEAD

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
=======
require_once __DIR__ . '/../../scripts/respuesta.php';
exigirMetodo('POST');
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/seguridad.php';

$nombre = trim($_POST['usr_nombre'] ?? '');
$email = trim($_POST['usr_email'] ?? '');
$clave = $_POST['usr_pass'] ?? '';
$confirmar = $_POST['usr_pass_confirm'] ?? '';

if ($nombre === '' || $email === '' || $clave === '') {
    responderJson(['success' => false, 'message' => 'Completá todos los campos para continuar.'], 400);
}

if (!nombreValido($nombre)) {
    responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
}

if (!emailValido($email)) {
    responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
}

if (!claveValida($clave)) {
    responderJson(['success' => false, 'message' => 'La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.'], 400);
}

if ($clave !== $confirmar) {
    responderJson(['success' => false, 'message' => 'Las contraseñas no coinciden.'], 400);
}

$salt = generarSalt();

try {
    $bd->prepare('INSERT INTO usuario (nombre, email, contrasenia_hash, salt) VALUES (?, ?, ?, ?)')
        ->execute([$nombre, $email, hashClave($clave, $salt), $salt]);
} catch (PDOException $e) {
    // 1062: el email ya existe (clave única de la tabla usuario)
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        responderJson(['success' => false, 'message' => 'Ya existe una cuenta con ese correo. Usá otro o iniciá sesión.'], 409);
    }
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo crear la cuenta, intentá de nuevo.'], 500);
}

responderJson(['success' => true, 'message' => 'Cuenta creada. Ya podés iniciar sesión.'], 201);
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b
