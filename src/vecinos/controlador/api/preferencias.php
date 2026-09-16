<?php
// controlador/api/preferencias.php
// GET  -> devuelve las preferencias de notificación del vecino logueado
// POST -> actualiza esas preferencias

require_once __DIR__ . '/bootstrap.php';

$idUsuario = require_vecino_id();

function preferenciasToJson(array $p): array
{
    return [
        'email'      => (bool) $p['email_activo'],
        'whatsapp'   => (bool) $p['whatsapp_activo'],
        'reminder'   => (bool) $p['recordatorio_activo'],
        'newsletter' => (bool) $p['newsletter_activo'],
    ];
}

function fetchOrCreatePreferencias(PDO $pdo, int $idUsuario): array
{
    $stmt = $pdo->prepare('SELECT * FROM preferencias_notificacion WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    $pref = $stmt->fetch();

    if (!$pref) {
        $pdo->prepare('INSERT INTO preferencias_notificacion (id_usuario) VALUES (?)')->execute([$idUsuario]);
        $stmt->execute([$idUsuario]);
        $pref = $stmt->fetch();
    }

    return $pref;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_response(['success' => true, 'data' => preferenciasToJson(fetchOrCreatePreferencias($pdo, $idUsuario))]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $email      = !empty($input['email']) ? 1 : 0;
    $whatsapp   = !empty($input['whatsapp']) ? 1 : 0;
    $reminder   = !empty($input['reminder']) ? 1 : 0;
    $newsletter = !empty($input['newsletter']) ? 1 : 0;

    fetchOrCreatePreferencias($pdo, $idUsuario);

    $stmt = $pdo->prepare('
        UPDATE preferencias_notificacion
        SET email_activo = ?, whatsapp_activo = ?, recordatorio_activo = ?, newsletter_activo = ?
        WHERE id_usuario = ?
    ');
    $stmt->execute([$email, $whatsapp, $reminder, $newsletter, $idUsuario]);

    json_response(['success' => true, 'data' => [
        'email' => (bool) $email, 'whatsapp' => (bool) $whatsapp,
        'reminder' => (bool) $reminder, 'newsletter' => (bool) $newsletter,
    ]]);
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
