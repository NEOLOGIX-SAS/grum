<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/seguridad.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../instalaciones.php';

$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';

// acciones del operario sobre su instalación y consulta del cuadrillero; sin acción, el administrador consulta y da de alta
switch ($accion) {
    case 'propia':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => consultarInstalacionPropia($bd, $idUsuario)]);

    case 'ocupacion':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => actualizarOcupacion($bd, $idUsuario, $datos['capacidadOcupada'] ?? null)]);

    case 'maquinaria':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => actualizarMaquinaria($bd, $idUsuario, (array) ($datos['cantidades'] ?? []))]);

    case 'consulta':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarInstalacionesCuadrillero($bd, $idUsuario)]);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDetalleInstalacion($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    case 'modificar':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => modificarInstalacion($bd, $idUsuario, $datos)]);

    // la tabla de instalaciones pide de a tramos; el mapa y los formularios de operarios las piden a todas con un GET sin acción
    case 'listar':
        exigirMetodo('GET');
        $filtros = [
            'texto' => trim($_GET['texto'] ?? ''), 'tipos' => listarValoresFiltro('tipo'), 'estados' => listarValoresFiltro('estado'),
            'residuos' => listarValoresFiltro('residuo'),
        ] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarInstalaciones($bd, $idUsuario, $filtros)]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filtros = [
        'id' => $_GET['id'] ?? null, 'estado' => $_GET['estado'] ?? null, 'tipo' => $_GET['tipo'] ?? null,
        'nombre' => trim($_GET['nombre'] ?? ''), 'tipoResiduo' => $_GET['tipoResiduo'] ?? null,
    ];
    responderJson(['success' => true, 'data' => buscarInstalaciones($bd, $idUsuario, $filtros)]);
}

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
responderJson(['success' => true, 'data' => crearInstalacion($bd, $idUsuario, $datos)], 201);
