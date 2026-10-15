<?php
require_once __DIR__ . '/../scripts/modelos/Contenedor.php';
require_once __DIR__ . '/../scripts/modelos/Ruta.php';
require_once __DIR__ . '/../scripts/sesion.php';
require_once __DIR__ . '/../scripts/pedido-tabla.php';

// datos que piden el alta y la modificación: tipo de residuo, estado operativo, ubicación dentro de Montevideo y si es de repuesto
function validarDatosContenedor(array $datos): array
{
    $tipo = $datos['tipo'] ?? '';
    $estado = $datos['estado'] ?? '';
    $latitud = filter_var($datos['latitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitud = filter_var($datos['longitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $esRepuesto = filter_var($datos['esRepuesto'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if (!in_array($tipo, Contenedor::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un tipo de residuo válido.'], 400);
    }
    if (!in_array($estado, Contenedor::ESTADOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un estado operativo válido.'], 400);
    }
    [[$latitudSur, $longitudOeste], [$latitudNorte, $longitudEste]] = Contenedor::LIMITES_MONTEVIDEO;
    if ($latitud === false || $longitud === false || $latitud < $latitudSur || $latitud > $latitudNorte || $longitud < $longitudOeste || $longitud > $longitudEste) {
        responderJson(['success' => false, 'message' => 'La ubicación tiene que estar dentro de Montevideo.'], 400);
    }
    return [$tipo, $estado, $latitud, $longitud, $esRepuesto];
}

// RF-CON-01: solo el administrador da de alta contenedores
function crearContenedor(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    [$tipo, $estado, $latitud, $longitud, $esRepuesto] = validarDatosContenedor($datos);
    $capacidad = filter_var($datos['capacidad'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($capacidad === false || $capacidad <= 0) {
        responderJson(['success' => false, 'message' => 'La capacidad debe ser un número mayor a 0.'], 400);
    }

    try {
        $id = Contenedor::crear($bd, $tipo, $latitud, $longitud, $estado, $capacidad, $esRepuesto);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo crear el contenedor.'], 500);
    }
    return ['id' => $id];
}

// RF-CON-02: el administrador modifica el tipo de residuo, la ubicación, el estado operativo y si es de repuesto; la capacidad no cambia
function modificarContenedor(PDO $bd, int $idAdmin, array $datos): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    $idContenedor = (int) ($datos['idContenedor'] ?? 0);
    $actual = Contenedor::detalle($bd, $idContenedor);
    if (!$actual) {
        responderJson(['success' => false, 'message' => 'Contenedor no encontrado.'], 404);
    }
    [$tipo, $estado, $latitud, $longitud, $esRepuesto] = validarDatosContenedor($datos);

    // RF-CON-02: al desmarcar "repuesto" el contenedor sale a la calle, así que su ubicación tiene que cambiar
    $mismaUbicacion = round((float) $actual['latitud'], 7) === round($latitud, 7) && round((float) $actual['longitud'], 7) === round($longitud, 7);
    if ($actual['esRepuesto'] && !$esRepuesto && $mismaUbicacion) {
        responderJson(['success' => false, 'message' => 'Al dejar de ser de repuesto, indicá la nueva ubicación del contenedor.'], 400);
    }

    try {
        Contenedor::modificar($bd, $idContenedor, $tipo, $latitud, $longitud, $estado, $esRepuesto, $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo modificar el contenedor.'], 500);
    }
}

// RF-CON-02, RF-CON-03: el administrador consulta un contenedor con las rutas a las que está asociado; los eliminados no se muestran (RF-CON-05)
function obtenerDetalleContenedor(PDO $bd, int $idAdmin, int $idContenedor): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $detalle = Contenedor::detalle($bd, $idContenedor);
    if (!$detalle) {
        responderJson(['success' => false, 'message' => 'Contenedor no encontrado.'], 404);
    }
    $rutas = array_map(fn($r) => [...$r, 'codigo' => Ruta::codigo($r['id'])], Contenedor::rutas($bd, $idContenedor));
    return [...$detalle, 'rutas' => $rutas];
}

// RF-CON-05: solo el administrador da de baja, y no si el contenedor tiene incidencias sin resolver o está en alguna ruta
function eliminarContenedor(PDO $bd, int $idAdmin, int $idContenedor): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!Contenedor::existeActivo($bd, $idContenedor)) {
        responderJson(['success' => false, 'message' => 'El contenedor no existe o ya fue dado de baja.'], 404);
    }

    ['incidencias' => $incidencias, 'rutas' => $rutas] = Contenedor::impedimentosBaja($bd, $idContenedor);
    $motivos = [];
    if ($incidencias > 0) {
        $motivos[] = "tiene $incidencias incidencia(s) sin resolver";
    }
    if ($rutas > 0) {
        $motivos[] = "está asociado a $rutas ruta(s)";
    }
    if ($motivos) {
        responderJson(['success' => false, 'message' => 'No se puede dar de baja: ' . implode(' y ', $motivos) . '.'], 409);
    }

    Contenedor::eliminar($bd, $idContenedor, $idAdmin);
}

// RF-CON-01: el administrador consulta los contenedores de a tramos, por ID, tipo de residuo y estado operativo
function listarContenedores(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!esListaPermitida($filtros['tipos'], Contenedor::TIPOS) || !esListaPermitida($filtros['estados'], Contenedor::ESTADOS)) {
        responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
    }
    return Contenedor::listar($bd, validarPedidoTabla($filtros, Contenedor::ORDEN_LISTADO));
}

// todos los contenedores no eliminados, por ejemplo para el mapa
function buscarContenedores(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Contenedor::buscar($bd, $filtros);
}

// RF-CON-02: el cuadrillero modifica la fecha de recogida de un contenedor de su ruta en curso
function registrarRecogida(PDO $bd, int $idCuadrillero, array $datos): array
{
    usuarios_exigirRol($bd, $idCuadrillero, 'cuadrillero');

    $idContenedor = filter_var($datos['idContenedor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $datos['fecha'] ?? '');

    if ($idContenedor === false) {
        responderJson(['success' => false, 'message' => 'Indicá el ID del contenedor, que es un número.'], 400);
    }
    if (!$fecha || $fecha->format('Y-m-d\TH:i') !== $datos['fecha']) {
        responderJson(['success' => false, 'message' => 'Indicá una fecha y hora de recogida válida.'], 400);
    }
    // la fecha se compara con el reloj de la base, que es el que registra el resto de las fechas
    if ($fecha > new DateTime($bd->query('SELECT NOW()')->fetchColumn())) {
        responderJson(['success' => false, 'message' => 'La fecha de recogida no puede ser futura.'], 400);
    }
    if (!Ruta::contenedorEnRutaIniciada($bd, $idCuadrillero, $idContenedor)) {
        responderJson(['success' => false, 'message' => 'El contenedor no pertenece a ninguna de tus rutas en curso.'], 409);
    }

    try {
        Contenedor::registrarRecogida($bd, $idContenedor, $fecha->format('Y-m-d H:i:00'), $idCuadrillero);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo registrar la recogida.'], 500);
    }
    return ['idContenedor' => $idContenedor, 'ultimaRecogida' => $fecha->format('d/m/Y H:i')];
}
