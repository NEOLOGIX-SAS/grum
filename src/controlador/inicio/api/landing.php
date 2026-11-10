<?php
require_once __DIR__ . '/../../core/respuesta.php';
exigirMetodo('GET');
header('Cache-Control: public, max-age=60');
require_once __DIR__ . '/../../core/conexion-bd.php';

try {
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

    // kg recibidos por todas las instalaciones, también las dadas de baja, porque esos residuos ya se procesaron
    $kgRecibidos = $bd->query("SELECT COALESCE(SUM(capacidad_ocupada), 0) FROM instalacion")->fetchColumn();

    // los usuarios suspendidos siguen registrados; los eliminados y los camiones dados de baja no
    // el personal son los cuadrilleros y operarios con el rol vigente, contados una vez aunque tengan los dos
    $registrados = $bd->query(
        "SELECT (SELECT COUNT(*) FROM usuario WHERE estado <> 'Eliminado') AS usuarios,
                (SELECT COUNT(*) FROM camion WHERE estado <> 'Dado de baja') AS camiones,
                (SELECT COUNT(*) FROM usuario u WHERE u.estado <> 'Eliminado'
                    AND (EXISTS (SELECT 1 FROM cuadrillero c WHERE c.id_usuario = u.id_usuario AND c.fecha_baja IS NULL)
                         OR EXISTS (SELECT 1 FROM operario o WHERE o.id_usuario = u.id_usuario AND o.fecha_baja IS NULL))) AS personal"
    )->fetch();

    // días de recolección por tipo de residuo, en el orden de la semana
    $dias = $bd->query(
        "SELECT r.tipo_residuo, d.dia_semana
         FROM ruta r JOIN ruta_dia d ON d.id_ruta = r.id_ruta
         WHERE r.tipo = 'Recolección' AND r.fecha_cancelacion IS NULL
         GROUP BY r.tipo_residuo, d.dia_semana
         ORDER BY r.tipo_residuo, d.dia_semana"
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo consultar la base de datos'], 500);
}

$diasPorTipo = [];
foreach ($dias as $fila) {
    $diasPorTipo[$fila['tipo_residuo']][] = $fila['dia_semana'];
}

$cronograma = [];
foreach ($diasPorTipo as $tipoResiduo => $lista) {
    $cronograma[] = ['tipoResiduo' => $tipoResiduo, 'dias' => $lista];
}

responderJson(['success' => true, 'data' => [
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
        'porTipo' => (object) array_map('intval', $instalaciones),
        'kgRecibidos' => (float) $kgRecibidos
    ],
    'usuarios' => (int) $registrados['usuarios'],
    'camiones' => (int) $registrados['camiones'],
    'personal' => (int) $registrados['personal'],
    'recoleccion' => [
        'cronograma' => $cronograma
    ]
]]);
