<?php
require_once __DIR__ . '/../modelos/Incidencia.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/rutas.php';

// RF-INC-02: lo que el cuadrillero ve de una incidencia asignada; quién la reportó, las demás rutas y los cambios son datos del administrador
const DATOS_INCIDENCIA_CUADRILLERO = [
    'id', 'motivo', 'estado', 'descripcion', 'fecha', 'fechaResolucion', 'minutos', 'tieneFoto', 'idContenedor', 'tipoResiduo', 'latitud', 'longitud',
];

// RF-INC-02, RF-INC-04, RF-RUT-03: el cuadrillero consulta solo las incidencias de sus rutas de resolución, cada una con su ruta asociada
function listarIncidenciasAsignadas(PDO $bd, int $idCuadrillero): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return array_map(fn($i) => [...$i, 'codigoRuta' => Ruta::codigo($i['idRuta'])], Incidencia::deCuadrillero($bd, $idCuadrillero));
}

// RF-INC-02, RF-INC-04: una incidencia asignada, con su ruta y si el cuadrillero puede marcarla como resuelta. La que no tiene asignada responde
// igual que la que no existe; RF-CON-05: si su contenedor se eliminó, va sin la ubicación
function obtenerIncidenciaAsignada(PDO $bd, int $idCuadrillero, int $idIncidencia): array
{
    $asignada = array_values(array_filter(listarIncidenciasAsignadas($bd, $idCuadrillero), fn($i) => $i['id'] === $idIncidencia))[0] ?? null;
    $incidencia = $asignada ? Incidencia::detalle($bd, $idIncidencia) : null;
    if (!$incidencia) {
        responderJson(['success' => false, 'message' => 'Incidencia no encontrada.'], 404);
    }
    $ruta = obtenerRutasCuadrillero($bd, $idCuadrillero, $asignada['idRuta'])[0];
    $datos = [
        ...array_intersect_key($incidencia, array_flip(DATOS_INCIDENCIA_CUADRILLERO)),
        'idRuta' => $ruta['id'], 'codigoRuta' => $ruta['codigo'], 'estadoRuta' => $ruta['estado'],
        // RF-INC-02: el mismo control que hace Incidencia::resolver
        'puedeResolver' => $incidencia['estado'] === 'En curso' && $ruta['estado'] === 'En curso',
    ];
    return $incidencia['estadoContenedor'] === 'Eliminado' ? [...$datos, 'latitud' => null, 'longitud' => null] : $datos;
}

// RF-INC-02: el cuadrillero solo puede pasar a resuelta la incidencia de una ruta suya en curso
function resolverIncidencia(PDO $bd, int $idCuadrillero, int $idIncidencia): void
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    if (!Incidencia::resolver($bd, $idIncidencia, $idCuadrillero)) {
        responderJson(['success' => false, 'message' => 'Solo podés resolver una incidencia En curso de una ruta tuya que esté iniciada.'], 409);
    }
}
