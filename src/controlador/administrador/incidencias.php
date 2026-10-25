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

// RF-INC-02, RF-INC-04: el administrador consulta las incidencias de a tramos, o el historial de un contenedor
function listarIncidencias(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!esListaPermitida($filtros['motivos'], Incidencia::MOTIVOS) || !esListaPermitida($filtros['estados'], Incidencia::ESTADOS)) {
        responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
    }
    return Incidencia::listar($bd, validarPedidoTabla($filtros, Incidencia::ORDEN_LISTADO));
}

// RF-INC-02, RF-INC-04: el administrador consulta todos los datos de una incidencia
function obtenerDetalleIncidencia(PDO $bd, int $idAdmin, int $idIncidencia): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $incidencia = Incidencia::detalle($bd, $idIncidencia);
    if (!$incidencia) {
        responderJson(['success' => false, 'message' => 'Incidencia no encontrada.'], 404);
    }
    return $incidencia;
}

// RF-INC-02: la foto la ven el administrador, el vecino que la reportó y el cuadrillero que tiene asignada la incidencia; responde con la imagen,
// y sin permiso igual que sin foto, así no revela cuáles tienen
function enviarFotoIncidencia(PDO $bd, int $idUsuario, int $idIncidencia): void
{
    $incidencia = Incidencia::foto($bd, $idIncidencia);
    $rol = Usuario::rolGestion($bd, $idUsuario);
    $puedeVer = $incidencia && ($rol === 'administrador' || $incidencia['idVecino'] === $idUsuario
        || ($rol === 'cuadrillero' && in_array($idIncidencia, array_column(Incidencia::deCuadrillero($bd, $idUsuario), 'id'), true)));
    // el nombre guardado no puede salir de la carpeta de fotos
    $archivo = $puedeVer ? Incidencia::CARPETA_FOTOS . basename($incidencia['foto']) : '';
    $tipo = is_file($archivo) ? mime_content_type($archivo) : '';
    if (!in_array($tipo, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        responderJson(['success' => false, 'message' => 'Foto no encontrada.'], 404);
    }
    header("Content-Type: $tipo");
    header('Content-Length: ' . filesize($archivo));
    header('X-Content-Type-Options: nosniff');
    // la foto de una incidencia no cambia: el navegador la guarda, pero solo para este usuario
    header('Cache-Control: private, max-age=86400');
    readfile($archivo);
    exit();
}

// los totales del dashboard del administrador
function obtenerResumenIncidencias(PDO $bd, int $idAdmin): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Incidencia::resumen($bd);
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
