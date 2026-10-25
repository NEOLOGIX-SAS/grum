<?php
require_once __DIR__ . '/../modelos/Incidencia.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../core/sesion.php';

// vecino: solo sus propias incidencias, con el resumen del sistema
function listarIncidenciasPropias(PDO $bd, int $idUsuario): array
{
    return [
        'incidencias' => Incidencia::deUsuario($bd, $idUsuario),
        'resumen' => Incidencia::resumen($bd)
    ];
}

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

// RF-INC-02: el administrador consulta todas las incidencias, ordenadas por la columna elegida
function listarIncidencias(PDO $bd, int $idAdmin, string $orden): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Incidencia::todas($bd, $orden);
}

// RF-MAP-02: el administrador ve en el mapa las incidencias abiertas
function listarIncidenciasAbiertas(PDO $bd, int $idAdmin): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Incidencia::abiertas($bd);
}

// RF-INC-02: el administrador solo puede pasar una incidencia abierta o en curso a cancelada; su ruta de resolución sin iniciar se cancela
// y la que está en curso se finaliza
function cancelarIncidencia(PDO $bd, int $idAdmin, int $idIncidencia): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    try {
        $cancelada = Incidencia::cancelar($bd, $idIncidencia, $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo cancelar la incidencia.'], 500);
    }
    if (!$cancelada) {
        responderJson(['success' => false, 'message' => 'Solo se puede cancelar una incidencia Abierta o En curso.'], 409);
    }
}

// RF-INC-02, RF-INC-04: el cuadrillero consulta solo las incidencias de sus rutas de resolución
function listarIncidenciasAsignadas(PDO $bd, int $idCuadrillero): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return Incidencia::deCuadrillero($bd, $idCuadrillero);
}

// RF-INC-02: el cuadrillero solo puede pasar a resuelta la incidencia de una ruta suya en curso
function resolverIncidencia(PDO $bd, int $idCuadrillero, int $idIncidencia): void
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    if (!Incidencia::resolver($bd, $idIncidencia, $idCuadrillero)) {
        responderJson(['success' => false, 'message' => 'Solo podés resolver una incidencia En curso de una ruta tuya que esté iniciada.'], 409);
    }
}
