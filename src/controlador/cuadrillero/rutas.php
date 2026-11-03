<?php
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/estado-ruta.php';

// RF-RUT-03: la cuadrilla tiene 10 minutos de preparación antes de la hora de inicio
const MINUTOS_PREPARACION = 10;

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

// las tablas y los avisos no necesitan las paradas ni toda la cuadrilla: alcanza con el nombre del coordinador
function resumirRutaCuadrillero(array $r): array
{
    return [
        'id' => $r['id'], 'codigo' => $r['codigo'], 'tipo' => $r['tipo'], 'tipoResiduo' => $r['tipoResiduo'],
        'estado' => $r['estado'], 'atrasada' => $r['atrasada'], 'proximoInicio' => $r['proximoInicio'], 'dias' => $r['dias'],
        'matricula' => $r['matricula'], 'instalacion' => $r['instalacion'], 'estadoInstalacion' => $r['estadoInstalacion'],
        'esCoordinador' => $r['esCoordinador'],
        'coordinador' => array_values(array_filter($r['cuadrilleros'], fn($c) => $c['esCoordinador']))[0]['nombre'] ?? null,
    ];
}

// RF-RUT-02, RF-RUT-03: el cuadrillero consulta todas sus rutas, incluidas las que tienen frecuencia y las canceladas; las paradas están en el detalle
function listarRutasCuadrillero(PDO $bd, int $idCuadrillero): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return array_map('resumirRutaCuadrillero', obtenerRutasCuadrillero($bd, $idCuadrillero));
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

// RF-RUT-03, RF-RUT-04, RF-INS-03: resumen del cuadrillero. Las rutas de hoy son la que está en curso y las programadas que salen hoy o que
// ya tendrían que haber salido; los avisos son los camiones que el coordinador tiene que liberar y las rutas con el destino no activo
function obtenerDashboardCuadrillero(PDO $bd, int $idCuadrillero): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $rutas = obtenerRutasCuadrillero($bd, $idCuadrillero);
    $hoy = Usuario::hoy($bd);
    $activas = array_filter($rutas, fn($r) => in_array($r['estado'], ['Programada', 'En curso'], true));
    $deHoy = array_filter($activas, fn($r) => $r['estado'] === 'En curso' || $r['proximoCrudo']->format('Y-m-d') <= $hoy);
    $enCurso = array_values(array_filter($activas, fn($r) => $r['estado'] === 'En curso'))[0] ?? null;
    $porLiberar = array_filter($rutas, fn($r) => $r['puedeLiberarCamion']);
    $destinoNoActivo = array_filter($activas, fn($r) => $r['estado'] === 'Programada' && $r['estadoInstalacion'] !== 'Activa');

    return [
        'rutasHoy' => array_map('resumirRutaCuadrillero', array_values($deHoy)),
        'rutaEnCurso' => $enCurso['codigo'] ?? null,
        'rutasActivas' => count($activas),
        // RF-RUT-03: las incidencias de sus rutas de resolución programadas o en curso que todavía no se resolvieron
        'incidenciasPorResolver' => count(array_filter($activas, fn($r) => in_array($r['estadoIncidencia'], ['Abierta', 'En curso'], true))),
        'avisos' => [
            'camionesPorLiberar' => array_map('resumirRutaCuadrillero', array_values($porLiberar)),
            'destinosNoActivos' => array_map('resumirRutaCuadrillero', array_values($destinoNoActivo)),
        ],
    ];
}

// RF-RUT-02: el cuadrillero consulta los datos necesarios y opcionales de la ruta, más su estado, que necesita para iniciarla; quedan afuera
// los datos que registra el sistema (creación, finalización, modificación y cancelación)
const CAMPOS_DETALLE_CUADRILLERO = [
    'id', 'codigo', 'tipo', 'tipoResiduo', 'estado', 'atrasada', 'fechaInicio', 'proximoInicio', 'dias', 'matricula', 'estadoCamion',
    'instalacion', 'tipoInstalacion', 'estadoInstalacion', 'latitud', 'longitud', 'residuosDestino',
    'idIncidencia', 'motivoIncidencia', 'estadoIncidencia', 'descripcionIncidencia', 'cuadrilla', 'paradas',
];

