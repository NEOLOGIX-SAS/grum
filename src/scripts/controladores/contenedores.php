<?php
// módulo de contenedores (RF-CON): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/usuarios.php';

// RF-CON-01: solo el administrador da de alta contenedores
function contenedores_crear(PDO $bd, int $idAdmin, array $datos): array
{
    usuarios_exigirAdmin($bd, $idAdmin);

    $tipo = $datos['tipo'] ?? '';
    $estado = $datos['estado'] ?? '';
    $latitud = filter_var($datos['latitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitud = filter_var($datos['longitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacidad = filter_var($datos['capacidad'] ?? null, FILTER_VALIDATE_FLOAT);
    $esRepuesto = filter_var($datos['esRepuesto'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if (!in_array($tipo, Contenedor::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un tipo de residuo válido.'], 400);
    }
    if (!in_array($estado, Contenedor::ESTADOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un estado operativo válido.'], 400);
    }
    if ($latitud === false || $latitud < -90 || $latitud > 90) {
        responderJson(['success' => false, 'message' => 'La latitud debe ser un número entre -90 y 90.'], 400);
    }
    if ($longitud === false || $longitud < -180 || $longitud > 180) {
        responderJson(['success' => false, 'message' => 'La longitud debe ser un número entre -180 y 180.'], 400);
    }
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

function contenedores_buscar(PDO $bd, int $idAdmin, array $filtros): array
{
    usuarios_exigirAdmin($bd, $idAdmin);
    return Contenedor::buscar($bd, $filtros);
}

// RF-CON-02: el cuadrillero modifica la fecha de recogida de un contenedor de su ruta en curso
function contenedores_registrarRecogida(PDO $bd, int $idCuadrillero, array $datos): array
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
