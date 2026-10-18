<?php
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../modelos/Instalacion.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/pedido-tabla.php';

// RF-RUT-01: el administrador crea la ruta de recolección; los contenedores llegan en el orden de visita calculado
function crearRuta(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    $tipoResiduo = $datos['tipoResiduo'] ?? '';
    $idInstalacion = filter_var($datos['idInstalacion'] ?? null, FILTER_VALIDATE_INT);
    $matricula = strtoupper(trim($datos['matricula'] ?? ''));
    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $datos['fechaInicio'] ?? '');
    $contenedores = array_map('intval', (array) ($datos['contenedores'] ?? []));
    $dias = array_values(array_unique((array) ($datos['dias'] ?? [])));

    if (!in_array($tipoResiduo, Contenedor::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un tipo de residuo válido.'], 400);
    }

    $instalacion = $idInstalacion ? Instalacion::buscar($bd, ['id' => $idInstalacion])[0] ?? null : null;
    if (!$instalacion) {
        responderJson(['success' => false, 'message' => 'Elegí una instalación de destino.'], 400);
    }
    if ($instalacion['estado'] !== 'Activa') {
        responderJson(['success' => false, 'message' => 'La instalación de destino no está activa.'], 400);
    }
    if (!in_array($tipoResiduo, explode(', ', $instalacion['tiposResiduo'] ?? ''), true)) {
        responderJson(['success' => false, 'message' => 'La instalación de destino no recibe ese tipo de residuo.'], 400);
    }

    $estadoCamion = Camion::estado($bd, $matricula);
    if ($estadoCamion === null || $estadoCamion === 'Dado de baja') {
        responderJson(['success' => false, 'message' => 'Elegí un camión registrado.'], 400);
    }
    if (!$fecha || $fecha->format('Y-m-d\TH:i') !== $datos['fechaInicio']) {
        responderJson(['success' => false, 'message' => 'Indicá una fecha y hora de inicio válida.'], 400);
    }
    if (array_diff($dias, Ruta::DIAS)) {
        responderJson(['success' => false, 'message' => 'Hay un día de la semana que no es válido.'], 400);
    }

    $cantidad = count($contenedores);
    if (count(array_unique($contenedores)) !== $cantidad) {
        responderJson(['success' => false, 'message' => 'Hay contenedores repetidos en la ruta.'], 400);
    }
    if ($cantidad < Ruta::MIN_CONTENEDORES || $cantidad > Ruta::MAX_CONTENEDORES) {
        $mensaje = sprintf('La ruta debe tener entre %d y %d contenedores.', Ruta::MIN_CONTENEDORES, Ruta::MAX_CONTENEDORES);
        responderJson(['success' => false, 'message' => $mensaje], 400);
    }
    if (count(Ruta::contenedoresValidos($bd, $contenedores, $tipoResiduo)) !== $cantidad) {
        responderJson(['success' => false, 'message' => 'Todos los contenedores deben existir y ser del tipo de residuo de la ruta.'], 400);
    }

    try {
        $id = Ruta::crear($bd, [
            'tipoResiduo' => $tipoResiduo, 'idInstalacion' => $idInstalacion, 'matricula' => $matricula,
            'fechaInicio' => $fecha->format('Y-m-d H:i:00'), 'contenedores' => $contenedores, 'dias' => $dias,
        ], $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo crear la ruta.'], 500);
    }
    return ['id' => $id, 'codigo' => Ruta::codigo($id)];
}

// RF-RUT-02, RF-RUT-03, RF-INS-03: el administrador consulta las rutas con su estado, si se atrasaron y el estado de su destino
function listarRutas(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $permitidos = ['tipos' => Ruta::TIPOS, 'residuos' => Contenedor::TIPOS, 'estados' => Ruta::ESTADOS];
    foreach ($permitidos as $clave => $valores) {
        if (!esListaPermitida($filtros[$clave], $valores)) {
            responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
        }
    }
    return Ruta::listar($bd, validarPedidoTabla($filtros, Ruta::ORDEN_LISTADO));
}

// RF-MAP-04: todas las rutas con su recorrido, para el mapa
function listarRecorridos(PDO $bd, int $idAdmin): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Ruta::recorridos($bd);
}

