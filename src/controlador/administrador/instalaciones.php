<?php
require_once __DIR__ . '/../modelos/Instalacion.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/pedido-tabla.php';
require_once __DIR__ . '/../core/ubicacion.php';

// RF-INS-01, RF-INS-02: datos que piden el alta y la modificación: nombre, capacidad total, tolerancia y los opcionales, con el RUT según la DGI
function validarDatosInstalacion(array $datos): array
{
    $nombre = trim($datos['nombre'] ?? '');
    $capacidadTotal = filter_var($datos['capacidadTotal'] ?? null, FILTER_VALIDATE_FLOAT);
    $tolerancia = filter_var($datos['tolerancia'] ?? null, FILTER_VALIDATE_FLOAT);
    $razonSocial = trim($datos['razonSocial'] ?? '');
    $rut = preg_replace('/\D/', '', $datos['rut'] ?? '');

    if ($nombre === '' || mb_strlen($nombre) > 100) {
        responderJson(['success' => false, 'message' => 'Indicá un nombre de hasta 100 caracteres.'], 400);
    }
    if ($capacidadTotal === false || $capacidadTotal <= 0) {
        responderJson(['success' => false, 'message' => 'La capacidad total debe ser un número mayor a 0.'], 400);
    }
    if ($tolerancia === false || $tolerancia < 0) {
        responderJson(['success' => false, 'message' => 'La tolerancia de capacidad debe ser un número positivo.'], 400);
    }
    if (mb_strlen($razonSocial) > 150) {
        responderJson(['success' => false, 'message' => 'La razón social puede tener hasta 150 caracteres.'], 400);
    }
    if ($rut !== '' && !esRutValido($rut)) {
        responderJson(['success' => false, 'message' => 'El RUT no es válido según la nomenclatura de la DGI (12 dígitos).'], 400);
    }
    return [
        'nombre' => $nombre, 'capacidadTotal' => $capacidadTotal, 'tolerancia' => $tolerancia,
        'razonSocial' => $razonSocial === '' ? null : $razonSocial, 'rut' => $rut === '' ? null : $rut,
    ];
}

