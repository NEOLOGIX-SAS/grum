<?php

class Usuario
{
    private $usuarios;

    public function __construct()
    {
        require_once __DIR__ . '/../../data/usuarios.php';

        $this->usuarios = $usuarios;
    }

    public function buscarPorEmail($email)
    {
        foreach ($this->usuarios as $usuario) {

            if ($usuario["email"] === $email) {
                return $usuario;
            }

        }

        return null;
    }
}