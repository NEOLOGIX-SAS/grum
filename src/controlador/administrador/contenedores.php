<?php
// módulo de contenedores (RF-CON): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../scripts/modelos/Contenedor.php';
require_once __DIR__ . '/../scripts/sesion.php';

// RF-CON-01: solo el administrador da de alta contenedores
function contenedores_crear(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');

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
    exigirRol($bd, $idAdmin, 'administrador');
    return Contenedor::buscar($bd, $filtros);
}
