<?php
require_once __DIR__ . '/respuesta.php';

try {
    // en el despliegue (compose.yaml), el servidor, el usuario y la clave llegan por variables de entorno; sin ellas, se usa la base de XAMPP
    $bd = new PDO('mysql:host=' . (getenv('BD_SERVIDOR') ?: 'localhost') . ';dbname=grum;charset=utf8mb4', getenv('BD_USUARIO') ?: 'root', getenv('BD_CLAVE') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo conectar con la base de datos.'], 500);
}
