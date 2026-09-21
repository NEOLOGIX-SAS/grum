<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=60');

const DIAS_SEMANA = ['lun', 'mar', 'mie', 'jue', 'vie', 'sab', 'dom'];

function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit();
}

// formato de frecuencia sin definir: se asume texto separado por coma ("Lun,Mié,Vie")
function parsearDias(?string $frecuencia): array
{
    $dias = [];
    foreach (explode(',', (string) $frecuencia) as $dia) {
        $abrev = substr(strtr(mb_strtolower(trim($dia)), ['á' => 'a', 'é' => 'e']), 0, 3);
        if (in_array($abrev, DIAS_SEMANA, true)) {
            $dias[] = $abrev;
        }
    }
    return $dias;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(['error' => 'Método no permitido'], 405);
}

try {
    $bd = new PDO('mysql:host=localhost;dbname=sigeru;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $contenedores = $bd->query(
        "SELECT tipo_residuo, COUNT(*) FROM contenedores
         WHERE LOWER(estado_operativo) = 'funcional' GROUP BY tipo_residuo"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $incidencias = $bd->query(
        "SELECT COUNT(*) AS total, COALESCE(SUM(LOWER(estado) = 'resuelta'), 0) AS resueltas FROM incidencias"
    )->fetch();

    $instalaciones = $bd->query(
        "SELECT tipo, COUNT(*) FROM instalacion_acopio_vertedero GROUP BY tipo"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    // el tipo de residuo de una ruta es el de los contenedores que recolecta
    $rutas = $bd->query(
        "SELECT DISTINCT c.tipo_residuo, r.frecuencia
         FROM rutas r
         JOIN ruta_contenedor rc ON rc.id_ruta = r.id_ruta
         JOIN contenedores c ON c.id_contenedor = rc.id_contenedor
         WHERE r.frecuencia IS NOT NULL AND r.frecuencia <> ''
           AND LOWER(c.estado_operativo) <> 'eliminado'"
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    responder(['error' => 'No se pudo consultar la base de datos'], 500);
}

$diasPorTipo = [];
$diasTotales = [];
foreach ($rutas as $ruta) {
    foreach (parsearDias($ruta['frecuencia']) as $dia) {
        $diasPorTipo[$ruta['tipo_residuo']][$dia] = true;
        $diasTotales[$dia] = true;
    }
}

$cronograma = [];
foreach ($diasPorTipo as $tipoResiduo => $dias) {
    $cronograma[] = [
        'tipoResiduo' => $tipoResiduo,
        'dias' => array_values(array_intersect(DIAS_SEMANA, array_keys($dias)))
    ];
}

responder([
    'contenedores' => [
        'funcionales' => (int) array_sum($contenedores),
        'porTipo' => (object) array_map('intval', $contenedores)
    ],
    'incidencias' => [
        'total' => (int) $incidencias['total'],
        'resueltas' => (int) $incidencias['resueltas']
    ],
    'instalaciones' => [
        'total' => (int) array_sum($instalaciones),
        'porTipo' => (object) array_map('intval', $instalaciones)
    ],
    'recoleccion' => [
        'diasPorSemana' => count($diasTotales),
        'cronograma' => $cronograma
    ]
]);
