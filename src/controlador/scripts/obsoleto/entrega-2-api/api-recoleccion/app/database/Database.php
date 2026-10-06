<?php

class Database
{
    private static $host = "localhost";
    private static $database = "sigeru";
    private static $usuario = "root";
    private static $password = "";

    public static function conectar()
    {
        $conexion = new mysqli(
            self::$host,
            self::$usuario,
            self::$password,
            self::$database
        );

        if ($conexion->connect_error) {
            die("Error de conexión: " . $conexion->connect_error);
        }

        $conexion->set_charset("utf8mb4");

        return $conexion;
    }
}

