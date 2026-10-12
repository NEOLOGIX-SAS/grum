<?php
require_once __DIR__ . '/../scripts/modelos/Usuario.php';
require_once __DIR__ . '/../scripts/modelos/Instalacion.php';
require_once __DIR__ . '/../scripts/sesion.php';
require_once __DIR__ . '/../scripts/pedido-tabla.php';

const ROLES_GESTION = ['administrador', 'cuadrillero', 'operario'];
const ESTADOS_BAJA = ['suspender' => 'Suspendido', 'eliminar' => 'Eliminado', 'reactivar' => 'Activo'];

function obtenerPerfil(PDO $bd, int $idUsuario): array
{
    $perfil = Usuario::porId($bd, $idUsuario);
    if (!$perfil) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    }
    return $perfil;
}

function actualizarPerfil(PDO $bd, int $idUsuario, array $datos): array
{
    $actual = obtenerPerfil($bd, $idUsuario);

    // el empleado solo puede cambiar su email: el nombre lo modifica un administrador
    $nombre = $actual['esEmpleado'] ? $actual['nombre'] : trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');

    if (!esNombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!esEmailValido($email)) {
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

    return obtenerPerfil($bd, $idUsuario);
}

function cambiarClave(PDO $bd, int $idUsuario, string $actual, string $nueva, string $confirmar): void
{
    if (!Usuario::claveCorrecta($bd, $idUsuario, $actual)) {
        // 403 y no 401: con 401 el navegador entiende que la sesión se perdió y redirige al login
        responderJson(['success' => false, 'message' => 'La contraseña actual no es correcta.'], 403);
    }
    if (!esClaveValida($nueva)) {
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

// RF-USR-02: el administrador consulta los usuarios, los busca por ID, nombre o email, los filtra por rol y los ordena por una columna
function listarUsuarios(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    if (!esListaPermitida($filtros['roles'], ['vecino', ...ROLES_GESTION])) {
        responderJson(['success' => false, 'message' => 'Elegí un rol válido.'], 400);
    }
    if (!esListaPermitida($filtros['estados'], ['Activo', 'Suspendido', 'Eliminado'])) {
        responderJson(['success' => false, 'message' => 'Elegí un estado válido.'], 400);
    }
    return Usuario::listar($bd, validarPedidoTabla($filtros, Usuario::ORDEN_LISTADO));
}

// RF-USR-02, RF-CUA-01, RF-OPE-01: alta de un empleado con una contraseña generada, que cambia en su primer inicio de sesión
function crearEmpleado(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    [$rol, $idInstalacion] = validarRolNuevo($bd, $idAdmin, $datos);
    // RF-ADM-02: el rol de administrador solo se asigna a un usuario que ya existe
    if ($rol === 'administrador') {
        responderJson(['success' => false, 'message' => 'El rol de administrador solo se asigna a un usuario existente.'], 400);
    }
    [$nombre, $email] = validarNombreEmail($datos);
    [$ci, $vencimiento] = validarDatosEmpleado($datos);
    $claveGenerada = generarClaveTemporal();

    try {
        $bd->beginTransaction();
        $idUsuario = Usuario::crear($bd, $nombre, $email);
        Usuario::establecerClave($bd, $idUsuario, $claveGenerada, true);
        Usuario::guardarDatosEmpleado($bd, $idUsuario, $ci, $vencimiento, $idAdmin);
        asignarRol($bd, $idUsuario, $rol, $idInstalacion);
        $bd->commit();
    } catch (PDOException $e) {
        $bd->rollBack();
        responderErrorGuardado($e, 'No se pudo crear el empleado.');
    }

    return ['idUsuario' => $idUsuario, 'claveGenerada' => $claveGenerada];
}

// datos de un usuario para su formulario de modificación
function obtenerUsuario(PDO $bd, int $idAdmin, int $idUsuario): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $usuario = Usuario::porId($bd, $idUsuario);
    if (!$usuario) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
    }
    return $usuario;
}

// RF-USR-02, RF-USR-04, RF-USR-05, RF-OPE-02: el administrador corrige los datos, la instalación del operario o asigna un rol de gestión
function modificarUsuario(PDO $bd, int $idAdmin, int $idUsuario, array $datos): void
{
    $actual = obtenerUsuario($bd, $idAdmin, $idUsuario);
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

    [$nombre, $email] = validarNombreEmail($datos);

    // RF-USR-05: un solo rol de gestión además de vecino, así que solo se asigna si todavía no tiene
    $rolNuevo = null;
    $idInstalacion = null;
    if ($actual['rolGestion'] === null && ($datos['rolGestion'] ?? '') !== '') {
        [$rolNuevo, $idInstalacion] = validarRolNuevo($bd, $idAdmin, $datos);
    }

    // RF-USR-04: CI y carné los carga o corrige un administrador, y son obligatorios para tener un rol de gestión
    $esEmpleado = $actual['esEmpleado'] || $rolNuevo !== null;
    if ($esEmpleado) {
        [$ci, $vencimiento] = validarDatosEmpleado($datos);
    }

    $nuevaInstalacion = null;
    if ($actual['rolGestion'] === 'operario' && (int) ($datos['idInstalacion'] ?? 0) !== $actual['idInstalacion']) {
        $nuevaInstalacion = validarInstalacion($bd, $datos);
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
            asignarRol($bd, $idUsuario, $rolNuevo, $idInstalacion);
        }
        $bd->commit();
    } catch (PDOException $e) {
        $bd->rollBack();
        responderErrorGuardado($e, 'No se pudieron guardar los cambios.');
    }
}

