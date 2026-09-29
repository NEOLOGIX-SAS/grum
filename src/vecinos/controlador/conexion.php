<?php
<<<<<<< HEAD

$host = 'localhost';
$dbname = 'grum';
$username = 'root';
$password = '';

=======
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b
try {
    $pdo = new PDO('mysql:host=localhost;dbname=grum;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit(json_encode(['success' => false, 'message' => 'No se pudo conectar con la base de datos.']));
}
