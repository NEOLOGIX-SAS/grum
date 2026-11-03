<?php
require_once __DIR__ . '/respuesta.php';
require_once __DIR__ . '/../modelos/Instalacion.php';

// RF-INS-03: porcentaje de ocupación a partir del cual se advierte
const PORCENTAJE_ADVERTENCIA = 80;

// RF-INS-03: porcentaje de ocupación y si llegó al aviso o al 100%
function calcularOcupacion(array $instalacion): array
{
    $porcentaje = (int) floor((float) $instalacion['capacidadOcupada'] / (float) $instalacion['capacidadTotal'] * 100);
    $nivel = $porcentaje >= 100 ? 'llena' : ($porcentaje >= PORCENTAJE_ADVERTENCIA ? 'advertencia' : 'estable');
    return ['porcentaje' => $porcentaje, 'nivelCapacidad' => $nivel];
}

function obtenerAdvertenciaCapacidad(array $instalacion): ?string
{
    $porcentaje = (float) $instalacion['capacidadOcupada'] / (float) $instalacion['capacidadTotal'] * 100;
    if ($porcentaje >= 100) {
        return 'La instalación alcanzó el 100% de su capacidad y quedó cerrada como destino de rutas.';
    }
    if ($porcentaje >= PORCENTAJE_ADVERTENCIA) {
        return sprintf('La instalación está al %d%% de su capacidad.', floor($porcentaje));
    }
    return null;
}

// la ocupación va de 0 a la capacidad total más la tolerancia aceptada
function validarOcupacion(array $instalacion, $valor): float
{
    $ocupacion = filter_var($valor, FILTER_VALIDATE_FLOAT);
    $maximo = (float) $instalacion['capacidadTotal'] + (float) $instalacion['tolerancia'];
    if ($ocupacion === false || $ocupacion < 0 || $ocupacion > $maximo) {
        responderJson(['success' => false, 'message' => "La capacidad ocupada debe estar entre 0 y $maximo (capacidad total más la tolerancia)."], 400);
    }
    return $ocupacion;
}

// RF-INS-06: cantidades enteras de 0 en adelante y solo de tipos del catálogo
function validarMaquinariaInstalacion(PDO $bd, int $idInstalacion, array $cantidades): array
{
    $catalogo = array_column(Instalacion::maquinaria($bd, $idInstalacion), 'id');
    $validas = [];
    foreach ($cantidades as $idTipo => $cantidad) {
        $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
        if (!in_array((int) $idTipo, $catalogo, true)) {
            responderJson(['success' => false, 'message' => 'Hay un tipo de maquinaria que no está en el catálogo.'], 400);
        }
        if ($cantidad === false) {
            responderJson(['success' => false, 'message' => 'Las cantidades de maquinaria deben ser números enteros positivos.'], 400);
        }
        $validas[(int) $idTipo] = $cantidad;
    }
    return $validas;
}
