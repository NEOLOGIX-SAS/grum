<?php
// controlador/api/perfil.php
// GET  -> devuelve los datos del vecino logueado
// POST -> actualiza esos datos

require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

function usuarioToPerfil(array $u): array
{
    return [
        'name'    => trim($u['nombre'] . ' ' . $u['apellido']),
        'email'   => $u['email'],
        'phone'   => $u['numero_telefono'],
        'barrio'  => $u['barrio'],
        'address' => $u['direccion'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT nombre, apellido, email, numero_telefono, direccion, barrio FROM usuario WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        json_response(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    }

    json_response(['success' => true, 'data' => usuarioToPerfil($usuario)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $name    = trim($input['name'] ?? '');
    $email   = trim($input['email'] ?? '');
    $phone   = trim($input['phone'] ?? '');
    $barrio  = trim($input['barrio'] ?? '');
    $address = trim($input['address'] ?? '');

    if ($name === '' || $email === '') {
        json_response(['success' => false, 'message' => 'Nombre y email son obligatorios'], 400);
    }

    $partes    = explode(' ', $name, 2);
    $nombre    = $partes[0];
    $apellido  = $partes[1] ?? '';

    $stmt = $pdo->prepare('
        UPDATE usuario
        SET nombre = ?, apellido = ?, email = ?, numero_telefono = ?, direccion = ?, barrio = ?
        WHERE id_usuario = ?
    ');
    $stmt->execute([$nombre, $apellido, $email, $phone, $address, $barrio, $idUsuario]);

    $_SESSION['usr_nombre'] = trim($nombre . ' ' . $apellido);
    $_SESSION['usr_email']  = $email;

    json_response(['success' => true, 'data' => usuarioToPerfil([
        'nombre' => $nombre, 'apellido' => $apellido, 'email' => $email,
        'numero_telefono' => $phone, 'direccion' => $address, 'barrio' => $barrio,
    ])]);
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
