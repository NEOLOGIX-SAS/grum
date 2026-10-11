<?php
require_once __DIR__ . '/../../scripts/respuesta.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/seguridad.php';
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../usuarios.php';

// TODO: cuando administrador/cuadrillero/operario tengan su propio login, ampliar a esos roles
$idUsuario = requerirSesion('vecino');
$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'clave':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        usuarios_cambiarClave($bd, $idUsuario, $datos['actual'] ?? '', $datos['nueva'] ?? '', $datos['confirmar'] ?? '');
        responderJson(['success' => true]);

    case 'baja-propia':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        usuarios_bajaPropia($bd, $idUsuario, $datos['clave'] ?? '');
        responderJson(['success' => true]);

    case 'listar':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => usuarios_listar($bd, $idUsuario, trim($_GET['texto'] ?? ''), $_GET['rol'] ?? '')]);

    case 'empleados':
        exigirMetodo('GET');
        $filtros = [
            'texto' => trim($_GET['texto'] ?? ''), 'rol' => $_GET['rol'] ?? '',
            'estaTrabajando' => $_GET['estaTrabajando'] ?? '', 'idInstalacion' => $_GET['idInstalacion'] ?? '',
        ];
        responderJson(['success' => true, 'data' => usuarios_listarEmpleados($bd, $idUsuario, $filtros)]);

    case 'administradores':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => usuarios_listarAdministradores($bd, $idUsuario, trim($_GET['texto'] ?? ''))]);

    case 'rol-gestion':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $filtros = [
                'id' => $_GET['id'] ?? null, 'nombre' => $_GET['nombre'] ?? null, 'ci' => $_GET['ci'] ?? null,
                'estaTrabajando' => isset($_GET['estaTrabajando']) ? $_GET['estaTrabajando'] === '1' : null,
                'idInstalacion' => $_GET['idInstalacion'] ?? null,
            ];
            responderJson(['success' => true, 'data' => usuarios_listarPorRol($bd, $idUsuario, $_GET['rol'] ?? '', $filtros)]);
        }
        exigirMetodo('POST', 'DELETE');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            usuarios_revocarRol($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0));
            responderJson(['success' => true]);
        }
        responderJson(['success' => true, 'data' => usuarios_crearEmpleado($bd, $idUsuario, $datos)], 201);

    case 'detalle':
        exigirMetodo('GET');
        responderJson(['success' => true, 'data' => usuarios_detalle($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);

    case 'usuario':
        exigirMetodo('GET', 'POST');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            responderJson(['success' => true, 'data' => usuarios_obtenerUsuario($bd, $idUsuario, (int) ($_GET['id'] ?? 0))]);
        }
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        usuarios_modificar($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0), $datos);
        responderJson(['success' => true]);

    case 'instalacion-operario':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        usuarios_cambiarInstalacionOperario($bd, $idUsuario, (int) ($datos['idOperario'] ?? 0), (int) ($datos['idInstalacion'] ?? 0));
        responderJson(['success' => true]);

    case 'baja':
        exigirMetodo('POST');
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        usuarios_gestionarBaja($bd, $idUsuario, (int) ($datos['idUsuario'] ?? 0), $datos['accionBaja'] ?? '');
        responderJson(['success' => true]);

    case '':
        exigirMetodo('GET', 'POST');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            responderJson(['success' => true, 'data' => usuarios_obtenerPerfil($bd, $idUsuario)]);
        }
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        responderJson(['success' => true, 'data' => usuarios_actualizarPerfil($bd, $idUsuario, $datos)]);

    default:
        responderJson(['success' => false, 'message' => 'Acción no reconocida.'], 404);
}
