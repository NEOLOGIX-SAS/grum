<?php
// módulo de usuarios y accesos (RF-USR, RF-ADM, RF-CUA, RF-OPE): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../scripts/modelos/Usuario.php';
require_once __DIR__ . '/../scripts/modelos/Instalacion.php';
require_once __DIR__ . '/../scripts/sesion.php';

const ROLES_GESTION = ['administrador', 'cuadrillero', 'operario'];

function usuarios_obtenerPerfil(PDO $bd, int $idUsuario): array
{
    $perfil = Usuario::porId($bd, $idUsuario);
    if (!$perfil) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    }
    return $perfil;
}

function usuarios_actualizarPerfil(PDO $bd, int $idUsuario, array $datos): array
{
    $actual = usuarios_obtenerPerfil($bd, $idUsuario);

    // el empleado solo puede cambiar su email: el nombre lo modifica un administrador
    $nombre = $actual['esEmpleado'] ? $actual['nombre'] : trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');

    if (!nombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!emailValido($email)) {
        responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }

    try {
        Usuario::actualizarDatos($bd, $idUsuario, $nombre, $email, $idUsuario);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ese correo ya está registrado en otra cuenta.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudieron guardar los cambios.'], 500);
    }

    $_SESSION['usr_nombre'] = $nombre;
    $_SESSION['usr_email'] = $email;

    return usuarios_obtenerPerfil($bd, $idUsuario);
}

function usuarios_cambiarClave(PDO $bd, int $idUsuario, string $actual, string $nueva, string $confirmar): void
{
    if (!Usuario::claveCorrecta($bd, $idUsuario, $actual)) {
        // 403 y no 401: con 401 el navegador entiende que la sesión se perdió y redirige al login
        responderJson(['success' => false, 'message' => 'La contraseña actual no es correcta.'], 403);
    }
    if (!claveValida($nueva)) {
        responderJson(['success' => false, 'message' => 'La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.'], 400);
    }
    if ($nueva !== $confirmar) {
        responderJson(['success' => false, 'message' => 'Las contraseñas no coinciden.'], 400);
    }

    try {
        Usuario::cambiarClave($bd, $idUsuario, $nueva);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo cambiar la contraseña.'], 500);
    }
}

// RF-USR-02: el administrador consulta todos los usuarios y los filtra por ID, nombre, email o rol
function usuarios_listar(PDO $bd, int $idAdmin, string $texto, string $rol): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if ($rol !== '' && $rol !== 'vecino' && !in_array($rol, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol válido.'], 400);
    }
    return Usuario::listar($bd, $texto, $rol);
}

// RF-USR-02, RF-CUA-01, RF-OPE-01: alta de un empleado con una cuenta nueva y una contraseña generada,
// que se le muestra al administrador y el empleado cambia en su primer inicio de sesión
function usuarios_crearEmpleado(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    [$rol, $idInstalacion] = usuarios_validarRolNuevo($bd, $idAdmin, $datos);
    // RF-ADM-02: el rol de administrador solo se asigna a un usuario que ya existe
    if ($rol === 'administrador') {
        responderJson(['success' => false, 'message' => 'El rol de administrador solo se asigna a un usuario existente.'], 400);
    }
    [$nombre, $email] = usuarios_validarNombreEmail($datos);
    [$ci, $vencimiento] = usuarios_validarDatosEmpleado($datos);
    $claveGenerada = generarClaveTemporal();

    try {
        $bd->beginTransaction();
        $idUsuario = Usuario::crear($bd, $nombre, $email);
        Usuario::establecerClave($bd, $idUsuario, $claveGenerada, true);
        Usuario::guardarDatosEmpleado($bd, $idUsuario, $ci, $vencimiento, $idAdmin);
        usuarios_asignarRol($bd, $idUsuario, $rol, $idInstalacion);
        $bd->commit();
    } catch (PDOException $e) {
        $bd->rollBack();
        usuarios_errorGuardado($e, 'No se pudo crear el empleado.');
    }

    return ['idUsuario' => $idUsuario, 'claveGenerada' => $claveGenerada];
}

// datos de un usuario para su formulario de modificación
function usuarios_obtenerUsuario(PDO $bd, int $idAdmin, int $idUsuario): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $usuario = Usuario::porId($bd, $idUsuario);
    if (!$usuario) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
    }
    return $usuario;
}

