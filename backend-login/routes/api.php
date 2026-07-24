<?php

require_once __DIR__ . '/../app/Controllers/AuthController.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'];

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = '/backend-login/public'; 
$endpoint = str_replace($basePath, '', $requestUri);
$endpoint = rtrim($endpoint, '/');

$authController = new AuthController();

switch (true) {
    case ($endpoint === '/login' && $method === 'POST'):
        $authController->login();
        break;

    default:
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Endpoint no encontrado"]);
        break;
}