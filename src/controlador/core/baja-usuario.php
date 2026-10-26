<?php
require_once __DIR__ . '/respuesta.php';
require_once __DIR__ . '/../modelos/Usuario.php';

const ESTADOS_BAJA = ['suspender' => 'Suspendido', 'eliminar' => 'Eliminado', 'reactivar' => 'Activo'];

// RF-USR-07: el modificador queda registrado en el usuario: el administrador que hizo el cambio, o el propio usuario en su baja
function aplicarBaja(PDO $bd, int $idUsuario, string $accionBaja, int $idModificador): void
{
    if (Usuario::esRaiz($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'El administrador raíz no puede suspenderse ni darse de baja.'], 403);
    }

    if (!array_key_exists($accionBaja, ESTADOS_BAJA)) {
        responderJson(['success' => false, 'message' => 'Acción no válida.'], 400);
    }

    $actual = Usuario::porId($bd, $idUsuario);
    if (!$actual) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
    }
    // RF-USR-07: un usuario eliminado conserva sus datos, pero no se reactiva ni cambia de estado
    if ($actual['estado'] === 'Eliminado') {
        responderJson(['success' => false, 'message' => 'El usuario está eliminado y su estado ya no se puede cambiar.'], 409);
    }

    $rol = $actual['rolGestion'];
    if (in_array($accionBaja, ['suspender', 'eliminar'], true) && $rol !== null && Usuario::tieneAsignacionActiva($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'No se puede dar de baja: tiene una incidencia o ruta activa asignada.'], 409);
    }
    if ($accionBaja === 'reactivar' && $actual['estado'] !== 'Suspendido') {
        responderJson(['success' => false, 'message' => 'Solo se puede reactivar a un usuario Suspendido.'], 409);
    }

    $bd->beginTransaction();
    Usuario::establecerEstado($bd, $idUsuario, ESTADOS_BAJA[$accionBaja], $idModificador);
    // un usuario eliminado deja de ser empleado: se cierra su rol de gestión activo
    if ($accionBaja === 'eliminar' && $rol !== null) {
        Usuario::revocarRolGestion($bd, $idUsuario, $rol);
    }
    $bd->commit();
}