// RF-USR-02, RF-USR-04, RF-USR-05, RF-OPE-02: el administrador corrige los datos de un usuario, cambia la instalación
// de un operario o le asigna un rol de gestión si no tiene; queda registrado como quien lo modificó
function usuarios_modificar(PDO $bd, int $idAdmin, int $idUsuario, array $datos): void
{
    $actual = usuarios_obtenerUsuario($bd, $idAdmin, $idUsuario);
    if ($actual['esRaiz']) {
        responderJson(['success' => false, 'message' => 'El administrador raíz no se puede modificar.'], 403);
    }
    if ($actual['estado'] === 'Eliminado') {
        responderJson(['success' => false, 'message' => 'El usuario está eliminado y sus datos ya no se pueden modificar.'], 409);
    }
    // los datos de otro administrador solo los cambia el raíz, así nadie más puede cambiar el email con el que inicia sesión
    if ($actual['rolGestion'] === 'administrador' && $idUsuario !== $idAdmin && !Usuario::esRaiz($bd, $idAdmin)) {
        responderJson(['success' => false, 'message' => 'Solo el administrador raíz puede modificar los datos de otro administrador.'], 403);
    }

    [$nombre, $email] = usuarios_validarNombreEmail($datos);

    // RF-USR-05: un solo rol de gestión además de vecino, así que solo se asigna si todavía no tiene
    $rolNuevo = null;
    $idInstalacion = null;
    if ($actual['rolGestion'] === null && ($datos['rolGestion'] ?? '') !== '') {
        [$rolNuevo, $idInstalacion] = usuarios_validarRolNuevo($bd, $idAdmin, $datos);
    }

    // RF-USR-04: CI y carné los carga o corrige un administrador, y son obligatorios para tener un rol de gestión
    $esEmpleado = $actual['esEmpleado'] || $rolNuevo !== null;
    if ($esEmpleado) {
        [$ci, $vencimiento] = usuarios_validarDatosEmpleado($datos);
    }

    $nuevaInstalacion = null;
    if ($actual['rolGestion'] === 'operario' && (int) ($datos['idInstalacion'] ?? 0) !== $actual['idInstalacion']) {
        $nuevaInstalacion = usuarios_validarInstalacion($bd, $datos);
    }

    try {
        $bd->beginTransaction();
        Usuario::actualizarDatos($bd, $idUsuario, $nombre, $email, $idAdmin);
        if ($esEmpleado) {
            Usuario::guardarDatosEmpleado($bd, $idUsuario, $ci, $vencimiento, $idAdmin);
        }
        if ($nuevaInstalacion !== null) {
            Usuario::cambiarInstalacionOperario($bd, $idUsuario, $nuevaInstalacion, $idAdmin);
        }
        if ($rolNuevo !== null) {
            usuarios_asignarRol($bd, $idUsuario, $rolNuevo, $idInstalacion);
        }
        $bd->commit();
    } catch (PDOException $e) {
        $bd->rollBack();
        usuarios_errorGuardado($e, 'No se pudieron guardar los cambios.');
    }
}

// un correo o una cédula repetidos se informan como conflicto; cualquier otro error, como falla del servidor
function usuarios_errorGuardado(PDOException $e, string $mensaje): void
{
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        responderJson(['success' => false, 'message' => 'Ya existe otra cuenta con ese correo o esa cédula.'], 409);
    }
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => $mensaje], 500);
}

function usuarios_validarNombreEmail(array $datos): array
{
    $nombre = trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');
    if (!nombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!emailValido($email)) {
        responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }
    return [$nombre, $email];
}

// RF-USR-05, RF-ADM-02, RF-OPE-01: el rol de gestión a asignar y, para el operario, su instalación
function usuarios_validarRolNuevo(PDO $bd, int $idAdmin, array $datos): array
{
    $rol = strtolower($datos['rolGestion'] ?? '');
    if (!in_array($rol, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol de gestión válido.'], 400);
    }
    // RF-ADM-02: solo el raíz da de alta administradores
    if ($rol === 'administrador') {
        exigirRaiz($bd, $idAdmin);
    }
    return [$rol, $rol === 'operario' ? usuarios_validarInstalacion($bd, $datos) : null];
}

function usuarios_validarInstalacion(PDO $bd, array $datos): int
{
    $idInstalacion = filter_var($datos['idInstalacion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idInstalacion === false || !Instalacion::existeActiva($bd, $idInstalacion)) {
        responderJson(['success' => false, 'message' => 'Indicá una instalación válida.'], 400);
    }
    return $idInstalacion;
}

function usuarios_asignarRol(PDO $bd, int $idUsuario, string $rol, ?int $idInstalacion): void
{
    match ($rol) {
        'administrador' => Usuario::asignarAdministrador($bd, $idUsuario),
        'cuadrillero' => Usuario::asignarCuadrillero($bd, $idUsuario),
        'operario' => Usuario::asignarOperario($bd, $idUsuario, $idInstalacion),
    };
}

function usuarios_validarDatosEmpleado(array $datos): array
{
    $ci = trim($datos['ci'] ?? '');
    $vencimiento = trim($datos['vencimientoCarne'] ?? '');
    if (!ciValida($ci)) {
        responderJson(['success' => false, 'message' => 'La cédula debe tener 8 dígitos con el dígito verificador correcto.'], 400);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $vencimiento)) {
        responderJson(['success' => false, 'message' => 'Indicá el vencimiento del carné de salud (AAAA-MM-DD).'], 400);
    }
    return [$ci, $vencimiento];
}

// el administrador consulta todos los datos de un usuario
function usuarios_detalle(PDO $bd, int $idAdmin, int $idUsuario): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $detalle = Usuario::detalle($bd, $idUsuario);
    if (!$detalle) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
    }
    return $detalle;
}

