<?php
// models/Usuario.php

class Usuario {

    private $Usuarios = [
        1 => ['id' => 1, 'nombre' => 'Facu', 'email' => 'facu@example.com', 'password' => '123456', 'direccion' => 'Av. 18 de Julio 1234'],
        2 => ['id' => 2, 'nombre' => 'Ana Gómez', 'email' => 'ana@example.com', 'password' => 'abcdef', 'direccion' => 'Bvar. Artigas 500'],
        3 => ['id' => 3, 'nombre' => 'Martín Silva', 'email' => 'martin@example.com', 'password' => 'qwerty', 'direccion' => 'Rambla 300'],
    ];

    public function getById($id) {
        return $this->Usuarios[$id] ?? null;
    }

    public function getAll() {
        return array_values($this->Usuarios);
    }

    public function getByEmail($email) {
        foreach ($this->Usuarios as $usuario) {
            if ($usuario['email'] === $email) {
                return $usuario;
            }
        }
        return null;
    }

    public function crear(array $datos): array {
        $this->Usuarios[] = $datos; // ojo: ver nota abajo sobre las keys
        return $datos;
    }

    public function update($id, $data) {
        if (!isset($this->Usuarios[$id])) {
            return false;
        }
        return true;
    }

}