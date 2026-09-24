<?php

require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

function usuarioToPerfil(array $u): array
{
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
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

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
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
