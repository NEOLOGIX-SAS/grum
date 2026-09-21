<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../conexion.php';

const TIMEOUT_SESION = 3600;

function json_response($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function require_vecino_id(): int
{
    if (empty($_SESSION['usr_id']) || ($_SESSION['usr_rol'] ?? '') !== 'vecino') {
        json_response(['success' => false, 'message' => 'No hay sesión activa'], 401);
    }

    // la sesión vence después de una hora sin actividad
    if (time() - ($_SESSION['ultima_actividad'] ?? 0) > TIMEOUT_SESION) {
        $_SESSION = [];
        session_destroy();
        json_response(['success' => false, 'message' => 'La sesión expiró por inactividad'], 401);
    }
    $_SESSION['ultima_actividad'] = time();

    return (int) $_SESSION['usr_id'];
}

// la contraseña se une al salt y se hashea con SHA-256 (hexadecimal en minúsculas)
function hashClave(string $clave, string $salt): string
{
    return hash('sha256', $clave . $salt);
}

// salt de 12 caracteres alfanuméricos elegidos con el generador aleatorio seguro del sistema
function generarSalt(int $largo = 12): string
{
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $salt = '';
    for ($i = 0; $i < $largo; $i++) {
        $salt .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    }
    return $salt;
}

function nombreValido(string $nombre): bool
{
    return preg_match('/^[\p{L} ]+$/u', $nombre) === 1 && mb_strlen($nombre) <= 100;
}

function emailValido(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 254;
}

// 12 caracteres o más, con minúscula, mayúscula, número y carácter especial
function claveValida(string $clave): bool
{
    return mb_strlen($clave) >= 12 && preg_match('/\p{Ll}/u', $clave) === 1 && preg_match('/\p{Lu}/u', $clave) === 1
        && preg_match('/[0-9]/', $clave) === 1 && preg_match('/[^\p{L}\p{N}]/u', $clave) === 1;
}
