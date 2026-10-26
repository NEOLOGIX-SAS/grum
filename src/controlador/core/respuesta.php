<?php
// los decimales van al JSON con los dígitos justos (-34.78257) aunque el php.ini pida más, como el serialize_precision=100 de XAMPP
ini_set('serialize_precision', '-1');

// envía la respuesta JSON con el formato común del sistema ({ success, data, message }) y termina
function responderJson(array $cuerpo, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
    exit();
}

// responde 405 si el método HTTP de la petición no es uno de los permitidos
function exigirMetodo(string ...$metodos): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $metodos, true)) {
        responderJson(['success' => false, 'message' => 'Método no permitido'], 405);
    }
}
