<?php

class Usuario {
//Base de datos falsa (para probar el login)   
private static array $usuarios = [
        [
            "email" => "marcela@sigeru.com",
            "password" => "1234",
        ]
    ];

    public static function buscarPorEmail(string $email): ?array {
        foreach (self::$usuarios as $usuario) {
            if ($usuario["email"] === $email) {
                return $usuario;
            }
        }
        return null;
    }

    public static function crear(array $datos): array {
        self::$usuarios[] = $datos;
        return $datos;
    }

    public static function listar(): array {
        return self::$usuarios;
    }
}