// RF-INS-01: solo el administrador registra vertederos y centros de acopio
function crearInstalacion(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    $tipo = $datos['tipo'] ?? '';
    $latitud = filter_var($datos['latitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitud = filter_var($datos['longitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacidadOcupada = filter_var($datos['capacidadOcupada'] ?? null, FILTER_VALIDATE_FLOAT);
    $tiposResiduo = array_values(array_unique((array) ($datos['tiposResiduo'] ?? [])));

    if (!in_array($tipo, Instalacion::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí si es un vertedero o un centro de acopio.'], 400);
    }
    $comunes = validarDatosInstalacion($datos);
    if (!esUbicacionEnMontevideo($latitud, $longitud)) {
        responderJson(['success' => false, 'message' => 'La ubicación tiene que estar dentro de Montevideo.'], 400);
    }
    if ($capacidadOcupada === false || $capacidadOcupada < 0 || $capacidadOcupada > $comunes['capacidadTotal']) {
        responderJson(['success' => false, 'message' => 'La capacidad ocupada debe estar entre 0 y la capacidad total.'], 400);
    }
    if (!$tiposResiduo || array_diff($tiposResiduo, Instalacion::TIPOS_RESIDUO)) {
        responderJson(['success' => false, 'message' => 'Elegí al menos un tipo de residuo válido.'], 400);
    }

    // RF-INS-03: al llegar al 100% de ocupación queda cerrada como destino de rutas
    $estado = $capacidadOcupada >= $comunes['capacidadTotal'] ? 'Cerrado por capacidad' : 'Activa';

    try {
        $id = Instalacion::crear($bd, [
            'tipo' => $tipo, 'latitud' => $latitud, 'longitud' => $longitud, 'capacidadOcupada' => $capacidadOcupada,
            'estado' => $estado, 'tiposResiduo' => $tiposResiduo,
        ] + $comunes);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ya existe una instalación con ese RUT.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo registrar la instalación.'], 500);
    }
    return ['id' => $id, 'estado' => $estado];
}

// RF-INS-02, RF-INS-06: todos los datos de una instalación, con su ocupación y su maquinaria
function obtenerDetalleInstalacion(PDO $bd, int $idAdmin, int $idInstalacion): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $detalle = Instalacion::detalle($bd, $idInstalacion);
    if (!$detalle) {
        responderJson(['success' => false, 'message' => 'Instalación no encontrada.'], 404);
    }
    return [
        ...$detalle, ...calcularOcupacion($detalle),
        'advertencia' => obtenerAdvertenciaCapacidad($detalle), 'maquinaria' => Instalacion::maquinaria($bd, $idInstalacion),
    ];
}

// RF-INS-06: cantidades enteras de 0 en adelante y solo de tipos del catálogo
function validarMaquinariaInstalacion(PDO $bd, int $idInstalacion, array $cantidades): array
{
    $catalogo = array_column(Instalacion::maquinaria($bd, $idInstalacion), 'id');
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
    return $validas;
}

// RF-INS-02: el administrador modifica el nombre, las capacidades, la tolerancia, los datos opcionales, el estado y la maquinaria;
// el tipo, la ubicación y los tipos de residuo no cambian
function modificarInstalacion(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $idInstalacion = (int) ($datos['idInstalacion'] ?? 0);
    $actual = Instalacion::detalle($bd, $idInstalacion);
    if (!$actual) {
        responderJson(['success' => false, 'message' => 'Instalación no encontrada.'], 404);
    }
    // una organización no cambia su RUT ni su razón social: se pueden cargar si faltaban, pero no reemplazar
    $datos['rut'] = $actual['rut'] ?? ($datos['rut'] ?? '');
    $datos['razonSocial'] = $actual['razonSocial'] ?? ($datos['razonSocial'] ?? '');
    $comunes = validarDatosInstalacion($datos);
    $capacidadOcupada = validarOcupacion($comunes, $datos['capacidadOcupada'] ?? null);
    $estadoElegido = $datos['estado'] ?? '';
    if (!in_array($estadoElegido, Instalacion::ESTADOS_MODIFICABLES, true)) {
        responderJson(['success' => false, 'message' => 'Elegí si la instalación está activa o fuera de servicio.'], 400);
    }
    $maquinaria = validarMaquinariaInstalacion($bd, $idInstalacion, (array) ($datos['maquinaria'] ?? []));

    // RF-INS-03: en servicio, el estado sale de la ocupación: al 100% queda cerrada como destino de rutas
    $estado = $estadoElegido === 'Fuera de servicio' ? $estadoElegido : ($capacidadOcupada >= $comunes['capacidadTotal'] ? 'Cerrado por capacidad' : 'Activa');

    try {
        Instalacion::modificar($bd, $idInstalacion, ['capacidadOcupada' => $capacidadOcupada, 'estado' => $estado] + $comunes, $idAdmin);
        // la maquinaria se guarda en su propia transacción, con las cantidades ya validadas
        Instalacion::actualizarMaquinaria($bd, $idInstalacion, $maquinaria, $idAdmin);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ya existe una instalación con ese RUT.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo modificar la instalación.'], 500);
    }
    return ['estado' => $estado];
}

// RF-INS-02, RF-INS-03: el administrador consulta las instalaciones de a tramos, con su porcentaje de ocupación y si llegaron al aviso o al 100%
function listarInstalaciones(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $permitidos = ['tipos' => Instalacion::TIPOS, 'estados' => Instalacion::ESTADOS, 'residuos' => Instalacion::TIPOS_RESIDUO];
    foreach ($permitidos as $clave => $valores) {
        if (!esListaPermitida($filtros[$clave], $valores)) {
            responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
        }
    }
    return array_map(fn($i) => [...$i, ...calcularOcupacion($i)], Instalacion::listar($bd, validarPedidoTabla($filtros, Instalacion::ORDEN_LISTADO)));
}

// RF-INS-03: porcentaje de ocupación y si llegó al aviso o al 100%
function calcularOcupacion(array $instalacion): array
{
    $porcentaje = (int) floor((float) $instalacion['capacidadOcupada'] / (float) $instalacion['capacidadTotal'] * 100);
    $nivel = $porcentaje >= 100 ? 'llena' : ($porcentaje >= PORCENTAJE_ADVERTENCIA ? 'advertencia' : 'estable');
    return ['porcentaje' => $porcentaje, 'nivelCapacidad' => $nivel];
}

function buscarInstalaciones(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Instalacion::buscar($bd, $filtros);
}

// RF-INS-03: porcentaje de ocupación a partir del cual se advierte
const PORCENTAJE_ADVERTENCIA = 80;

function obtenerAdvertenciaCapacidad(array $instalacion): ?string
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
function validarOcupacion(array $instalacion, $valor): float
{
    $ocupacion = filter_var($valor, FILTER_VALIDATE_FLOAT);
    $maximo = (float) $instalacion['capacidadTotal'] + (float) $instalacion['tolerancia'];
    if ($ocupacion === false || $ocupacion < 0 || $ocupacion > $maximo) {
        responderJson(['success' => false, 'message' => "La capacidad ocupada debe estar entre 0 y $maximo (capacidad total más la tolerancia)."], 400);
    }
    return $ocupacion;
}

function obtenerInstalacionOperario(PDO $bd, int $idOperario): array
{
    $idInstalacion = usuarios_exigirOperario($bd, $idOperario);
    $instalacion = Instalacion::buscar($bd, ['id' => $idInstalacion])[0] ?? null;
    if (!$instalacion) {
        responderJson(['success' => false, 'message' => 'La instalación asignada ya no existe.'], 404);
    }
    return $instalacion;
}

// RF-INS-02, RF-INS-06: el operario consulta toda la información y la maquinaria de su instalación
function consultarInstalacionPropia(PDO $bd, int $idOperario): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    return [
        ...$instalacion,
        'advertencia' => obtenerAdvertenciaCapacidad($instalacion),
        'detalleMaquinaria' => Instalacion::maquinaria($bd, (int) $instalacion['id']),
    ];
}

// RF-INS-02: el operario modifica la capacidad ocupada de su instalación
function actualizarOcupacion(PDO $bd, int $idOperario, $valor): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    $ocupacion = validarOcupacion($instalacion, $valor);
    try {
        Instalacion::actualizarOcupacion($bd, (int) $instalacion['id'], $ocupacion, $idOperario);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo actualizar la capacidad.'], 500);
    }
    return consultarInstalacionPropia($bd, $idOperario);
}

// RF-INS-06: el operario modifica la cantidad de unidades de cada maquinaria de su instalación
function actualizarMaquinaria(PDO $bd, int $idOperario, array $cantidades): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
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

const CAMPOS_CUADRILLERO = ['id', 'nombre', 'latitud', 'longitud', 'tiposResiduo', 'capacidadTotal', 'capacidadOcupada', 'tolerancia'];

// RF-INS-02: el cuadrillero consulta ubicación, tipos de residuo, capacidades y tolerancia
function listarInstalacionesCuadrillero(PDO $bd, int $idCuadrillero): array
{
    usuarios_exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return array_map(fn($i) => array_intersect_key($i, array_flip(CAMPOS_CUADRILLERO)), Instalacion::buscar($bd, []));
}
