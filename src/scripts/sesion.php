<?php
require_once __DIR__ . '/respuesta.php';

// duración de la sesión contada desde el inicio de sesión, en segundos
const DURACION_SESION_ADMIN = 1800;
const DURACION_SESION_USUARIO = 7200;

function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // la sesión sobrevive al cierre del navegador y PHP no la borra antes de la duración máxima
        ini_set('session.gc_maxlifetime', (string) DURACION_SESION_USUARIO);
        session_set_cookie_params(['lifetime' => DURACION_SESION_USUARIO, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

// guarda al usuario en una sesión nueva; el rol es el de la interfaz con la que entra
function abrirSesion(int $id, string $email, string $nombre, string $rol, bool $esAdmin): void
{
    iniciarSesion();
    session_regenerate_id(true);
    $_SESSION['usr_id'] = $id;
    $_SESSION['usr_email'] = $email;
    $_SESSION['usr_nombre'] = $nombre;
    $_SESSION['usr_rol'] = $rol;
    $_SESSION['expira'] = time() + ($esAdmin ? DURACION_SESION_ADMIN : DURACION_SESION_USUARIO);
}

function cerrarSesion(): void
{
    iniciarSesion();
    $_SESSION = [];
    session_destroy();
}

// comprueba el rol y que la sesión no superó su duración desde el inicio de sesión
function sesionActiva(string $rol): bool
{
    iniciarSesion();

    if (empty($_SESSION['usr_id']) || ($_SESSION['usr_rol'] ?? '') !== $rol) {
        return false;
    }
    if (time() > ($_SESSION['expira'] ?? 0)) {
        cerrarSesion();
        return false;
    }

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
