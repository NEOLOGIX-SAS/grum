<?php
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../modelos/Instalacion.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/pedido-tabla.php';

// RF-RUT-01: tipo, primera salida y días de la ruta; la recolección con frecuencia sale el próximo día marcado a su hora, como un despertador,
// y la recolección sin días y la resolución salen en la fecha elegida; $ruta es la que se modifica, que conserva su inicio si el horario no cambia
function obtenerHorarioRuta(PDO $bd, array $datos, ?array $ruta): array
{
    $error = fn(string $mensaje) => responderJson(['success' => false, 'message' => $mensaje], 400);

    // RF-RUT-02: en la modificación, el tipo no cambia
    $tipo = $ruta['tipo'] ?? ($datos['tipo'] ?? '');
    if (!in_array($tipo, Ruta::TIPOS, true)) {
        $error('Elegí un tipo de ruta válido.');
    }
    $dias = (array) ($datos['dias'] ?? []);
    if (!esListaPermitida($dias, Ruta::DIAS)) {
        $error('Hay un día de la semana que no es válido.');
    }
    // en el orden de la semana, como los guarda la base
    $dias = array_values(array_intersect(Ruta::DIAS, $dias));
    // la frecuencia es de recolección; la ruta de resolución se hace una sola vez
    if ($dias && $tipo !== 'Recolección') {
        $error('La ruta de resolución se hace una sola vez: no lleva frecuencia.');
    }
    // sin días, una ruta que ya salió quedaría finalizada en el momento, porque ya tiene una finalización y no se repite
    if ($tipo === 'Recolección' && !$dias && ($ruta['finCrudo'] ?? null)) {
        $error('La ruta ya salió al menos una vez, así que mantiene al menos un día de frecuencia. Para que salga una sola vez, creá una ruta nueva.');
    }
    $hora = (string) ($datos['hora'] ?? '');
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
        $error('Indicá la hora de inicio.');
    }
    $fecha = (string) ($datos['fecha'] ?? '');

    if ($ruta && $hora === substr($ruta['inicioFormulario'], 11) && $dias === ($ruta['dias'] ? explode(', ', $ruta['dias']) : [])
        && ($dias || $fecha === substr($ruta['inicioFormulario'], 0, 10))) {
        $inicio = new DateTime(str_replace('T', ' ', $ruta['inicioFormulario']));
    } elseif ($dias) {
        // una ruta que ya salió vuelve a salir desde el día siguiente a su última finalización: la recolección ocupa el día entero
        $desde = obtenerFechaHoraBase($bd);
        if ($ruta['finCrudo'] ?? null) {
            $desde = max($desde, (new DateTime($ruta['finCrudo']))->setTime(23, 59, 59));
        }
        $inicio = Ruta::primerInicio($desde, $hora, $dias);
    } else {
        $inicio = DateTime::createFromFormat('!Y-m-d H:i', "$fecha $hora");
        if (!$inicio || $inicio->format('Y-m-d') !== $fecha) {
            $error('Indicá la fecha de inicio.');
        }
        if ($inicio <= obtenerFechaHoraBase($bd)) {
            $error('La fecha y hora de inicio tiene que ser posterior a este momento.');
        }
    }
    return ['tipo' => $tipo, 'inicio' => $inicio, 'dias' => $dias];
}

