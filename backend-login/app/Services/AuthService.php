<?php

require_once __DIR__ . '/../Models/Usuario.php';

class AuthService
{
    private $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
    }

    public function login($email, $contrasena)
    {
        if (empty($email) || empty($contrasena)) {
            return ["success" => false, "message" => "Debe completar email y contraseña", "code" => 400];
        }

        $usuario = $this->usuarioModel->buscarPorEmail($email);

        if (!$usuario) {
            return ["success" => false, "message" => "Usuario no encontrado", "code" => 401];
        }

        if (!password_verify($contrasena, $usuario["contrasena"])) {
            return ["success" => false, "message" => "Contraseña incorrecta", "code" => 401];
        }

        // Guarda los datos de la sesión (igual que hace el profe con $_SESSION,
        // pero acá no redireccionamos, solo dejamos al usuario "logueado")
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_rol'] = $usuario['rol'];

        $usuarioSinPass = $usuario;
        unset($usuarioSinPass['contrasena']); // nunca devolver el hash al cliente

        return ["success" => true, "message" => "Login exitoso", "code" => 200, "data" => $usuarioSinPass];
    }
}