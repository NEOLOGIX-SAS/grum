<?php
require_once __DIR__ . '/../modelos/Incidencia.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/../modelos/Ruta.php';
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/ubicacion.php';
require_once __DIR__ . '/instalaciones.php';

// RF-REP-02: días hasta hoy que muestra el gráfico de incidencias reportadas y resueltas
const DIAS_REPORTE = 30;
// RF-REP-01: advertencias de cada grupo que se listan en el dashboard; del resto se muestra cuántas son
const AVISOS_POR_GRUPO = 5;

// RF-REP-01, RF-REP-03: el administrador ve en el dashboard el estado actual del sistema y sus advertencias
function obtenerDashboard(PDO $bd, int $idAdmin): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    $resumirGrupo = fn(array $avisos) => ['total' => count($avisos), 'lista' => array_slice($avisos, 0, AVISOS_POR_GRUPO)];
    // RF-INS-03: instalaciones desde el aviso de ocupación, llenas o que no están activas
    $instalaciones = array_filter(
        array_map(fn($i) => [...$i, ...calcularOcupacion($i)], Instalacion::buscar($bd, [])),
        fn($i) => $i['nivelCapacidad'] !== 'estable' || $i['estado'] !== 'Activa'
    );
    // cada ruta en curso tiene su propia cuadrilla trabajando
    $rutas = Ruta::porEstado($bd);

    return [
        'incidencias' => Incidencia::porEstado($bd),
        'desbordados' => Contenedor::desbordados($bd),
        'camionesMantenimiento' => Camion::porEstado($bd)['Mantenimiento'],
        'cuadrillasActivas' => $rutas['En curso'],
        'rutasActivas' => $rutas['Programada'] + $rutas['En curso'],
        'empleados' => Usuario::cantidadEmpleados($bd),
        'avisos' => [
            'rutas' => $resumirGrupo(Ruta::conAvisos($bd)),
            'instalaciones' => $resumirGrupo(array_values($instalaciones)),
            'incidencias' => Incidencia::sinRuta($bd, AVISOS_POR_GRUPO),
            'sinRecoger' => Contenedor::sinRecoger($bd),
        ],
    ];
}

// RF-REP-02: el administrador consulta las estadísticas de incidencias, contenedores y camiones
function obtenerReportes(PDO $bd, int $idAdmin): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    // las incidencias de cada contenedor se suman en el municipio donde está; las de los que caen fuera de todos se cuentan aparte
    $municipios = array_fill_keys(array_keys(MUNICIPIOS_MONTEVIDEO), 0);
    $fueraDeMontevideo = 0;
    foreach (Incidencia::porContenedor($bd) as $c) {
        $municipio = obtenerMunicipio($c['latitud'], $c['longitud']);
        if ($municipio === null) {
            $fueraDeMontevideo += $c['cantidad'];
        } else {
            $municipios[$municipio] += $c['cantidad'];
        }
    }

    return [
        'motivos' => Incidencia::porMotivo($bd),
        'dias' => Incidencia::porDia($bd, DIAS_REPORTE),
        'municipios' => $municipios,
        'fueraDeMontevideo' => $fueraDeMontevideo,
        'contenedores' => Contenedor::porEstado($bd),
        'camiones' => Camion::porEstado($bd),
        'rutasPorCamion' => Ruta::porCamion($bd),
    ];
}
