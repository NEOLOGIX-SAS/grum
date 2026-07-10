<?php
// ===========================
//   NEOLOGIX — API USUARIOS
//   Endpoint: /login
//   Método: POST
//   Basado en: Material teórico PHP - Ejemplo X: Login de usuario a través de API
// ===========================

session_start();

// Configuración de la base de datos
$hostname = 'localhost';   // En Docker usar el nombre del contenedor: 'mysql'
$username = 'root';
$password = '';
$database = 'neologix_db';

// Conexión a la base de datos
$conn = mysqli_connect($hostname, $username, $password, $database);

// Verificar conexión
if (!$conn) {
    die('Error de conexión: ' . mysqli_connect_error());
}

// Obtener los datos enviados por POST desde el formulario
$usr_email = $_POST['usr_email'];
$usr_pass  = $_POST['usr_pass'];

// Validación básica: verificar que los campos no estén vacíos
if (empty($usr_email) || empty($usr_pass)) {
    header('location: ../login/signin.html?msg=Completá todos los campos');
    exit();
}

// Consulta preparada para evitar inyección SQL (OWASP)
// Se busca el usuario por email y contraseña
$stmt = $conn->prepare("SELECT * FROM usuario WHERE usr_email = ? AND usr_pass = ?");
$stmt->bind_param("ss", $usr_email, $usr_pass);
$stmt->execute();
$result = $stmt->get_result();
$usuario = mysqli_fetch_assoc($result);
$stmt->close();

// Verificar si se encontró el usuario
if ($usuario) {
    // Guardar datos del usuario en variables de sesión
    $_SESSION['usr_email'] = $usuario['usr_email'];
    $_SESSION['usr_name']  = $usuario['usr_name'];
    $_SESSION['usr_rol']   = $usuario['usr_rol'];

    // Redirigir al dashboard principal
    header('location: ../index.php');
    exit();
} else {
    // Credenciales incorrectas: redirigir al login con mensaje de error
    header('location: ../login/signin.html?msg=Email o contraseña incorrectos');
    exit();
}

$conn->close();
?>
