<?php
require_once __DIR__ . '/bootstrap.php';

const MOTIVOS = ['Rotura', 'Desborde', 'Basura fuera de lugar', 'Vandalizado', 'Otro'];

$idUsuario = require_vecino_id();

// minutos desde la apertura: hasta la resolución si ya se resolvió, y ninguno si fue cancelada
$sqlIncidencia = "SELECT id_incidencia AS id, motivo, descripcion, estado, id_contenedor AS idContenedor,
        DATE_FORMAT(fecha_hora_creacion, '%d/%m/%Y %H:%i') AS fecha,
        IF(estado = 'Cancelada', NULL,
           TIMESTAMPDIFF(MINUTE, fecha_hora_creacion, COALESCE(fecha_hora_resolucion, NOW()))) AS minutos
     FROM incidencia ";

function formatearIncidencia(array $fila): array
{
    $fila['id'] = (int) $fila['id'];
    $fila['idContenedor'] = (int) $fila['idContenedor'];
    $fila['minutos'] = $fila['minutos'] === null ? null : (int) $fila['minutos'];
    return $fila;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $consulta = $pdo->prepare($sqlIncidencia . 'WHERE id_usuario_reporta = ? ORDER BY fecha_hora_creacion DESC, id_incidencia DESC');
    $consulta->execute([$idUsuario]);

    // el vecino solo ve el detalle de sus incidencias, pero sí los totales del sistema
    $resumen = $pdo->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(fecha_hora_creacion >= NOW() - INTERVAL 7 DAY), 0) AS reportadas7d,
                COALESCE(SUM(estado = 'Resuelta' AND fecha_hora_resolucion >= NOW() - INTERVAL 7 DAY), 0) AS resueltas7d
         FROM incidencia"
    )->fetch();

    json_response(['success' => true, 'data' => [
        'incidencias' => array_map('formatearIncidencia', $consulta->fetchAll()),
        'resumen' => array_map('intval', $resumen)
    ]]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true) ?? [];

    $motivo = trim($datos['motivo'] ?? '');
    $idContenedor = filter_var($datos['idContenedor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $descripcion = trim($datos['descripcion'] ?? '');

    if (!in_array($motivo, MOTIVOS, true)) {
        json_response(['success' => false, 'message' => 'Elegí un motivo de la lista.'], 400);
    }
    if ($idContenedor === false) {
        json_response(['success' => false, 'message' => 'Indicá el ID del contenedor, que es un número.'], 400);
    }
    if ($descripcion === '' || mb_strlen($descripcion) > 2000) {
        json_response(['success' => false, 'message' => 'Describí el problema en hasta 2000 caracteres.'], 400);
    }

    $consulta = $pdo->prepare("SELECT 1 FROM contenedor WHERE id_contenedor = ? AND estado_operativo <> 'Eliminado'");
    $consulta->execute([$idContenedor]);
    if (!$consulta->fetch()) {
        json_response(['success' => false, 'message' => 'No existe un contenedor con ese ID.'], 404);
    }

    try {
        $pdo->prepare(
            'INSERT INTO incidencia (motivo, descripcion, id_usuario_reporta, id_contenedor) VALUES (?, ?, ?, ?)'
        )->execute([$motivo, $descripcion, $idUsuario, $idContenedor]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        json_response(['success' => false, 'message' => 'No se pudo enviar el reporte, intentá de nuevo.'], 500);
    }

    $consulta = $pdo->prepare($sqlIncidencia . 'WHERE id_incidencia = ?');
    $consulta->execute([$pdo->lastInsertId()]);

    json_response(['success' => true, 'data' => formatearIncidencia($consulta->fetch())], 201);
}

json_response(['success' => false, 'message' => 'Método no permitido'], 405);