// RF-CUA-02, RF-OPE-02: el administrador consulta los empleados (cuadrilleros y operarios) con filtros
function usuarios_listarEmpleados(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!in_array($filtros['rol'], ['', 'cuadrillero', 'operario'], true) || !in_array($filtros['estaTrabajando'], ['', '0', '1'], true)
        || ($filtros['idInstalacion'] !== '' && !ctype_digit($filtros['idInstalacion']))) {
        responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
    }
    return Usuario::listarEmpleados($bd, $filtros);
}

// RF-ADM-03: cualquier administrador consulta a los administradores
function usuarios_listarAdministradores(PDO $bd, int $idAdmin, string $texto): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Usuario::listarAdministradores($bd, $texto);
}

// RF-ADM-03, RF-CUA-02, RF-OPE-02: listar los usuarios con un rol de gestión, con filtros
function usuarios_listarPorRol(PDO $bd, int $idAdmin, string $rol, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $rolTabla = strtolower($rol);
    if (!in_array($rolTabla, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol de gestión válido.'], 400);
    }
    return Usuario::listarPorRol($bd, $rolTabla, $filtros);
}

// RF-USR-05, RF-ADM-03, RF-CUA-02, RF-OPE-02: revocar un rol de gestión
function usuarios_revocarRol(PDO $bd, int $idAdmin, int $idUsuario): void
{
    $rol = Usuario::rolGestion($bd, $idUsuario);
    if ($rol === null) {
        responderJson(['success' => false, 'message' => 'Ese usuario no tiene un rol de gestión para revocar.'], 404);
    }
    // RF-ADM-01: nadie puede revocarle el rol al administrador raíz
    if ($rol === 'administrador' && Usuario::esRaiz($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'No se puede revocar el rol del administrador raíz.'], 403);
    }
    if ($rol === 'administrador') {
        exigirRaiz($bd, $idAdmin);
    } else {
        exigirRol($bd, $idAdmin, 'administrador');
    }
    if (Usuario::tieneAsignacionActiva($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'No se puede revocar el rol: tiene una incidencia o ruta activa asignada.'], 409);
    }
    Usuario::revocarRolGestion($bd, $idUsuario, $rol);
}

// RF-OPE-02
function usuarios_cambiarInstalacionOperario(PDO $bd, int $idAdmin, int $idOperario, int $idInstalacion): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (Usuario::rolGestion($bd, $idOperario) !== 'operario') {
        responderJson(['success' => false, 'message' => 'Ese usuario no es operario.'], 404);
    }
    if (!Instalacion::existeActiva($bd, $idInstalacion)) {
        responderJson(['success' => false, 'message' => 'Indicá una instalación válida.'], 400);
    }
    Usuario::cambiarInstalacionOperario($bd, $idOperario, $idInstalacion, $idAdmin);
}

// RF-USR-07: el administrador suspende, da de baja o reactiva a otro usuario
function usuarios_gestionarBaja(PDO $bd, int $idAdmin, int $idUsuario, string $accionBaja): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    usuarios_aplicarBaja($bd, $idUsuario, $accionBaja, $idAdmin);
}

// RF-USR-07: el propio usuario solicita su baja, con su contraseña como confirmación
function usuarios_bajaPropia(PDO $bd, int $idUsuario, string $clave): void
{
    if (!Usuario::claveCorrecta($bd, $idUsuario, $clave)) {
        responderJson(['success' => false, 'message' => 'La contraseña no es correcta.'], 403);
    }
    usuarios_aplicarBaja($bd, $idUsuario, 'eliminar', $idUsuario);
    cerrarSesion();
}

// el modificador queda registrado en el usuario: el administrador que hizo el cambio, o el propio usuario en su baja
function usuarios_aplicarBaja(PDO $bd, int $idUsuario, string $accionBaja, int $idModificador): void
{
    if (Usuario::esRaiz($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'El administrador raíz no puede suspenderse ni darse de baja.'], 403);
    }

    $estados = ['suspender' => 'Suspendido', 'eliminar' => 'Eliminado', 'reactivar' => 'Activo'];
    if (!isset($estados[$accionBaja])) {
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
    Usuario::establecerEstado($bd, $idUsuario, $estados[$accionBaja], $idModificador);
    // un usuario eliminado deja de ser empleado: se cierra su rol de gestión activo
    if ($accionBaja === 'eliminar' && $rol !== null) {
        Usuario::revocarRolGestion($bd, $idUsuario, $rol);
    }
    $bd->commit();
}
