<?php
require_once __DIR__ . '/respuesta.php';

const TIMEOUT_SESION = 3600;

function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

// guarda al usuario en una sesión nueva; el rol es el de la interfaz con la que entra
function abrirSesion(int $id, string $email, string $nombre, string $rol): void
{
    iniciarSesion();
    session_regenerate_id(true);
    $_SESSION['usr_id'] = $id;
    $_SESSION['usr_email'] = $email;
    $_SESSION['usr_nombre'] = $nombre;
    $_SESSION['usr_rol'] = $rol;
    $_SESSION['ultima_actividad'] = time();
}

function cerrarSesion(): void
{
    iniciarSesion();
    $_SESSION = [];
    session_destroy();
}

// comprueba el rol y que no pasó más de una hora sin actividad; si todo está bien renueva la marca de actividad
function sesionActiva(string $rol): bool
{
    iniciarSesion();

    if (empty($_SESSION['usr_id']) || ($_SESSION['usr_rol'] ?? '') !== $rol) {
        return false;
    }
    if (time() - ($_SESSION['ultima_actividad'] ?? 0) > TIMEOUT_SESION) {
        cerrarSesion();
        return false;
    }

    $_SESSION['ultima_actividad'] = time();
    return true;
}

// para los endpoints: devuelve el id del usuario o responde 401
function requerirSesion(string $rol): int
{
    if (!sesionActiva($rol)) {
        responderJson(['success' => false, 'message' => 'La sesión no está activa o expiró.'], 401);
    }
    return (int) $_SESSION['usr_id'];
}
