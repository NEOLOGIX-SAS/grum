<?php
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/baja-usuario.php';

// RF-USR-04: datos personales y, si es empleado, sus datos de empleado
function obtenerPerfil(PDO $bd, int $idUsuario): array
{
    $perfil = Usuario::porId($bd, $idUsuario);
    if (!$perfil) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    }
    return $perfil;
}

// RF-USR-04: el vecino cambia su nombre y su email
function actualizarPerfil(PDO $bd, int $idUsuario, array $datos): array
{
    $actual = obtenerPerfil($bd, $idUsuario);

    // el empleado solo puede cambiar su email: el nombre lo modifica un administrador
    $nombre = $actual['esEmpleado'] ? $actual['nombre'] : trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');

    if (!esNombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!esEmailValido($email)) {
        responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }

    try {
        Usuario::actualizarDatos($bd, $idUsuario, $nombre, $email, $idUsuario);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ese correo ya está registrado en otra cuenta.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudieron guardar los cambios.'], 500);
    }

    $_SESSION['usr_nombre'] = $nombre;
    $_SESSION['usr_email'] = $email;

    return obtenerPerfil($bd, $idUsuario);
}

// RF-USR-04: cambio de contraseña, con la actual como confirmación
function cambiarClave(PDO $bd, int $idUsuario, string $actual, string $nueva, string $confirmar): void
{
    if (!Usuario::claveCorrecta($bd, $idUsuario, $actual)) {
        // 403 y no 401: con 401 el navegador entiende que la sesión se perdió y redirige al login
        responderJson(['success' => false, 'message' => 'La contraseña actual no es correcta.'], 403);
    }
    guardarClaveNueva($bd, $idUsuario, $nueva, $confirmar);
}

// RF-USR-03: en su primer inicio de sesión, el empleado cambia la contraseña que le generó el administrador por otra distinta
function cambiarClaveInicial(PDO $bd, int $idUsuario, string $nueva, string $confirmar): void
{
    if (Usuario::claveCorrecta($bd, $idUsuario, $nueva)) {
        responderJson(['success' => false, 'message' => 'Elegí una contraseña distinta de la que te dieron.'], 400);
    }
    guardarClaveNueva($bd, $idUsuario, $nueva, $confirmar);
    unset($_SESSION['clave_pendiente']);
}

// la contraseña nueva cumple las reglas del registro y coincide con su confirmación; al guardarla deja de estar pendiente
function guardarClaveNueva(PDO $bd, int $idUsuario, string $nueva, string $confirmar): void
{
    if (!esClaveValida($nueva)) {
        responderJson(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres, con una minúscula, una mayúscula y un número.'], 400);
    }
    if ($nueva !== $confirmar) {
        responderJson(['success' => false, 'message' => 'Las contraseñas no coinciden.'], 400);
    }

    try {
        Usuario::cambiarClave($bd, $idUsuario, $nueva);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo cambiar la contraseña.'], 500);
    }
}

// RF-USR-07: el propio usuario solicita su baja, con su contraseña como confirmación
function solicitarBajaPropia(PDO $bd, int $idUsuario, string $clave): void
{
    if (!Usuario::claveCorrecta($bd, $idUsuario, $clave)) {
        responderJson(['success' => false, 'message' => 'La contraseña no es correcta.'], 403);
    }
    aplicarBaja($bd, $idUsuario, 'eliminar', $idUsuario);
    cerrarSesion();
}
