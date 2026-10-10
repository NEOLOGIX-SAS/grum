<?php
// módulo de instalaciones (RF-INS): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../scripts/modelos/Instalacion.php';
require_once __DIR__ . '/../scripts/sesion.php';

// RF-INS-01: solo el administrador registra vertederos y centros de acopio
function instalaciones_crear(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    $tipo = $datos['tipo'] ?? '';
    $nombre = trim($datos['nombre'] ?? '');
    $latitud = filter_var($datos['latitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitud = filter_var($datos['longitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacidadTotal = filter_var($datos['capacidadTotal'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacidadOcupada = filter_var($datos['capacidadOcupada'] ?? null, FILTER_VALIDATE_FLOAT);
    $tolerancia = filter_var($datos['tolerancia'] ?? null, FILTER_VALIDATE_FLOAT);
    $tiposResiduo = array_values(array_unique((array) ($datos['tiposResiduo'] ?? [])));
    $razonSocial = trim($datos['razonSocial'] ?? '');
    $rut = preg_replace('/\D/', '', $datos['rut'] ?? '');

    if (!in_array($tipo, Instalacion::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí si es un vertedero o un centro de acopio.'], 400);
    }
    if ($nombre === '' || mb_strlen($nombre) > 100) {
        responderJson(['success' => false, 'message' => 'Indicá un nombre de hasta 100 caracteres.'], 400);
    }
    if ($latitud === false || $latitud < -90 || $latitud > 90) {
        responderJson(['success' => false, 'message' => 'La latitud debe ser un número entre -90 y 90.'], 400);
    }
    if ($longitud === false || $longitud < -180 || $longitud > 180) {
        responderJson(['success' => false, 'message' => 'La longitud debe ser un número entre -180 y 180.'], 400);
    }
    if ($capacidadTotal === false || $capacidadTotal <= 0) {
        responderJson(['success' => false, 'message' => 'La capacidad total debe ser un número mayor a 0.'], 400);
    }
    if ($capacidadOcupada === false || $capacidadOcupada < 0 || $capacidadOcupada > $capacidadTotal) {
        responderJson(['success' => false, 'message' => 'La capacidad ocupada debe estar entre 0 y la capacidad total.'], 400);
    }
    if ($tolerancia === false || $tolerancia < 0) {
        responderJson(['success' => false, 'message' => 'La tolerancia de capacidad debe ser un número positivo.'], 400);
    }
    if (!$tiposResiduo || array_diff($tiposResiduo, Instalacion::TIPOS_RESIDUO)) {
        responderJson(['success' => false, 'message' => 'Elegí al menos un tipo de residuo válido.'], 400);
    }
    if (mb_strlen($razonSocial) > 150) {
        responderJson(['success' => false, 'message' => 'La razón social puede tener hasta 150 caracteres.'], 400);
    }
    if ($rut !== '' && !rutValido($rut)) {
        responderJson(['success' => false, 'message' => 'El RUT no es válido según la nomenclatura de la DGI (12 dígitos).'], 400);
    }

    // RF-INS-03: al llegar al 100% de ocupación queda cerrada como destino de rutas
    $estado = $capacidadOcupada >= $capacidadTotal ? 'Cerrado por capacidad' : 'Activa';

    try {
        $id = Instalacion::crear($bd, [
            'tipo' => $tipo, 'nombre' => $nombre, 'latitud' => $latitud, 'longitud' => $longitud,
            'capacidadTotal' => $capacidadTotal, 'capacidadOcupada' => $capacidadOcupada, 'tolerancia' => $tolerancia,
            'razonSocial' => $razonSocial === '' ? null : $razonSocial, 'rut' => $rut === '' ? null : $rut,
            'estado' => $estado, 'tiposResiduo' => $tiposResiduo,
        ]);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ya existe una instalación con ese RUT.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo registrar la instalación.'], 500);
    }
    return ['id' => $id, 'estado' => $estado];
}

function instalaciones_buscar(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Instalacion::buscar($bd, $filtros);
}

// RF-INS-03: porcentaje de ocupación a partir del cual se advierte
const PORCENTAJE_ADVERTENCIA = 80;

function instalaciones_advertencia(array $instalacion): ?string
{
    $porcentaje = (float) $instalacion['capacidadOcupada'] / (float) $instalacion['capacidadTotal'] * 100;
    if ($porcentaje >= 100) {
        return 'La instalación alcanzó el 100% de su capacidad y quedó cerrada como destino de rutas.';
    }
    if ($porcentaje >= PORCENTAJE_ADVERTENCIA) {
        return sprintf('La instalación está al %d%% de su capacidad.', floor($porcentaje));
    }
    return null;
}

// la ocupación va de 0 a la capacidad total más la tolerancia aceptada
function instalaciones_validarOcupacion(array $instalacion, $valor): float
{
    $ocupacion = filter_var($valor, FILTER_VALIDATE_FLOAT);
    $maximo = (float) $instalacion['capacidadTotal'] + (float) $instalacion['tolerancia'];
    if ($ocupacion === false || $ocupacion < 0 || $ocupacion > $maximo) {
        responderJson(['success' => false, 'message' => "La capacidad ocupada debe estar entre 0 y $maximo (capacidad total más la tolerancia)."], 400);
    }
    return $ocupacion;
}

function instalaciones_deOperario(PDO $bd, int $idOperario): array
{
    $idInstalacion = usuarios_exigirOperario($bd, $idOperario);
    $instalacion = Instalacion::buscar($bd, ['id' => $idInstalacion])[0] ?? null;
    if (!$instalacion) {
        responderJson(['success' => false, 'message' => 'La instalación asignada ya no existe.'], 404);
    }
    return $instalacion;
}

// RF-INS-02, RF-INS-06: el operario consulta toda la información y la maquinaria de su instalación
function instalaciones_propia(PDO $bd, int $idOperario): array
{
    $instalacion = instalaciones_deOperario($bd, $idOperario);
    return [
        ...$instalacion,
        'advertencia' => instalaciones_advertencia($instalacion),
        'detalleMaquinaria' => Instalacion::maquinaria($bd, (int) $instalacion['id']),
    ];
}

// RF-INS-02: el operario modifica la capacidad ocupada de su instalación
function instalaciones_actualizarOcupacion(PDO $bd, int $idOperario, $valor): array
{
    $instalacion = instalaciones_deOperario($bd, $idOperario);
    $ocupacion = instalaciones_validarOcupacion($instalacion, $valor);
    try {
        Instalacion::actualizarOcupacion($bd, (int) $instalacion['id'], $ocupacion, $idOperario);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo actualizar la capacidad.'], 500);
    }
    return instalaciones_propia($bd, $idOperario);
}

// RF-INS-06: el operario modifica la cantidad de unidades de cada maquinaria de su instalación
function instalaciones_actualizarMaquinaria(PDO $bd, int $idOperario, array $cantidades): array
{
    $instalacion = instalaciones_deOperario($bd, $idOperario);
    $catalogo = array_column(Instalacion::maquinaria($bd, (int) $instalacion['id']), 'id');

    $validas = [];
    foreach ($cantidades as $idTipo => $cantidad) {
        $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
        if (!in_array((int) $idTipo, $catalogo, true)) {
            responderJson(['success' => false, 'message' => 'Hay un tipo de maquinaria que no está en el catálogo.'], 400);
        }
        if ($cantidad === false) {
            responderJson(['success' => false, 'message' => 'Las cantidades de maquinaria deben ser números enteros positivos.'], 400);
        }
        $validas[(int) $idTipo] = $cantidad;
    }

    try {
        Instalacion::actualizarMaquinaria($bd, (int) $instalacion['id'], $validas, $idOperario);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo actualizar la maquinaria.'], 500);
    }
    return Instalacion::maquinaria($bd, (int) $instalacion['id']);
}

// RF-INS-02: el cuadrillero consulta ubicación, tipos de residuo, capacidades y tolerancia
function instalaciones_consultaCuadrillero(PDO $bd, int $idCuadrillero): array
{
    usuarios_exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $campos = ['id', 'nombre', 'latitud', 'longitud', 'tiposResiduo', 'capacidadTotal', 'capacidadOcupada', 'tolerancia'];
    return array_map(fn($i) => array_intersect_key($i, array_flip($campos)), Instalacion::buscar($bd, []));
}