// RF-RUT-03: la cuadrilla tiene 10 minutos de preparación antes de la hora de inicio
const MINUTOS_PREPARACION = 10;

// el reloj de la base es el que registra las fechas de las rutas, así que las comparaciones se hacen con él
function obtenerFechaHoraBase(PDO $bd): DateTime
{
    return new DateTime($bd->query('SELECT NOW()')->fetchColumn());
}

// estado de la ruta: en curso, finalizada (sin frecuencia) o programada, con su próximo inicio
function calcularEstadoRuta(array $ruta, DateTime $ahora): array
{
    $dias = $ruta['dias'] ? explode(', ', $ruta['dias']) : [];
    $proximo = Ruta::proximoInicio($ruta['inicioCrudo'], $ruta['finCrudo'], $dias);
    $estado = $ruta['iniciada'] ? 'En curso' : ($proximo === null ? 'Finalizada' : 'Programada');
    $atrasada = $estado === 'Programada' && $proximo < $ahora;

    unset($ruta['inicioCrudo'], $ruta['finCrudo']);
    return [
        ...$ruta,
        'estado' => $estado,
        'atrasada' => $atrasada,
        'proximoInicio' => $proximo ? $proximo->format('d/m/Y H:i') : null,
        'proximoCrudo' => $proximo,
    ];
}

// motivo por el que el cuadrillero no puede iniciar la ruta, o null si puede (RF-RUT-03, RF-INS-03)
function obtenerBloqueoInicio(array $ruta, int $idCuadrillero, DateTime $ahora): ?string
{
    if ($ruta['estado'] === 'En curso') {
        return 'La ruta ya está en curso.';
    }
    if ($ruta['estado'] === 'Finalizada') {
        return 'La ruta ya fue finalizada y no tiene frecuencia.';
    }
    if ($ruta['estadoInstalacion'] !== 'Activa') {
        return "La instalación de destino está \"{$ruta['estadoInstalacion']}\": la ruta no puede iniciarse hasta que un administrador cambie el destino.";
    }
    if ($ruta['idIncidencia'] !== null && $ruta['estadoIncidencia'] !== 'Abierta') {
        return "La incidencia #{$ruta['idIncidencia']} ya está \"{$ruta['estadoIncidencia']}\".";
    }
    if ($ruta['estadoCamion'] !== 'Disponible') {
        return "El camión {$ruta['matricula']} está \"{$ruta['estadoCamion']}\" y no puede salir.";
    }
    foreach ($ruta['cuadrilleros'] as $cuadrillero) {
        if ($cuadrillero['estaTrabajando']) {
            return "{$cuadrillero['nombre']} está trabajando en otra ruta.";
        }
    }
    $coordinador = array_values(array_filter($ruta['cuadrilleros'], fn($c) => $c['esCoordinador']))[0] ?? null;
    if (!$coordinador || $coordinador['id'] !== $idCuadrillero) {
        return 'Solo el coordinador de la cuadrilla puede iniciar la ruta.';
    }
    $desde = (clone $ruta['proximoCrudo'])->modify('-' . MINUTOS_PREPARACION . ' minutes');
    if ($ahora < $desde) {
        return 'La ruta se puede iniciar desde las ' . $desde->format('H:i') . ' del ' . $desde->format('d/m/Y') . ' (10 minutos antes del inicio).';
    }
    return null;
}

// RF-RUT-04: el coordinador deja disponible el camión cuando la ruta terminó y este quedó "no disponible"
function puedeLiberarCamion(array $ruta, int $idCuadrillero): bool
{
    $esCoordinador = (bool) array_filter($ruta['cuadrilleros'], fn($c) => $c['esCoordinador'] && $c['id'] === $idCuadrillero);
    return $esCoordinador && !$ruta['iniciada'] && $ruta['ultimaFinalizacion'] !== null
        && $ruta['estadoCamion'] === 'No disponible' && $ruta['rutaUltimaCamion'] === $ruta['id'];
}

