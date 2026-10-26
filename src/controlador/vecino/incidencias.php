<?php
require_once __DIR__ . '/../modelos/Incidencia.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../core/sesion.php';

// RF-INC-02, RF-INC-04: el vecino solo ve sus propias incidencias, con el resumen del sistema
function listarIncidenciasPropias(PDO $bd, int $idUsuario): array
{
    return [
        'incidencias' => Incidencia::deUsuario($bd, $idUsuario),
        'resumen' => Incidencia::resumen($bd)
    ];
}

// RF-INC-01: el vecino reporta una incidencia sobre un contenedor activo
function reportarIncidencia(PDO $bd, int $idUsuario, array $datos): array
{
    $motivo = trim($datos['motivo'] ?? '');
    $idContenedor = filter_var($datos['idContenedor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $descripcion = trim($datos['descripcion'] ?? '');

    if (!in_array($motivo, Incidencia::MOTIVOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un motivo de la lista.'], 400);
    }
    if ($idContenedor === false) {
        responderJson(['success' => false, 'message' => 'Indicá el ID del contenedor, que es un número.'], 400);
    }
    if ($descripcion === '' || mb_strlen($descripcion) > 2000) {
        responderJson(['success' => false, 'message' => 'Describí el problema en hasta 2000 caracteres.'], 400);
    }
    if (!Contenedor::existeActivo($bd, $idContenedor)) {
        responderJson(['success' => false, 'message' => 'No existe un contenedor con ese ID.'], 404);
    }

    try {
        return Incidencia::crear($bd, $idUsuario, $motivo, $idContenedor, $descripcion);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo enviar el reporte, intentá de nuevo.'], 500);
    }
}
