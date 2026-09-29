<?php
require_once __DIR__ . '/respuesta.php';

try {
    $bd = new PDO('mysql:host=localhost;dbname=grum;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo conectar con la base de datos.'], 500);
}
