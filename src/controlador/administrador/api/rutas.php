<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../rutas.php';

$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';
$datos = json_decode(file_get_contents('php://input'), true) ?? [];

// acciones del cuadrillero y del operario; sin acción, el administrador consulta y crea rutas
switch ($accion) {
    case 'asignadas':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarRutasCuadrillero($bd, $idUsuario)]);

    case 'iniciar':
        exigirMetodo('POST');
        iniciarRuta($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0));
        responderJson(['success' => true]);

    case 'liberar-camion':
        exigirMetodo('POST');
        liberarCamion($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0), $datos['resuelta'] ?? null);
        responderJson(['success' => true]);

    case 'recepcion':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => listarRutasOperario($bd, $idUsuario)]);

    case 'finalizar':
        exigirMetodo('POST');
        responderJson(['success' => true, 'data' => finalizarRuta($bd, $idUsuario, $datos)]);

    case 'opciones':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerOpcionesRuta($bd, $idUsuario, $_GET['residuo'] ?? '', (int) ($_GET['id'] ?? 0))]);

    // tablas del formulario de una ruta: se buscan en la base de a tramos; con el ID de una ruta, incluyen lo que ya tiene asignado;
    // la cuadrilla y el camión, según el horario que llega en el pedido (tipo, fecha, hora y dias[])
    case 'cuadrilleros':
        exigirMetodo('GET');
        $filtros = ['texto' => trim($_GET['texto'] ?? '')] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarCuadrillerosRuta($bd, $idUsuario, $filtros, $_GET, (int) ($_GET['id'] ?? 0))]);

    case 'camiones':
        exigirMetodo('GET');
        $filtros = ['texto' => trim($_GET['texto'] ?? '')] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarCamionesRuta($bd, $idUsuario, $filtros, $_GET, (int) ($_GET['id'] ?? 0))]);

    case 'incidencias':
        exigirMetodo('GET');
        $filtros = ['texto' => trim($_GET['texto'] ?? '')] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarIncidenciasRuta($bd, $idUsuario, $filtros, (int) ($_GET['id'] ?? 0))]);

    case 'modificar':
        exigirMetodo('POST');
        responderJson(['success' => true, 'data' => modificarRuta($bd, $idUsuario, $datos)]);

    case 'cancelar':
        exigirMetodo('POST');
        cancelarRuta($bd, $idUsuario, (int) ($datos['idRuta'] ?? 0));
        responderJson(['success' => true]);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDetalleRuta($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    // la tabla de rutas pide de a tramos; el mapa las pide a todas con un GET sin acción
    case 'listar':
        exigirMetodo('GET');
        $filtros = [
            'texto' => trim($_GET['texto'] ?? ''), 'tipos' => listarValoresFiltro('tipo'), 'residuos' => listarValoresFiltro('residuo'),
            'estados' => listarValoresFiltro('estado'),
        ] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarRutas($bd, $idUsuario, $filtros)]);
}

exigirMetodo('GET', 'POST');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responderJson(['success' => true, 'data' => listarRecorridos($bd, $idUsuario)]);
}

responderJson(['success' => true, 'data' => crearRuta($bd, $idUsuario, $datos)], 201);