function obtenerRutasCuadrillero(PDO $bd, int $idCuadrillero, ?int $idRuta = null): array
{
    $ahora = obtenerFechaHoraBase($bd);
    return array_map(function ($ruta) use ($idCuadrillero, $ahora) {
        $ruta = calcularEstadoRuta($ruta, $ahora);
        $ruta['bloqueoInicio'] = obtenerBloqueoInicio($ruta, $idCuadrillero, $ahora);
        $ruta['puedeLiberarCamion'] = puedeLiberarCamion($ruta, $idCuadrillero);
        $ruta['esCoordinador'] = (bool) array_filter($ruta['cuadrilleros'], fn($c) => $c['esCoordinador'] && $c['id'] === $idCuadrillero);
        return $ruta;
    }, Ruta::deCuadrillero($bd, $idCuadrillero, $idRuta));
}

// RF-RUT-02, RF-RUT-03, RF-MAP-04: el cuadrillero consulta todas sus rutas con sus datos necesarios y opcionales
function listarRutasCuadrillero(PDO $bd, int $idCuadrillero): array
{
    usuarios_exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return array_map(function ($ruta) {
        unset($ruta['proximoCrudo']);
        return $ruta;
    }, obtenerRutasCuadrillero($bd, $idCuadrillero));
}

// RF-RUT-03: el coordinador inicia la ruta desde su perfil
function iniciarRuta(PDO $bd, int $idCuadrillero, int $idRuta): void
{
    usuarios_exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $ruta = obtenerRutasCuadrillero($bd, $idCuadrillero, $idRuta)[0] ?? null;
    if (!$ruta) {
        responderJson(['success' => false, 'message' => 'No tenés asignada esa ruta.'], 404);
    }
    if ($ruta['bloqueoInicio'] !== null) {
        responderJson(['success' => false, 'message' => $ruta['bloqueoInicio']], 409);
    }

    try {
        $iniciada = Ruta::iniciar($bd, $ruta, $idCuadrillero);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo iniciar la ruta.'], 500);
    }
    if (!$iniciada) {
        responderJson(['success' => false, 'message' => 'La ruta ya está en curso.'], 409);
    }
}

// RF-RUT-04: el coordinador cambia el estado del camión a "disponible" al dejar de usarlo
function liberarCamion(PDO $bd, int $idCuadrillero, int $idRuta): void
{
    usuarios_exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $ruta = obtenerRutasCuadrillero($bd, $idCuadrillero, $idRuta)[0] ?? null;
    if (!$ruta || !$ruta['puedeLiberarCamion'] || !Camion::liberar($bd, $ruta['matricula'], $idCuadrillero)) {
        responderJson(['success' => false, 'message' => 'Solo el coordinador puede liberar el camión de una ruta finalizada.'], 409);
    }
}

// RF-RUT-02, RF-RUT-04: el operario consulta los datos necesarios de las rutas con destino a su instalación y si están iniciadas
function listarRutasOperario(PDO $bd, int $idOperario): array
{
    $idInstalacion = usuarios_exigirOperario($bd, $idOperario);
    $ahora = obtenerFechaHoraBase($bd);
    return array_map(function ($ruta) use ($ahora) {
        $ruta = calcularEstadoRuta($ruta, $ahora);
        unset($ruta['proximoCrudo'], $ruta['rutaUltimaCamion']);
        return $ruta;
    }, Ruta::deInstalacion($bd, $idInstalacion));
}

// RF-INS-04: el operario finaliza la ruta del camión recibido y registra la nueva capacidad de su instalación
function finalizarRuta(PDO $bd, int $idOperario, array $datos): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    $idRuta = (int) ($datos['idRuta'] ?? 0);
    $ruta = Ruta::deInstalacion($bd, (int) $instalacion['id'], $idRuta)[0] ?? null;
    if (!$ruta) {
        responderJson(['success' => false, 'message' => 'Esa ruta no tiene como destino tu instalación.'], 404);
    }
    if (!$ruta['iniciada']) {
        responderJson(['success' => false, 'message' => 'Solo se puede finalizar una ruta que esté en curso.'], 409);
    }
    $ocupacion = validarOcupacion($instalacion, $datos['capacidadOcupada'] ?? null);

    try {
        $finalizada = Ruta::finalizar($bd, $ruta, $idOperario, $ocupacion);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo finalizar la ruta.'], 500);
    }
    if (!$finalizada) {
        responderJson(['success' => false, 'message' => 'La ruta ya fue finalizada.'], 409);
    }
    return consultarInstalacionPropia($bd, $idOperario);
}