// RF-RUT-02, RF-RUT-03, RF-MAP-04: una ruta asignada al cuadrillero, con lo que puede hacer en ella; RF-CON-02: de cada parada ve el ID,
// la ubicación, la última recogida y, con la ruta en curso, la hora en que se recogió en esta salida y el orden de la parada actual
function obtenerDetalleRutaCuadrillero(PDO $bd, int $idCuadrillero, int $idRuta): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $asignada = obtenerRutasCuadrillero($bd, $idCuadrillero, $idRuta)[0] ?? null;
    $ruta = $asignada ? Ruta::detalle($bd, $idRuta) : null;
    if (!$ruta) {
        responderJson(['success' => false, 'message' => 'No tenés asignada esa ruta.'], 404);
    }
    $recogidas = Ruta::recogidasSalida($bd, $idRuta);
    return [
        ...array_intersect_key($ruta, array_flip(CAMPOS_DETALLE_CUADRILLERO)),
        'paradas' => array_map(fn($p) => [...array_diff_key($p, ['estado' => true]), 'recogida' => $recogidas[$p['id']] ?? null], $ruta['paradas']),
        'paradaActual' => $asignada['paradaActual'],
        'esCoordinador' => $asignada['esCoordinador'],
        'bloqueoInicio' => $asignada['bloqueoInicio'],
        'puedeLiberarCamion' => $asignada['puedeLiberarCamion'],
    ];
}

// CU-09 paso 6: la ruta en curso del cuadrillero y el orden de una de sus paradas; responde 409 si el contenedor no es una parada de esa ruta
function obtenerParadaEnCurso(PDO $bd, int $idCuadrillero, int $idRuta, int $idContenedor): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    $ruta = obtenerRutasCuadrillero($bd, $idCuadrillero, $idRuta)[0] ?? null;
    $parada = $ruta && $ruta['estado'] === 'En curso' ? array_values(array_filter($ruta['contenedores'], fn($p) => $p['id'] === $idContenedor))[0] ?? null : null;
    if (!$parada) {
        responderJson(['success' => false, 'message' => 'El contenedor no es una parada de tu ruta en curso.'], 409);
    }
    return [$ruta, $parada['orden']];
}

// RF-CON-02, CU-09 paso 6: cualquier cuadrillero de la ruta en curso registra, con la hora de ahora, la recogida del contenedor actual, que
// pasa al siguiente, o la de uno salteado; los que vienen después del actual todavía no se alcanzaron
function registrarRecogida(PDO $bd, int $idCuadrillero, int $idRuta, int $idContenedor): void
{
    [$ruta, $orden] = obtenerParadaEnCurso($bd, $idCuadrillero, $idRuta, $idContenedor);
    if ($orden > $ruta['paradaActual']) {
        responderJson(['success' => false, 'message' => 'Ese contenedor todavía no es el actual.'], 409);
    }
    try {
        Contenedor::registrarRecogida($bd, $idContenedor, $idCuadrillero);
        if ($orden === $ruta['paradaActual']) {
            Ruta::avanzarParada($bd, $idRuta, $orden);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo registrar la recogida.'], 500);
    }
}

// la cuadrilla saltea el contenedor actual sin registrar su recogida y pasa al siguiente; el salteado se puede marcar como recogido después
function saltearParada(PDO $bd, int $idCuadrillero, int $idRuta, int $idContenedor): void
{
    [$ruta, $orden] = obtenerParadaEnCurso($bd, $idCuadrillero, $idRuta, $idContenedor);
    try {
        $salteada = $orden === $ruta['paradaActual'] && Ruta::avanzarParada($bd, $idRuta, $orden);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo saltear el contenedor.'], 500);
    }
    if (!$salteada) {
        responderJson(['success' => false, 'message' => 'Ese contenedor ya no es el actual.'], 409);
    }
}
