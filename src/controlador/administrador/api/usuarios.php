<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/seguridad.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../usuarios.php';

// todos los roles inician sesión como vecino, así que la sesión se exige con ese rol
$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'clave':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        cambiarClave($bd, $idUsuario, $datos['actual'] ?? '', $datos['nueva'] ?? '', $datos['confirmar'] ?? '');
        responderJson(['success' => true]);

    case 'baja-propia':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        solicitarBajaPropia($bd, $idUsuario, $datos['clave'] ?? '');
        responderJson(['success' => true]);

    case 'listar':
        exigirMetodo('GET');
        $filtros = ['texto' => trim($_GET['texto'] ?? ''), 'roles' => listarValoresFiltro('rol'), 'estados' => listarValoresFiltro('estado')] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarUsuarios($bd, $idUsuario, $filtros)]);

    case 'asignar-administrador':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        asignarAdministrador($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0), $datos);
        responderJson(['success' => true]);

    case 'empleados':
        exigirMetodo('GET');
        $filtros = [
            'texto' => trim($_GET['texto'] ?? ''),
            'roles' => listarValoresFiltro('rol'),
            'trabajando' => listarValoresFiltro('trabajando'),
            'instalaciones' => listarValoresFiltro('instalacion'),
        ] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarEmpleados($bd, $idUsuario, $filtros)]);

    case 'administradores':
        exigirMetodo('GET');
        $filtros = ['texto' => trim($_GET['texto'] ?? '')] + obtenerPedidoTabla();
        responderJson(['success' => true, 'data' => listarAdministradores($bd, $idUsuario, $filtros)]);

    case 'rol-gestion':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $filtros = [
                'id' => $_GET['id'] ?? null, 'nombre' => $_GET['nombre'] ?? null, 'ci' => $_GET['ci'] ?? null,
                'estaTrabajando' => isset($_GET['estaTrabajando']) ? $_GET['estaTrabajando'] === '1' : null,
                'idInstalacion' => $_GET['idInstalacion'] ?? null,
            ];
            responderJson(['success' => true, 'data' => listarUsuariosPorRol($bd, $idUsuario, $_GET['rol'] ?? '', $filtros)]);
        }
        exigirMetodo('POST', 'DELETE');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            revocarRol($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0));
            responderJson(['success' => true]);
        }
        responderJson(['success' => true, 'data' => crearEmpleado($bd, $idUsuario, $datos)], 201);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => obtenerDetalleUsuario($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    case 'usuario':
        exigirMetodo('GET', 'POST');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            responderJson(['success' => true, 'data' => obtenerUsuario($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);
        }
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        modificarUsuario($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0), $datos);
        responderJson(['success' => true]);

    case 'instalacion-operario':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        cambiarInstalacionOperario($bd, $idUsuario, (int) ($datos['idOperario'] ?? 0), (int) ($datos['idInstalacion'] ?? 0));
        responderJson(['success' => true]);

    case 'baja':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        gestionarBaja($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0), $datos['accionBaja'] ?? '');
        responderJson(['success' => true]);

    case '':
        exigirMetodo('GET', 'POST');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            responderJson(['success' => true, 'data' => obtenerPerfil($bd, $idUsuario)]);
        }
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => actualizarPerfil($bd, $idUsuario, $datos)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
