<?php
require_once __DIR__ . '/respuesta.php';

class Database
{
    private static $host = "localhost";
    private static $database = "grum";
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
try {
    $bd = new PDO('mysql:host=localhost;dbname=grum;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo conectar con la base de datos.'], 500);
}
