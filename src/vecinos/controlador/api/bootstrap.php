<?php
// controlador/api/bootstrap.php
// Bootstrap común para los endpoints JSON del dashboard de vecinos.

session_start();
require_once __DIR__ . '/../conexion.php';

header('Content-Type: application/json; charset=UTF-8');

function json_response($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit();
}

function require_vecino_id(): int
{
    if (empty($_SESSION['usr_id']) || ($_SESSION['usr_rol'] ?? '') !== 'vecino') {
        json_response(['success' => false, 'message' => 'No hay sesión activa'], 401);
    }
    return (int) $_SESSION['usr_id'];
}
