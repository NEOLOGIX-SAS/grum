<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=60');

function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(['error' => 'Método no permitido'], 405);
}

try {
    $bd = new PDO('mysql:host=localhost;dbname=grum;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // contenedores desplegados y en funcionamiento: los de repuesto no cuentan
    $contenedores = $bd->query(
        "SELECT tipo_residuo, COUNT(*) FROM contenedor
         WHERE estado_operativo = 'Funcional' AND es_repuesto = FALSE GROUP BY tipo_residuo"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $incidencias = $bd->query(
        "SELECT COUNT(*) AS total, COALESCE(SUM(estado = 'Resuelta'), 0) AS resueltas FROM incidencia"
    )->fetch();

    $instalaciones = $bd->query(
        "SELECT tipo, COUNT(*) FROM instalacion WHERE estado_operativo = 'Activa' GROUP BY tipo"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    // días de recolección por tipo de residuo, en el orden de la semana
    $dias = $bd->query(
        "SELECT r.tipo_residuo, d.dia_semana
         FROM ruta r JOIN ruta_dia d ON d.id_ruta = r.id_ruta
         WHERE r.tipo = 'Recolección'
         GROUP BY r.tipo_residuo, d.dia_semana
         ORDER BY r.tipo_residuo, d.dia_semana"
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    responder(['error' => 'No se pudo consultar la base de datos'], 500);
}

$diasPorTipo = [];
$diasTotales = [];
foreach ($dias as $fila) {
    $diasPorTipo[$fila['tipo_residuo']][] = $fila['dia_semana'];
    $diasTotales[$fila['dia_semana']] = true;
}

$cronograma = [];
foreach ($diasPorTipo as $tipoResiduo => $lista) {
    $cronograma[] = ['tipoResiduo' => $tipoResiduo, 'dias' => $lista];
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
