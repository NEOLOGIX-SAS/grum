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
            return [
                'success' => false,
                'message' => 'Correo y contraseña son requeridos',
                'code'    => 400
            ];
        }

        $usuario = $this->usuarioModel->autenticar($email, $contrasena);

        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Credenciales inválidas',
                'code'    => 401
            ];
        }

        // Iniciar sesión para guardar el estado en el servidor
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['rol']        = $usuario['rol'];

        // Definir redirección según el perfil
        $redirect = ($usuario['rol'] === 'admin') 
            ? '../../src/administracion/vista/admin.html' 
            : '../../src/administracion/perfil.html';

        return [
            'success' => true,
            'message' => 'Login exitoso',
            'data'    => [
                'redirect' => $redirect,
                'usuario'  => [
                    'id'     => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'email'  => $usuario['email'],
                    'rol'    => $usuario['rol']
                ]
            ]
        ];
    }
}