// RF-USR-02, RF-ADM-02, RF-CUA-01, RF-OPE-01: da un rol de gestión a un usuario activo y sin rol de gestión; todo rol de gestión es de un empleado, así que lleva CI y carné
function asignarRolGestion(PDO $bd, int $idAdmin, int $idUsuario, array $datos): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    // el rol de administrador lo da solo el raíz y el operario necesita una instalación que reciba operarios
    [$rol, $idInstalacion] = validarRolNuevo($bd, $idAdmin, $datos);
    $usuario = obtenerUsuario($bd, $idAdmin, $idUsuario);
    // RF-USR-05 y RF-USR-07: un solo rol de gestión, y solo para quien puede iniciar sesión
    if ($usuario['rolGestion'] !== null || $usuario['estado'] !== 'Activo') {
        responderJson(['success' => false, 'message' => 'Solo se puede asignar un rol a un usuario activo y sin rol de gestión.'], 409);
    }
    [$ci, $vencimiento] = validarDatosEmpleado($datos);
    // RF-USR-04: con el carné vencido quedaría suspendido, así que tiene que vencer hoy o después
    if ($vencimiento < Usuario::hoy($bd)) {
        responderJson(['success' => false, 'message' => 'El carné de salud está vencido: indicá una fecha de vencimiento de hoy en adelante.'], 400);
    }

    try {
        $bd->beginTransaction();
        Usuario::guardarDatosEmpleado($bd, $idUsuario, $ci, $vencimiento, $idAdmin);
        asignarRol($bd, $idUsuario, $rol, $idInstalacion);
        $bd->commit();
    } catch (PDOException $e) {
        $bd->rollBack();
        responderErrorGuardado($e, 'No se pudo asignar el rol.');
    }
}

// un correo o una cédula repetidos se informan como conflicto; cualquier otro error, como falla del servidor
function responderErrorGuardado(PDOException $e, string $mensaje): void
{
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        responderJson(['success' => false, 'message' => 'Ya existe otra cuenta con ese correo o esa cédula.'], 409);
    }
    error_log($e->getMessage());
    responderJson(['success' => false, 'message' => $mensaje], 500);
}

function validarNombreEmail(array $datos): array
{
    $nombre = trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');
    if (!esNombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!esEmailValido($email)) {
        responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }
    return [$nombre, $email];
}

