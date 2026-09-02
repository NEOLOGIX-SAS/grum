<?php

require_once __DIR__ . '/../Services/AuthService.php';
require_once __DIR__ . '/../Utils/Response.php';

class AuthController
{
    private $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function login()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $email = $data['email'] ?? null;
        $contrasena = $data['contrasena'] ?? null;

        $resultado = $this->authService->login($email, $contrasena);

        if ($resultado['success']) {
            Response::success($resultado['data'], $resultado['message']);
        } else {
            Response::error($resultado['message'], $resultado['code']);
        }
    }
}