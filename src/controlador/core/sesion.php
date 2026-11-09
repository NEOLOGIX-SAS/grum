<?php
require_once __DIR__ . '/respuesta.php';
require_once __DIR__ . '/../modelos/Usuario.php';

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
function tieneSesionActiva(string $rol): bool
{
    iniciarSesion();

    if (empty($_SESSION['usr_id']) || ($_SESSION['usr_rol'] ?? '') !== $rol) {
        return false;
    }
    if (time() > ($_SESSION['expira'] ?? 0)) {
        cerrarSesion();
        return false;
    }

    // RF-USR-03: mientras no cambie la contraseña generada, la sesión solo sirve para cambiarla
    return empty($_SESSION['clave_pendiente']);
}

// RF-USR-03: la sesión de quien entró con la contraseña que le generó el administrador y todavía no la cambió
function tieneClavePendiente(): bool
{
    iniciarSesion();
    return !empty($_SESSION['clave_pendiente']) && time() <= ($_SESSION['expira'] ?? 0);
}

// el inicio de sesión y el registro no son para quien ya entró: va a su panel de vecino o, si todavía no cambió la contraseña que le generó
// el administrador (RF-USR-03), a cambiarla; $raiz es la ruta hasta src/vista/. Va antes de cualquier salida de la página, porque redirige
function redirigirSesionAbierta(string $raiz): void
{
    if (tieneClavePendiente()) {
        header('Location: ' . $raiz . 'vecino/primer-ingreso.php');
        exit();
    }
    if (tieneSesionActiva('vecino')) {
        header('Location: ' . $raiz . 'vecino/incidencias/index.php');
        exit();
    }
}

// para los endpoints: devuelve el id del usuario o responde 401
function requerirSesion(string $rol): int
{
    if (!tieneSesionActiva($rol)) {
        responderJson(['success' => false, 'message' => 'La sesión no está activa o expiró.'], 401);
    }
    return (int) $_SESSION['usr_id'];
}

// el rol de sesión siempre es 'vecino' (RF-USR-03); estas funciones consultan el rol de gestión real en la base
function exigirRol(PDO $bd, int $idUsuario, string $rol): void
{
    if (Usuario::rolGestion($bd, $idUsuario) !== $rol) {
        responderJson(['success' => false, 'message' => 'No tenés permiso para hacer esto.'], 403);
    }
}

function exigirRaiz(PDO $bd, int $idUsuario): void
{
    exigirRol($bd, $idUsuario, 'administrador');
    if (!Usuario::esRaiz($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'Solo el administrador raíz puede hacer esto.'], 403);
    }
}

// RF-OPE-01: el operario activo siempre tiene una instalación asignada; devuelve su ID
function exigirOperario(PDO $bd, int $idUsuario): int
{
    exigirRol($bd, $idUsuario, 'operario');
    return Usuario::instalacionOperario($bd, $idUsuario);
}

// para las páginas del panel: devuelve el usuario o redirige al login o al inicio del vecino; $raiz es la ruta hasta src/vista/
function exigirRolPagina(PDO $bd, string $rol, string $raiz): array
{
    if (!tieneSesionActiva('vecino')) {
        header('Location: ' . $raiz . (tieneClavePendiente() ? 'vecino/primer-ingreso.php' : 'inicio/signin.php'));
        exit();
    }
    $usuario = Usuario::porId($bd, (int) $_SESSION['usr_id']);
    // el vecino es el perfil de todos los usuarios; los demás tienen que ser su rol de gestión
    if (!$usuario || ($rol !== 'vecino' && $usuario['rolGestion'] !== $rol)) {
        header('Location: ' . $raiz . ($usuario ? 'vecino/incidencias/index.php' : 'inicio/signin.php'));
        exit();
    }
    return $usuario;
}
