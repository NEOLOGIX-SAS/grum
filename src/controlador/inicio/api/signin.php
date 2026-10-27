<?php
require_once __DIR__ . '/../../core/respuesta.php';
exigirMetodo('POST');
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/seguridad.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../../modelos/Usuario.php';

$email = trim($_POST['usr_email'] ?? '');
$clave = $_POST['usr_pass'] ?? '';

if ($email === '' || $clave === '') {
    responderJson(['success' => false, 'message' => 'Completá todos los campos para continuar.'], 400);
}

try {
    $consulta = $bd->prepare(
        'SELECT id_usuario, nombre, email, contrasenia_hash, salt, estado, cambio_clave_pendiente FROM usuario WHERE email = ?'
    );
    $consulta->execute([$email]);
    $usuario = $consulta->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo iniciar sesión, intentá de nuevo.'], 500);
}

// mismo mensaje si el usuario no existe o la clave no coincide, para no revelar qué emails están registrados
if (!$usuario || !hash_equals($usuario['contrasenia_hash'], calcularHashClave($clave, $usuario['salt']))) {
    responderJson(['success' => false, 'message' => 'Email o contraseña incorrectos.'], 401);
}

// RF-USR-04: el carné de salud vencido suspende al empleado hasta que un administrador lo actualice
if (Usuario::carneVencido($bd, $usuario['id_usuario'])) {
    Usuario::suspenderPorCarneVencido($bd, $usuario['id_usuario']);
    $usuario['estado'] = 'Suspendido';
}

if ($usuario['estado'] !== 'Activo') {
    responderJson(['success' => false, 'message' => 'La cuenta está suspendida o dada de baja.'], 403);
}

// todo usuario entra primero como vecino, sea cual sea su rol de gestión
$esAdmin = Usuario::rolGestion($bd, $usuario['id_usuario']) === 'administrador';
abrirSesion($usuario['id_usuario'], $usuario['email'], $usuario['nombre'], 'vecino', $esAdmin);
// RF-USR-03: el empleado creado por el administrador primero cambia la contraseña que se le generó
$_SESSION['clave_pendiente'] = (bool) $usuario['cambio_clave_pendiente'];
Usuario::registrarAcceso($bd, $usuario['id_usuario']);

responderJson(['success' => true, 'message' => 'Sesión iniciada.', 'data' => ['cambioClave' => $_SESSION['clave_pendiente']]]);