// RF-RUT-01, RF-RUT-03, CU-07, CU-08: datos del alta o de la modificación de una ruta; $ruta es la que se modifica, con su detalle
function validarDatosRuta(PDO $bd, array $datos, ?array $ruta): array
{
    $idRuta = $ruta['id'] ?? 0;
    $error = fn(string $mensaje) => responderJson(['success' => false, 'message' => $mensaje], 400);

    $horario = obtenerHorarioRuta($bd, $datos, $ruta);
    $tipo = $horario['tipo'];

    $idIncidencia = null;
    $contenedores = [];
    if ($tipo === 'Recolección') {
        // RF-RUT-02: en la modificación, el residuo no cambia
        $tipoResiduo = $ruta['tipoResiduo'] ?? ($datos['tipoResiduo'] ?? '');
        if (!in_array($tipoResiduo, Contenedor::TIPOS, true)) {
            $error('Elegí un tipo de residuo válido.');
        }
        // los contenedores llegan en orden de visita
        $contenedores = array_map('intval', (array) ($datos['contenedores'] ?? []));
        $cantidad = count($contenedores);
        if (count(array_unique($contenedores)) !== $cantidad) {
            $error('Hay contenedores repetidos en la ruta.');
        }
        if ($cantidad < Ruta::MIN_CONTENEDORES || $cantidad > Ruta::MAX_CONTENEDORES) {
            $error(sprintf('La ruta debe tener entre %d y %d contenedores (tiene %d).', Ruta::MIN_CONTENEDORES, Ruta::MAX_CONTENEDORES, $cantidad));
        }
        $invalidos = array_diff($contenedores, Ruta::contenedoresValidos($bd, $contenedores, $tipoResiduo));
        if ($invalidos) {
            $lista = implode(', ', array_map(fn($id) => "#$id", $invalidos));
            $error(count($invalidos) === 1
                ? "El contenedor $lista no está funcional en la calle o no es de residuo $tipoResiduo: quitalo de la ruta."
                : "Los contenedores $lista no están funcionales en la calle o no son de residuo $tipoResiduo: quitalos de la ruta.");
        }
    } else {
        // RF-INC-03: la ruta de resolución tiene una única incidencia, y su residuo es el del contenedor denunciado
        $idIncidencia = (int) ($datos['idIncidencia'] ?? 0);
        $incidencia = array_values(array_filter(Ruta::incidenciasElegibles($bd, $idRuta), fn($i) => $i['id'] === $idIncidencia))[0] ?? null;
        if (!$incidencia || $incidencia['estado'] !== 'Abierta') {
            $error('Elegí una incidencia abierta que no tenga otra ruta de resolución.');
        }
        if ($ruta && $idIncidencia !== $ruta['idIncidencia']) {
            // CU-07 5a, 5c' y 5d': la incidencia se cambia solo antes de la hora de inicio y por otra del mismo residuo
            if (!$ruta['antesDelInicio']) {
                $error('La ruta ya pasó su hora de inicio: la incidencia no se puede cambiar.');
            }
            if ($incidencia['tipoResiduo'] !== $ruta['tipoResiduo']) {
                $error("La incidencia #$idIncidencia es de residuo {$incidencia['tipoResiduo']}: para resolverla hay que crear otra ruta de resolución.");
            }
        }
        $tipoResiduo = $incidencia['tipoResiduo'];
    }

    // CU-08 7c: el destino tiene que estar activo y recibir el residuo de la ruta
    $idInstalacion = (int) ($datos['idInstalacion'] ?? 0);
    $instalacion = $idInstalacion ? Instalacion::buscar($bd, ['id' => $idInstalacion])[0] ?? null : null;
    if (!$instalacion || $instalacion['estado'] !== 'Activa') {
        $error('Elegí una instalación de destino activa.');
    }
    if (!in_array($tipoResiduo, explode(', ', $instalacion['tiposResiduo'] ?? ''), true)) {
        $error("La instalación de destino no recibe residuo $tipoResiduo.");
    }

    // CU-08 7d
    $matricula = strtoupper(trim((string) ($datos['matricula'] ?? '')));
    if (!in_array($matricula, array_column(Ruta::camionesElegibles($bd, $horario, $idRuta), 'matricula'), true)) {
        $error('El camión ya tiene otra ruta en ese horario o está dado de baja: elegí otro.');
    }

    // RF-RUT-01, RF-RUT-03, CU-08 7b y 7e
    $cuadrilla = array_values(array_unique(array_map('intval', (array) ($datos['cuadrilla'] ?? []))));
    if (count($cuadrilla) < Ruta::MIN_CUADRILLEROS || count($cuadrilla) > Ruta::MAX_CUADRILLEROS) {
        $error(sprintf('La cuadrilla tiene que tener entre %d y %d cuadrilleros.', Ruta::MIN_CUADRILLEROS, Ruta::MAX_CUADRILLEROS));
    }
    $coordinador = (int) ($datos['coordinador'] ?? 0);
    if (!in_array($coordinador, $cuadrilla, true)) {
        $error('Elegí al coordinador entre los cuadrilleros de la ruta.');
    }
    $ocupados = array_diff($cuadrilla, array_column(Ruta::cuadrillerosElegibles($bd, $horario, $idRuta), 'id'));
    if ($ocupados) {
        $nombres = implode(', ', array_map(fn($id) => Usuario::porId($bd, $id)['nombre'] ?? "#$id", $ocupados));
        $error(count($ocupados) === 1
            ? "$nombres no está disponible (otra ruta en ese horario, cuenta suspendida o carné vencido)."
            : "$nombres no están disponibles (otra ruta en ese horario, cuenta suspendida o carné vencido).");
    }

    return [
        'tipo' => $tipo, 'tipoResiduo' => $tipoResiduo, 'fechaInicio' => $horario['inicio']->format('Y-m-d H:i:00'), 'dias' => $horario['dias'],
        'idInstalacion' => $idInstalacion, 'matricula' => $matricula, 'cuadrilla' => $cuadrilla, 'coordinador' => $coordinador,
        'contenedores' => $contenedores, 'idIncidencia' => $idIncidencia,
    ];
}