// RF-USR-05, RF-ADM-02, RF-OPE-01: el rol de gestión a asignar y, para el operario, su instalación
function validarRolNuevo(PDO $bd, int $idAdmin, array $datos): array
{
    $rol = strtolower($datos['rolGestion'] ?? '');
    if (!in_array($rol, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol de gestión válido.'], 400);
    }
    // RF-ADM-02: solo el raíz da de alta administradores
    if ($rol === 'administrador') {
        exigirRaiz($bd, $idAdmin);
    }
    return [$rol, $rol === 'operario' ? validarInstalacion($bd, $datos) : null];
}

function validarInstalacion(PDO $bd, array $datos): int
{
    $idInstalacion = filter_var($datos['idInstalacion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idInstalacion === false || !Instalacion::existeActiva($bd, $idInstalacion)) {
        responderJson(['success' => false, 'message' => 'Indicá una instalación válida.'], 400);
    }
    return $idInstalacion;
}

function asignarRol(PDO $bd, int $idUsuario, string $rol, ?int $idInstalacion): void
{
    match ($rol) {
        'administrador' => Usuario::asignarAdministrador($bd, $idUsuario),
        'cuadrillero' => Usuario::asignarCuadrillero($bd, $idUsuario),
        'operario' => Usuario::asignarOperario($bd, $idUsuario, $idInstalacion),
    };
}

function validarDatosEmpleado(array $datos): array
{
    $ci = trim($datos['ci'] ?? '');
    $vencimiento = trim($datos['vencimientoCarne'] ?? '');
    if (!esCiValida($ci)) {
        responderJson(['success' => false, 'message' => 'La cédula debe tener 8 dígitos con el dígito verificador correcto.'], 400);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $vencimiento)) {
        responderJson(['success' => false, 'message' => 'Indicá el vencimiento del carné de salud (AAAA-MM-DD).'], 400);
    }
    return [$ci, $vencimiento];
}

// el administrador consulta todos los datos de un usuario
function obtenerDetalleUsuario(PDO $bd, int $idAdmin, int $idUsuario): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $detalle = Usuario::detalle($bd, $idUsuario);
    if (!$detalle) {
        responderJson(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
    }
    return $detalle;
}

// RF-CUA-02, RF-OPE-02: el administrador consulta los empleados por ID, nombre o CI, y los filtra por rol, si están trabajando o por instalación
function listarEmpleados(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $sonIds = array_filter($filtros['instalaciones'], fn($id) => is_string($id) && ctype_digit($id)) === $filtros['instalaciones'];
    if (!esListaPermitida($filtros['roles'], ['cuadrillero', 'operario']) || !esListaPermitida($filtros['trabajando'], ['0', '1']) || !$sonIds) {
        responderJson(['success' => false, 'message' => 'Algún filtro no es válido.'], 400);
    }
    return Usuario::listarEmpleados($bd, validarPedidoTabla($filtros, Usuario::ORDEN_EMPLEADOS));
}

// RF-ADM-03: cualquier administrador consulta a los administradores
function listarAdministradores(PDO $bd, int $idAdmin, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Usuario::listarAdministradores($bd, validarPedidoTabla($filtros, Usuario::ORDEN_ADMINISTRADORES));
}

// RF-ADM-03, RF-CUA-02, RF-OPE-02: listar los usuarios con un rol de gestión, con filtros
function listarUsuariosPorRol(PDO $bd, int $idAdmin, string $rol, array $filtros): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    $rolTabla = strtolower($rol);
    if (!in_array($rolTabla, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol de gestión válido.'], 400);
    }
    return Usuario::listarPorRol($bd, $rolTabla, $filtros);
}

// RF-USR-05, RF-ADM-03, RF-CUA-02, RF-OPE-02: revocar un rol de gestión
function revocarRol(PDO $bd, int $idAdmin, int $idUsuario): void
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
function cambiarInstalacionOperario(PDO $bd, int $idAdmin, int $idOperario, int $idInstalacion): void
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
function gestionarBaja(PDO $bd, int $idAdmin, int $idUsuario, string $accionBaja): void
{
    exigirRol($bd, $idAdmin, 'administrador');
    aplicarBaja($bd, $idUsuario, $accionBaja, $idAdmin);
}

// RF-USR-07: el propio usuario solicita su baja, con su contraseña como confirmación
function solicitarBajaPropia(PDO $bd, int $idUsuario, string $clave): void
{
    if (!Usuario::claveCorrecta($bd, $idUsuario, $clave)) {
        responderJson(['success' => false, 'message' => 'La contraseña no es correcta.'], 403);
    }
    aplicarBaja($bd, $idUsuario, 'eliminar', $idUsuario);
    cerrarSesion();
}

// el modificador queda registrado en el usuario: el administrador que hizo el cambio, o el propio usuario en su baja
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
