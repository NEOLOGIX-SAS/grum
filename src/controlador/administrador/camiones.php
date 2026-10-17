<?php
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/pedido-tabla.php';
require_once __DIR__ . '/../modelos/Ruta.php';

// RF-CAM-01: datos opcionales que piden el alta y la modificación; los vacíos se guardan como NULL
function validarDatosOpcionalesCamion(array $datos): array
{
    $combustible = ($datos['capacidadCombustible'] ?? '') === '' ? null : filter_var($datos['capacidadCombustible'], FILTER_VALIDATE_FLOAT);
    $anio = ($datos['anio'] ?? '') === '' ? null : filter_var($datos['anio'], FILTER_VALIDATE_INT);
    $marca = trim($datos['marca'] ?? '');
    $modelo = trim($datos['modelo'] ?? '');

    if ($combustible === false || ($combustible !== null && $combustible <= 0)) {
        responderJson(['success' => false, 'message' => 'La capacidad de combustible debe ser un número mayor a 0.'], 400);
    }
    if ($anio === false || ($anio !== null && ($anio <= 0 || $anio > 65535))) {
        responderJson(['success' => false, 'message' => 'El año debe ser un número entero positivo.'], 400);
    }
    if (mb_strlen($marca) > 50 || mb_strlen($modelo) > 50) {
        responderJson(['success' => false, 'message' => 'La marca y el modelo pueden tener hasta 50 caracteres.'], 400);
    }
    return [
        'capacidadCombustible' => $combustible, 'anio' => $anio,
        'marca' => $marca === '' ? null : $marca, 'modelo' => $modelo === '' ? null : $modelo,
    ];
}

// RF-CAM-01: solo el administrador da de alta camiones
function crearCamion(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    // la matrícula se guarda sin espacios ni guiones y en mayúsculas
    $matricula = strtoupper(preg_replace('/[\s-]/', '', $datos['matricula'] ?? ''));
    $capacidadCarga = filter_var($datos['capacidadCarga'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacidadTripulacion = filter_var($datos['capacidadTripulacion'] ?? null, FILTER_VALIDATE_INT);
    $tipoCarga = $datos['tipoCarga'] ?? '';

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

    $fila = [
        'matricula' => $matricula, 'capacidadCarga' => $capacidadCarga, 'capacidadTripulacion' => $capacidadTripulacion, 'tipoCarga' => $tipoCarga,
    ] + validarDatosOpcionalesCamion($datos);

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

// RF-CAM-02: todos los datos de un camión, con su última ruta y quién lo modificó por última vez
function obtenerDetalleCamion(PDO $bd, int $idAdmin, string $matricula): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $detalle = Camion::detalle($bd, $matricula);
    if (!$detalle) {
        responderJson(['success' => false, 'message' => 'Camión no encontrado.'], 404);
    }
    return [...$detalle, 'rutaUltima' => $detalle['idRutaUltima'] === null ? null : Ruta::codigo($detalle['idRutaUltima'])];
}

// RF-CAM-02: el administrador modifica los datos opcionales y el estado; la matrícula y los demás datos necesarios no cambian
function modificarCamion(PDO $bd, int $idAdmin, array $datos): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    $matricula = strtoupper(trim($datos['matricula'] ?? ''));
    $estadoActual = Camion::estado($bd, $matricula);
    if ($estadoActual === null) {
        responderJson(['success' => false, 'message' => 'Camión no encontrado.'], 404);
    }
    if (!in_array($estadoActual, Camion::ESTADOS_MODIFICABLES, true)) {
        responderJson(['success' => false, 'message' => "El camión está \"$estadoActual\" y no se puede modificar."], 409);
    }
    $estado = $datos['estado'] ?? '';
    if (!in_array($estado, Camion::ESTADOS_MODIFICABLES, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un estado válido: Disponible, No disponible o Mantenimiento.'], 400);
    }
    $opcionales = validarDatosOpcionalesCamion($datos);

    try {
        $modificado = Camion::modificar($bd, $matricula, $opcionales, $estado, $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo modificar el camión.'], 500);
    }
    // la ruta pudo arrancar mientras se editaba
    if (!$modificado) {
        responderJson(['success' => false, 'message' => 'El camión cambió de estado y ya no se puede modificar.'], 409);
    }
}

// RF-CAM-02: el administrador consulta los camiones de a tramos, por matrícula, marca, modelo o año, tipo de carga y estado
function listarCamiones(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!esListaPermitida($filtros['tipos'], Camion::TIPOS_CARGA) || !esListaPermitida($filtros['estados'], Camion::ESTADOS)) {
        responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
    }
    $camiones = Camion::listar($bd, validarPedidoTabla($filtros, Camion::ORDEN_LISTADO));
    return array_map(fn($c) => [...$c, 'rutaUltima' => $c['idRutaUltima'] === null ? null : Ruta::codigo($c['idRutaUltima'])], $camiones);
}

// RF-CAM-03: solo el administrador da de baja, y no un camión en circulación
function darBajaCamion(PDO $bd, int $idAdmin, string $matricula): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    $estado = Camion::estado($bd, $matricula);
    if ($estado === null) {
        responderJson(['success' => false, 'message' => 'Camión no encontrado.'], 404);
    }
    if ($estado === 'Dado de baja') {
        responderJson(['success' => false, 'message' => 'El camión ya está dado de baja.'], 409);
    }
    if ($estado === 'En circulación' || !Camion::darBaja($bd, $matricula, $idAdmin)) {
        responderJson(['success' => false, 'message' => 'No se puede dar de baja un camión en circulación.'], 409);
    }
}

// RF-CAM-02: todos los camiones, filtrados por matrícula y estado, por ejemplo para elegir el de una ruta nueva
function buscarCamiones(PDO $bd, int $idUsuario, array $filtros): array
{
    exigirRol($bd, $idUsuario, 'administrador');
    return Camion::buscar($bd, $filtros);
}
