<?php
// ============================================================
// registro.php
// Procesa el formulario de registro.html y da de alta un vecino
// ============================================================

// --- Configuración de la base de datos ---
$hostname = 'localhost';
$username = 'root';
$password = '';
$database = 'sigeru';

// --- Conexión ---
$conn = mysqli_connect($hostname, $username, $password, $database);

if (!$conn) {
    die('Connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// --- Solo aceptar POST ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vista/registro.html');
    exit;
}

// --- Datos del formulario ---
$usr_nombre    = trim($_POST['usr_nombre']    ?? '');
$usr_apellido  = trim($_POST['usr_apellido']  ?? '');
$usr_email     = trim($_POST['usr_email']     ?? '');
$usr_telefono  = trim($_POST['usr_telefono']  ?? '');
$usr_direccion = trim($_POST['usr_direccion'] ?? '');
$usr_pass      = $_POST['usr_pass']           ?? '';
$usr_pass_confirm = $_POST['usr_pass_confirm'] ?? '';

// --- Validaciones básicas ---
if ($usr_nombre === '' || $usr_apellido === '' || $usr_email === '' || $usr_pass === '') {
    die('Faltan campos obligatorios.');
}

if (!filter_var($usr_email, FILTER_VALIDATE_EMAIL)) {
    die('El correo electrónico no es válido.');
}

if (strlen($usr_pass) < 6) {
    die('La contraseña debe tener al menos 6 caracteres.');
}

if ($usr_pass !== $usr_pass_confirm) {
    die('Las contraseñas no coinciden.');
}

// --- Verificar que el email no exista ---
$stmt = mysqli_prepare($conn, "SELECT id_usuario FROM usuario WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $usr_email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    die('Ya existe una cuenta registrada con ese correo.');
}
mysqli_stmt_close($stmt);

// --- Generar salt y hash de la contraseña ---
$salt = bin2hex(random_bytes(16));
$contraseña_hash = password_hash($usr_pass . $salt, PASSWORD_DEFAULT);
$estado = 'activo';

// --- Insertar en usuario ---
$sql = "INSERT INTO usuario (nombre, apellido, direccion, email, contraseña_hash, salt, numero_telefono, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Error al preparar la consulta: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    "ssssssss",
    $usr_nombre,
    $usr_apellido,
    $usr_direccion,
    $usr_email,
    $contraseña_hash,
    $salt,
    $usr_telefono,
    $estado
);

if (!mysqli_stmt_execute($stmt)) {
    die('Error al registrar el usuario: ' . mysqli_stmt_error($stmt));
}

$id_usuario = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// --- Insertar en vecino (tabla puente, referencia a usuario) ---
$stmt = mysqli_prepare($conn, "INSERT INTO vecino (id_usuario) VALUES (?)");
mysqli_stmt_bind_param($stmt, "i", $id_usuario);

if (!mysqli_stmt_execute($stmt)) {
    die('Error al registrar el vecino: ' . mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

// --- Éxito ---
echo "Cuenta creada correctamente. ID de usuario: " . $id_usuario;
