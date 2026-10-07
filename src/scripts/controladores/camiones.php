<?php
// módulo de camiones (RF-CAM): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/usuarios.php';

// RF-CAM-01: solo el administrador da de alta camiones
function camiones_crear(PDO $bd, int $idAdmin, array $datos): array
{
    usuarios_exigirAdmin($bd, $idAdmin);

    // la matrícula se guarda sin espacios ni guiones y en mayúsculas
    $matricula = strtoupper(preg_replace('/[\s-]/', '', $datos['matricula'] ?? ''));
    $capacidadCarga = filter_var($datos['capacidadCarga'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacidadTripulacion = filter_var($datos['capacidadTripulacion'] ?? null, FILTER_VALIDATE_INT);
    $tipoCarga = $datos['tipoCarga'] ?? '';
    $combustible = ($datos['capacidadCombustible'] ?? '') === '' ? null : filter_var($datos['capacidadCombustible'], FILTER_VALIDATE_FLOAT);
    $anio = ($datos['anio'] ?? '') === '' ? null : filter_var($datos['anio'], FILTER_VALIDATE_INT);
    $marca = trim($datos['marca'] ?? '');
    $modelo = trim($datos['modelo'] ?? '');

    if (!preg_match('/^[A-Z]{3}[0-9]{4}$/', $matricula)) {
        responderJson(['success' => false, 'message' => 'La matrícula debe tener 3 letras y 4 números (ej: SBA1234).'], 400);
    }
    if ($capacidadCarga === false || $capacidadCarga <= 0) {
        responderJson(['success' => false, 'message' => 'La capacidad de carga debe ser un número mayor a 0.'], 400);
    }
    if ($capacidadTripulacion === false || $capacidadTripulacion <= 0 || $capacidadTripulacion > 255) {
        responderJson(['success' => false, 'message' => 'La capacidad de tripulación debe ser un número entero mayor a 0.'], 400);
    }
    if (!in_array($tipoCarga, Camion::TIPOS_CARGA, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un tipo de carga válido.'], 400);
    }
    if ($combustible === false || ($combustible !== null && $combustible <= 0)) {
        responderJson(['success' => false, 'message' => 'La capacidad de combustible debe ser un número mayor a 0.'], 400);
    }
    if ($anio === false || ($anio !== null && ($anio <= 0 || $anio > 65535))) {
        responderJson(['success' => false, 'message' => 'El año debe ser un número entero positivo.'], 400);
    }
    if (mb_strlen($marca) > 50 || mb_strlen($modelo) > 50) {
        responderJson(['success' => false, 'message' => 'La marca y el modelo pueden tener hasta 50 caracteres.'], 400);
    }

    $fila = [
        'matricula' => $matricula, 'capacidadCarga' => $capacidadCarga, 'capacidadTripulacion' => $capacidadTripulacion,
        'tipoCarga' => $tipoCarga, 'capacidadCombustible' => $combustible, 'anio' => $anio,
        'marca' => $marca === '' ? null : $marca, 'modelo' => $modelo === '' ? null : $modelo,
    ];

    $estadoActual = Camion::estado($bd, $matricula);
    if ($estadoActual !== null && $estadoActual !== 'Dado de baja') {
        responderJson(['success' => false, 'message' => 'Ya existe un camión con esa matrícula.'], 409);
    }

    try {
        if ($estadoActual === 'Dado de baja') {
            Camion::reactivar($bd, $fila, $idAdmin);
        } else {
            Camion::crear($bd, $fila);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo registrar el camión.'], 500);
    }
    return ['matricula' => $matricula, 'reactivado' => $estadoActual === 'Dado de baja'];
}

// RF-CAM-02: el administrador filtra por matrícula y estado; el operario solo consulta por matrícula
function camiones_buscar(PDO $bd, int $idUsuario, array $filtros): array
{
    if (Usuario::rolGestion($bd, $idUsuario) === 'operario') {
        if ($filtros['matricula'] === '') {
            responderJson(['success' => false, 'message' => 'Indicá la matrícula del camión a consultar.'], 400);
        }
        return Camion::buscar($bd, ['matricula' => $filtros['matricula']]);
    }
    usuarios_exigirAdmin($bd, $idUsuario);
    return Camion::buscar($bd, $filtros);
}
