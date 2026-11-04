<?php
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/../core/sesion.php';
require_once __DIR__ . '/../core/pedido-tabla.php';

// RF-CAM-02: el operario consulta los camiones de a tramos, por matrícula, marca, modelo o año, tipo de carga y estado, con sus datos
// necesarios y opcionales; la última ruta es un dato del administrador
function listarCamionesOperario(PDO $bd, int $idOperario, array $filtros): array
{
    exigirOperario($bd, $idOperario);
    if (!esListaPermitida($filtros['tipos'], Camion::TIPOS_CARGA) || !esListaPermitida($filtros['estados'], Camion::ESTADOS)) {
        responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
    }
    $orden = array_diff_key(Camion::ORDEN_LISTADO, ['ruta' => true]);
    return array_map(fn($c) => array_diff_key($c, ['idRutaUltima' => true]), Camion::listar($bd, validarPedidoTabla($filtros, $orden)));
}