// RF-RUT-01: el administrador crea la ruta de recolección o de resolución de una incidencia
function crearRuta(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $ruta = validarDatosRuta($bd, $datos, null);
    try {
        $id = Ruta::crear($bd, $ruta, $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo crear la ruta.'], 500);
    }
    return ['id' => $id, 'codigo' => Ruta::codigo($id)];
}

// RF-RUT-02: el administrador modifica una ruta programada: sin iniciar, o finalizada pero con frecuencia
function modificarRuta(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $actual = Ruta::detalle($bd, (int) ($datos['idRuta'] ?? 0));
    if (!$actual) {
        responderJson(['success' => false, 'message' => 'Ruta no encontrada.'], 404);
    }
    if ($actual['estado'] !== 'Programada') {
        responderJson(['success' => false, 'message' => 'Solo se modifica una ruta programada: sin iniciar, o finalizada pero con frecuencia.'], 409);
    }
    $ruta = validarDatosRuta($bd, $datos, $actual);
    try {
        $modificada = Ruta::modificar($bd, $actual['id'], $ruta, $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo modificar la ruta.'], 500);
    }
    if (!$modificada) {
        responderJson(['success' => false, 'message' => 'La ruta se inició o se canceló mientras se guardaban los cambios.'], 409);
    }
    return ['id' => $actual['id'], 'codigo' => $actual['codigo']];
}

// RF-RUT-02: el administrador cancela una ruta programada: sin iniciar, o finalizada pero con frecuencia
function cancelarRuta(PDO $bd, int $idAdmin, int $idRuta): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    try {
        $cancelada = Ruta::cancelar($bd, $idRuta, $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo cancelar la ruta.'], 500);
    }
    if (!$cancelada) {
        responderJson(['success' => false, 'message' => 'Solo se cancela una ruta programada: sin iniciar, o finalizada pero con frecuencia.'], 409);
    }
}

// RF-RUT-01, RF-RUT-02: los contenedores del residuo de la ruta que se pueden elegir como paradas en el mapa del formulario
function obtenerOpcionesRuta(PDO $bd, int $idAdmin, string $tipoResiduo, int $idRuta): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!in_array($tipoResiduo, Contenedor::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un tipo de residuo válido.'], 400);
    }
    return ['contenedores' => Ruta::contenedoresElegibles($bd, $tipoResiduo, $idRuta)];
}

// CU-08 7d: los camiones libres en el horario de la ruta ($datos), para la tabla del formulario; con el ID de una ruta, se descuenta ella misma
function listarCamionesRuta(PDO $bd, int $idAdmin, array $filtros, array $datos, int $idRuta): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $horario = obtenerHorarioRuta($bd, $datos, $idRuta ? Ruta::detalle($bd, $idRuta) : null);
    return Ruta::listarCamiones($bd, validarPedidoTabla($filtros, Ruta::ORDEN_CAMIONES), $horario, $idRuta);
}

