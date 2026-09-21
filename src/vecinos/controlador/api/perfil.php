<?php
require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

function obtenerPerfil(PDO $pdo, int $idUsuario): array
{
    $consulta = $pdo->prepare(
        "SELECT u.nombre, u.email, e.ci, DATE_FORMAT(e.vencimiento_carne_salud, '%d/%m/%Y') AS vencimientoCarne
         FROM usuario u LEFT JOIN empleado e ON e.id_usuario = u.id_usuario
         WHERE u.id_usuario = ?"
    );
    $consulta->execute([$idUsuario]);
    $perfil = $consulta->fetch();

    if (!$perfil) {
        json_response(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    }
    $perfil['esEmpleado'] = $perfil['ci'] !== null;
    return $perfil;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_response(['success' => true, 'data' => obtenerPerfil($pdo, $idUsuario)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    $actual = obtenerPerfil($pdo, $idUsuario);

    // el empleado solo puede cambiar su email: el nombre lo modifica un administrador
    $nombre = $actual['esEmpleado'] ? $actual['nombre'] : trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');

    if (!nombreValido($nombre)) {
        json_response(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!emailValido($email)) {
        json_response(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }

    try {
        $pdo->prepare(
            'UPDATE usuario SET nombre = ?, email = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([$nombre, $email, $idUsuario, $idUsuario]);
    } catch (PDOException $e) {
        // 1062: el email ya lo tiene otra cuenta (clave única de la tabla usuario)
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            json_response(['success' => false, 'message' => 'Ese correo ya está registrado en otra cuenta.'], 409);
        }
        error_log($e->getMessage());
        json_response(['success' => false, 'message' => 'No se pudieron guardar los cambios.'], 500);
    }

    $_SESSION['usr_nombre'] = $nombre;
    $_SESSION['usr_email'] = $email;

    json_response(['success' => true, 'data' => obtenerPerfil($pdo, $idUsuario)]);
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
