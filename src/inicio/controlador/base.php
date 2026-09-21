<?php
header('Content-Type: application/json; charset=UTF-8');

function responder(bool $ok, string $mensaje, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode(['ok' => $ok, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit();
}

// la contraseña se une al salt y se hashea con SHA-256 (hexadecimal en minúsculas)
function hashClave(string $clave, string $salt): string
{
    return hash('sha256', $clave . $salt);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', 405);
}

try {
    $bd = new PDO('mysql:host=localhost;dbname=grum;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    responder(false, 'No se pudo conectar con la base de datos.', 500);
}
