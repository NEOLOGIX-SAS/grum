<?php
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/estado-ruta.php';
require_once __DIR__ . '/instalaciones.php';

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
        // RF-RUT-02: de cada recepción pendiente, los datos necesarios para reconocer el camión que llega
        'recepcionesPendientes' => array_map(fn($r) => [
            'id' => $r['id'], 'codigo' => $r['codigo'], 'tipo' => $r['tipo'], 'tipoResiduo' => $r['tipoResiduo'], 'matricula' => $r['matricula'],
            'ultimoInicio' => $r['ultimoInicio'], 'paradas' => count($r['contenedores']), 'idIncidencia' => $r['idIncidencia'],
            'coordinador' => array_values(array_filter($r['cuadrilleros'], fn($c) => $c['esCoordinador']))[0]['nombre'] ?? null,
        ], $enCurso),
    ];
}
