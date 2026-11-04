<?php
require_once __DIR__ . '/../modelos/Instalacion.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/datos-instalacion.php';

// RF-OPE-01: la instalación asignada al operario
function obtenerInstalacionOperario(PDO $bd, int $idOperario): array
{
    $idInstalacion = exigirOperario($bd, $idOperario);
    $instalacion = Instalacion::buscar($bd, ['id' => $idInstalacion])[0] ?? null;
    if (!$instalacion) {
        responderJson(['success' => false, 'message' => 'La instalación asignada ya no existe.'], 404);
    }
    return $instalacion;
}

// RF-INS-02, RF-INS-03, RF-INS-06: el operario consulta toda la información de su instalación, con su porcentaje de ocupación y la advertencia
// de capacidad, y su maquinaria
function consultarInstalacionPropia(PDO $bd, int $idOperario): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    return [
        ...$instalacion,
        ...calcularOcupacion($instalacion),
        // RF-MAP-03: la marca del mapa lleva el color de cada tipo de residuo
        'tiposResiduo' => $instalacion['tiposResiduo'] ? explode(', ', $instalacion['tiposResiduo']) : [],
        'advertencia' => obtenerAdvertenciaCapacidad($instalacion),
        'detalleMaquinaria' => Instalacion::maquinaria($bd, (int) $instalacion['id']),
    ];
}

// RF-INS-02: el operario modifica la capacidad ocupada de su instalación
function actualizarOcupacion(PDO $bd, int $idOperario, $valor): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    $ocupacion = validarOcupacion($instalacion, $valor);
    try {
        Instalacion::actualizarOcupacion($bd, (int) $instalacion['id'], $ocupacion, $idOperario);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo actualizar la capacidad.'], 500);
    }
    return consultarInstalacionPropia($bd, $idOperario);
}

// RF-INS-06: el operario modifica la cantidad de unidades de cada maquinaria de su instalación
function actualizarMaquinaria(PDO $bd, int $idOperario, array $cantidades): array
{
    $instalacion = obtenerInstalacionOperario($bd, $idOperario);
    $validas = validarMaquinariaInstalacion($bd, (int) $instalacion['id'], $cantidades);
    try {
        Instalacion::actualizarMaquinaria($bd, (int) $instalacion['id'], $validas, $idOperario);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo actualizar la maquinaria.'], 500);
    }
    return Instalacion::maquinaria($bd, (int) $instalacion['id']);
}
