<?php
require_once __DIR__ . '/../modelos/Instalacion.php';
require_once __DIR__ . '/../core/sesion.php';

// RF-INS-02: lo que el cuadrillero consulta de una instalación (ubicación, tipos de residuo, capacidades y tolerancia), más el nombre y el tipo
// para reconocerla
const CAMPOS_INSTALACION_CUADRILLERO = ['id', 'nombre', 'tipo', 'latitud', 'longitud', 'tiposResiduo', 'capacidadTotal', 'capacidadOcupada', 'tolerancia'];

// RF-INS-02: el cuadrillero consulta las instalaciones que no se dieron de baja
function listarInstalacionesCuadrillero(PDO $bd, int $idCuadrillero): array
{
    exigirRol($bd, $idCuadrillero, 'cuadrillero');
    return array_map(fn($i) => [
        ...array_intersect_key($i, array_flip(CAMPOS_INSTALACION_CUADRILLERO)),
        // RF-MAP-03: la marca del mapa lleva el color de cada tipo de residuo
        'tiposResiduo' => $i['tiposResiduo'] ? explode(', ', $i['tiposResiduo']) : [],
    ], Instalacion::buscar($bd, []));
}
