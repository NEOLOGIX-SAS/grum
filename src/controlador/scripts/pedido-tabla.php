<?php
require_once __DIR__ . '/respuesta.php';

// máximo de filas que una tabla puede pedir de una vez
const MAX_FILAS_PEDIDO = 100;

// valores marcados en un filtro de checkbox (clave[]=a&clave[]=b), o el único de clave=a, sin los vacíos
function listarValoresFiltro(string $clave): array
{
    return array_values(array_filter((array) ($_GET[$clave] ?? []), fn($valor) => $valor !== ''));
}

// orden, sentido y tramo que pide una tabla de tabla.php; sin cantidad se piden todas las filas
function obtenerPedidoTabla(): array
{
    return [
        'orden' => $_GET['orden'] ?? 'id',
        'descendente' => ($_GET['sentido'] ?? '') === 'desc',
        'desde' => max((int) ($_GET['desde'] ?? 0), 0),
        'cantidad' => isset($_GET['cantidad']) ? (int) $_GET['cantidad'] : null,
    ];
}

// la columna de orden tiene que estar entre las permitidas y la cantidad no pasa de MAX_FILAS_PEDIDO
function validarPedidoTabla(array $filtros, array $ordenesPermitidos): array
{
    if (!is_string($filtros['orden']) || !array_key_exists($filtros['orden'], $ordenesPermitidos)) {
        responderJson(['success' => false, 'message' => 'Elegí una columna válida para ordenar.'], 400);
    }
    if ($filtros['cantidad'] !== null) {
        $filtros['cantidad'] = min(max($filtros['cantidad'], 1), MAX_FILAS_PEDIDO);
    }
    return $filtros;
}

function esListaPermitida(array $valores, array $permitidos): bool
{
    foreach ($valores as $valor) {
        if (!is_string($valor) || !in_array($valor, $permitidos, true)) {
            return false;
        }
    }
    return true;
}
