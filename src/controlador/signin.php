<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// ============================================================
// login.php
// Procesa el formulario de signin.html: verifica credenciales
// e inicia sesión si son correctas.
// ============================================================

session_start();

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
    header('Location: ../inicio/vista/signin.html');
    exit;
}

// --- Datos del formulario ---
$usr_email = trim($_POST['usr_email'] ?? '');
$usr_pass  = $_POST['usr_pass'] ?? '';

// --- Validaciones básicas ---
if ($usr_email === '' || $usr_pass === '') {
    die('Completá el correo y la contraseña.');
}

if (!filter_var($usr_email, FILTER_VALIDATE_EMAIL)) {
    die('El correo electrónico no es válido.');
}

// --- Buscar al usuario por email ---
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_usuario, nombre, apellido, contraseña_hash, salt, estado
     FROM usuario
     WHERE email = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "s", $usr_email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// --- Verificar que exista y que la contraseña coincida ---
if (!$usuario || !password_verify($usr_pass . $usuario['salt'], $usuario['contraseña_hash'])) {
    mysqli_close($conn);
    die('Correo o contraseña incorrectos.');
}

if ($usuario['estado'] !== 'activo') {
    mysqli_close($conn);
    die('Esta cuenta no está activa. Contactate con soporte.');
}

//  Actualizar fecha de última conexión 
$stmt = mysqli_prepare($conn, "UPDATE usuario SET tiempo_ultima_conexion = NOW() WHERE id_usuario = ?");
mysqli_stmt_bind_param($stmt, "i", $usuario['id_usuario']);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
mysqli_close($conn);

// --- Regenerar el ID de sesión (buena práctica de seguridad) ---
session_regenerate_id(true);

// --- Guardar los datos del usuario en la sesión ---
$_SESSION['id_usuario'] = $usuario['id_usuario'];
$_SESSION['usr_email']  = $usr_email;
$_SESSION['usr_nombre'] = $usuario['nombre'];
$_SESSION['usr_apellido'] = $usuario['apellido'];

// --- Éxito: redirigir al panel principal ---
header('Location: ../inicio/vista/index.html');
exit;