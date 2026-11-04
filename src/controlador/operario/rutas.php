<?php
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/estado-ruta.php';
require_once __DIR__ . '/instalaciones.php';

// RF-RUT-02: en las tablas, de cada ruta van los datos necesarios para reconocer el camión que llega, sin las paradas ni toda la cuadrilla
function resumirRutaOperario(array $r): array
{
    return [
        'id' => $r['id'], 'codigo' => $r['codigo'], 'tipo' => $r['tipo'], 'tipoResiduo' => $r['tipoResiduo'], 'estado' => $r['estado'],
        'atrasada' => $r['atrasada'], 'estadoInstalacion' => $r['estadoInstalacion'], 'proximoInicio' => $r['proximoInicio'],
        'ultimoInicio' => $r['ultimoInicio'], 'matricula' => $r['matricula'], 'paradas' => count($r['contenedores']), 'idIncidencia' => $r['idIncidencia'],
        'coordinador' => array_values(array_filter($r['cuadrilleros'], fn($c) => $c['esCoordinador']))[0]['nombre'] ?? null,
    ];
}

// RF-RUT-02, RF-RUT-04: el operario consulta todas las rutas con destino a su instalación, incluidas las canceladas, y si están iniciadas
function listarRutasOperario(PDO $bd, int $idOperario): array
{
    $idInstalacion = exigirOperario($bd, $idOperario);
    $ahora = obtenerFechaHoraBase($bd);
    return array_map(fn($r) => resumirRutaOperario(calcularEstadoRuta($r, $ahora)), Ruta::deInstalacion($bd, $idInstalacion));
}

// RF-RUT-02: lo que el operario consulta de una ruta hacia su instalación: los datos necesarios y si está iniciada, más cuándo salió la que
// está en curso; no la frecuencia, que es opcional, ni los datos que registra el sistema
const CAMPOS_DETALLE_OPERARIO = [
    'id', 'codigo', 'tipo', 'tipoResiduo', 'estado', 'atrasada', 'fechaInicio', 'proximoInicio', 'ultimoInicio', 'matricula', 'estadoCamion',
    'estadoInstalacion', 'idIncidencia', 'motivoIncidencia',
];

// RF-RUT-02, CU-10 paso 2: el operario consulta una ruta con destino a su instalación, con la ocupación actual de la instalación para la recepción
function obtenerDetalleRutaOperario(PDO $bd, int $idOperario, int $idRuta): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    $ruta = Ruta::deInstalacion($bd, (int) $instalacion['id'], $idRuta)[0] ?? null;
    if (!$ruta) {
        responderJson(['success' => false, 'message' => 'Esa ruta no tiene como destino tu instalación.'], 404);
    }
    $ruta = calcularEstadoRuta($ruta, obtenerFechaHoraBase($bd));
    return [
        ...array_intersect_key($ruta, array_flip(CAMPOS_DETALLE_OPERARIO)),
        'cuadrilla' => array_map(fn($c) => ['nombre' => $c['nombre'], 'esCoordinador' => $c['esCoordinador']], $ruta['cuadrilleros']),
        'paradas' => array_map(fn($p) => ['orden' => $p['orden'], 'id' => $p['id']], $ruta['contenedores']),
        'instalacion' => [
            'nombre' => $instalacion['nombre'], 'capacidadTotal' => $instalacion['capacidadTotal'],
            'capacidadOcupada' => $instalacion['capacidadOcupada'], 'tolerancia' => $instalacion['tolerancia'],
        ],
    ];
}

// RF-INS-03, RF-INS-04, CU-10 pasos 3 a 5: el operario finaliza la ruta del camión recibido y registra la entrada de sus residuos, que se suma
// a la capacidad ocupada de su instalación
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
    // CU-10 4a': la entrada son kilos, de 0 en adelante (el camión puede volver vacío), y la instalación no puede pasar su capacidad total
    // más la tolerancia
    $entrada = filter_var($datos['entrada'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($entrada === false || $entrada < 0) {
        responderJson(['success' => false, 'message' => 'Indicá los kilos de residuos que trajo el camión: un número de 0 en adelante.'], 400);
    }
    $maximo = (float) $instalacion['capacidadTotal'] + (float) $instalacion['tolerancia'];
    if ((float) $instalacion['capacidadOcupada'] + $entrada > $maximo) {
        $disponible = number_format(floor($maximo - (float) $instalacion['capacidadOcupada']), 0, ',', '.');
        responderJson(['success' => false, 'message' => "Con esa entrada la instalación pasaría su capacidad total más la tolerancia: puede recibir hasta $disponible kg."], 400);
    }

    try {
        $finalizada = Ruta::finalizar($bd, $ruta, $idOperario, $entrada);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo finalizar la ruta.'], 500);
    }
    if (!$finalizada) {
        responderJson(['success' => false, 'message' => 'La ruta ya fue finalizada.'], 409);
    }
    return consultarInstalacionPropia($bd, $idOperario);
}

// RF-INS-03, RF-INS-04, RF-RUT-04: resumen del operario. Su instalación con la ocupación y el estado; las recepciones pendientes, que son
// las rutas en curso hacia ella; y las rutas de hoy: las en curso y las programadas que salen hoy o que ya tendrían que haber salido
function obtenerDashboardOperario(PDO $bd, int $idOperario): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    $ahora = obtenerFechaHoraBase($bd);
    $hoy = Usuario::hoy($bd);
    $rutas = array_map(fn($r) => calcularEstadoRuta($r, $ahora), Ruta::deInstalacion($bd, (int) $instalacion['id']));
    $enCurso = array_values(array_filter($rutas, fn($r) => $r['estado'] === 'En curso'));
    $deHoy = array_filter($rutas, fn($r) => $r['estado'] === 'En curso' || ($r['estado'] === 'Programada' && $r['proximoCrudo']->format('Y-m-d') <= $hoy));

    return [
        'instalacion' => [
            'nombre' => $instalacion['nombre'], 'estado' => $instalacion['estado'],
            'capacidadTotal' => $instalacion['capacidadTotal'], 'capacidadOcupada' => $instalacion['capacidadOcupada'],
            ...calcularOcupacion($instalacion),
        ],
        'advertencia' => obtenerAdvertenciaCapacidad($instalacion),
        'rutasHoy' => count($deHoy),
        'recepcionesPendientes' => array_map('resumirRutaOperario', $enCurso),
    ];
}
