<?php
<<<<<<< HEAD

=======
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b
require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

function obtenerPerfil(PDO $pdo, int $idUsuario): array
{
<<<<<<< HEAD
    return [
        'name'    => $u['nombre'],
        'email'   => $u['email'],
        'phone'   => '',
        'barrio'  => '',
        'address' => '',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT nombre, email FROM usuario WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        json_response(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    }

    json_response(['success' => true, 'data' => usuarioToPerfil($usuario)]);
=======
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
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];
    $actual = obtenerPerfil($pdo, $idUsuario);

<<<<<<< HEAD
    $nombre = trim($input['name'] ?? '');
    $email  = trim($input['email'] ?? '');

    if ($nombre === '' || $email === '') {
        json_response(['success' => false, 'message' => 'Nombre y email son obligatorios'], 400);
    }

    if (!preg_match('/^[\p{L} ]+$/u', $nombre)) {
        json_response(['success' => false, 'message' => 'El nombre solo puede contener letras y espacios'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['success' => false, 'message' => 'El email no es válido'], 400);
    }

    $stmt = $pdo->prepare('SELECT id_usuario FROM usuario WHERE email = ? AND id_usuario <> ?');
    $stmt->execute([$email, $idUsuario]);
    if ($stmt->fetch()) {
        json_response(['success' => false, 'message' => 'Ya existe una cuenta con ese email'], 409);
    }

    $stmt = $pdo->prepare('
        UPDATE usuario
        SET nombre = ?, email = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ?
        WHERE id_usuario = ?
    ');
    $stmt->execute([$nombre, $email, $idUsuario, $idUsuario]);

    $_SESSION['usr_nombre'] = $nombre;
    $_SESSION['usr_email']  = $email;

    json_response(['success' => true, 'data' => usuarioToPerfil(['nombre' => $nombre, 'email' => $email])]);
=======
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
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
