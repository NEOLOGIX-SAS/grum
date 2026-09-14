<?php
// controlador/api/incidencias.php
// GET  -> lista las incidencias reportadas por el vecino logueado
// POST -> crea una nueva incidencia
//
// Nota: la foto adjunta (campo "photo") todavía no se guarda en disco,
// se ignora si viene en el request.

require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

function incidenciaToJson(array $row): array
{
    return [
        'id'          => 'INC-' . strtoupper(substr($row['uuid'], 0, 8)),
        'type'        => $row['motivo'],
        'barrio'      => $row['barrio'],
        'address'     => $row['direccion'],
        'description' => $row['descripcion'],
        'date'        => date('d/m/Y', strtotime($row['fecha'])),
        'status'      => $row['estado'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('
        SELECT uuid, motivo, barrio, direccion, descripcion, estado, fecha
        FROM incidencias
        WHERE id_usuario = ?
        ORDER BY fecha DESC, hora DESC
    ');
    $stmt->execute([$idUsuario]);

    json_response(['success' => true, 'data' => array_map('incidenciaToJson', $stmt->fetchAll())]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $type        = trim($input['type'] ?? '');
    $barrio      = trim($input['barrio'] ?? '');
    $address     = trim($input['address'] ?? '');
    $description = trim($input['description'] ?? '');

    if ($type === '' || $barrio === '' || $description === '') {
        json_response(['success' => false, 'message' => 'Tipo, barrio y descripción son obligatorios'], 400);
    }

    $uuid = sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );

    $stmt = $pdo->prepare('
        INSERT INTO incidencias (uuid, motivo, barrio, direccion, descripcion, estado, fecha, hora, id_contenedor, id_usuario)
        VALUES (?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), NULL, ?)
    ');
    $stmt->execute([$uuid, $type, $barrio, $address, $description, 'recibido', $idUsuario]);

    $stmt = $pdo->prepare('SELECT uuid, motivo, barrio, direccion, descripcion, estado, fecha FROM incidencias WHERE uuid = ?');
    $stmt->execute([$uuid]);

    json_response(['success' => true, 'data' => incidenciaToJson($stmt->fetch())], 201);
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