// RF-RUT-03, CU-08 7e: los cuadrilleros libres en el horario de la ruta ($datos), buscados en la base para la tabla del formulario
function listarCuadrillerosRuta(PDO $bd, int $idAdmin, array $filtros, array $datos, int $idRuta): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $horario = obtenerHorarioRuta($bd, $datos, $idRuta ? Ruta::detalle($bd, $idRuta) : null);
    return Ruta::listarCuadrilleros($bd, validarPedidoTabla($filtros, Ruta::ORDEN_CUADRILLEROS), $horario, $idRuta);
}

// RF-INC-03: las incidencias que puede resolver la ruta, buscadas en la base para la tabla del formulario
function listarIncidenciasRuta(PDO $bd, int $idAdmin, array $filtros, int $idRuta): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Ruta::listarIncidencias($bd, validarPedidoTabla($filtros, Ruta::ORDEN_INCIDENCIAS), $idRuta);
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

// RF-RUT-02: el administrador consulta todos los datos de una ruta
function obtenerDetalleRuta(PDO $bd, int $idAdmin, int $idRuta): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $ruta = Ruta::detalle($bd, $idRuta);
    if (!$ruta) {
        responderJson(['success' => false, 'message' => 'Ruta no encontrada.'], 404);
    }
    return $ruta;
}

// RF-MAP-04: las rutas programadas o en curso con su recorrido, para el mapa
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

// estado de la ruta: cancelada, en curso, finalizada (sin frecuencia) o programada, con su próximo inicio; la cancelada no tiene
function calcularEstadoRuta(array $ruta, DateTime $ahora): array
{
    $dias = $ruta['dias'] ? explode(', ', $ruta['dias']) : [];
    $proximo = $ruta['cancelada'] ? null : Ruta::proximoInicio($ruta['inicioCrudo'], $ruta['finCrudo'], $dias);
    $estado = $ruta['cancelada'] ? 'Cancelada' : ($ruta['iniciada'] ? 'En curso' : ($proximo === null ? 'Finalizada' : 'Programada'));
    $atrasada = $estado === 'Programada' && $proximo < $ahora;

    unset($ruta['inicioCrudo'], $ruta['finCrudo'], $ruta['cancelada']);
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
    if ($ruta['estado'] === 'Cancelada') {
        return 'La ruta fue cancelada.';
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
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return array_map(function ($ruta) {
        unset($ruta['proximoCrudo']);
        return $ruta;
    }, obtenerRutasCuadrillero($bd, $idCuadrillero));
}

// RF-RUT-03: el coordinador inicia la ruta desde su perfil
function iniciarRuta(PDO $bd, int $idCuadrillero, int $idRuta): void
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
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

// RF-RUT-04: el coordinador cambia el estado del camión a "disponible" al dejar de usarlo; $resuelta dice si se resolvió la incidencia que sigue en curso
function liberarCamion(PDO $bd, int $idCuadrillero, int $idRuta, mixed $resuelta): void
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $ruta = obtenerRutasCuadrillero($bd, $idCuadrillero, $idRuta)[0] ?? null;
    $mensaje = 'Solo el coordinador puede liberar el camión de una ruta finalizada.';
    if (!$ruta || !$ruta['puedeLiberarCamion']) {
        responderJson(['success' => false, 'message' => $mensaje], 409);
    }
    // RF-INC-02: la incidencia que nadie marcó como resuelta durante la ruta no queda en curso sin ruta: el coordinador indica si se resolvió
    $pendiente = $ruta['estadoIncidencia'] === 'En curso';
    if ($pendiente && !is_bool($resuelta)) {
        responderJson(['success' => false, 'message' => "Indicá si se resolvió la incidencia #{$ruta['idIncidencia']} antes de liberar el camión."], 400);
    }
    try {
        $liberado = Ruta::liberarCamion($bd, $ruta, $idCuadrillero, $pendiente ? $resuelta : null);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo liberar el camión.'], 500);
    }
    if (!$liberado) {
        responderJson(['success' => false, 'message' => $mensaje], 409);
    }
}

// RF-RUT-02, RF-RUT-04: el operario consulta los datos necesarios de las rutas con destino a su instalación y si están iniciadas
function listarRutasOperario(PDO $bd, int $idOperario): array
{
    $idInstalacion = exigirOperario($bd, $idOperario);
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
