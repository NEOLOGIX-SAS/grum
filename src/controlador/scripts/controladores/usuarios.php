<?php
// módulo de usuarios y accesos (RF-USR, RF-ADM, RF-CUA, RF-OPE): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../modelos/Usuario.php';
require_once __DIR__ . '/../modelos/Instalacion.php';

const ROLES_GESTION = ['administrador', 'cuadrillero', 'operario'];

// el rol de sesión siempre es 'vecino' (RF-USR-03); estas funciones consultan el rol de gestión real en la base
function usuarios_exigirAdmin(PDO $bd, int $idUsuario): void
{
    if (Usuario::rolGestion($bd, $idUsuario) !== 'administrador') {
        responderJson(['success' => false, 'message' => 'No tenés permiso para hacer esto.'], 403);
    }
}

function usuarios_exigirRaiz(PDO $bd, int $idUsuario): void
{
    usuarios_exigirAdmin($bd, $idUsuario);
    if (!Usuario::esRaiz($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'Solo el administrador raíz puede hacer esto.'], 403);
    }
}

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
    usuarios_exigirAdmin($bd, $idAdmin);
    if ($rol !== '' && $rol !== 'vecino' && !in_array($rol, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol válido.'], 400);
    }
    return Usuario::listar($bd, $texto, $rol);
}

// RF-USR-02, RF-CUA-01, RF-OPE-01, RF-ADM-02: dar de alta un rol de gestión, nuevo o sobre un usuario existente
function usuarios_asignarRolGestion(PDO $bd, int $idAdmin, array $datos): array
{
    $rolGestion = $datos['rolGestion'] ?? '';
    $rolTabla = strtolower($rolGestion);
    if (!in_array($rolTabla, ROLES_GESTION, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un rol de gestión válido.'], 400);
    }

    // RF-ADM-02: solo el raíz da de alta administradores; el resto de los roles los da cualquier administrador
    if ($rolTabla === 'administrador') {
        usuarios_exigirRaiz($bd, $idAdmin);
    } else {
        usuarios_exigirAdmin($bd, $idAdmin);
    }

    $idInstalacion = null;
    if ($rolTabla === 'operario') {
        $idInstalacion = filter_var($datos['idInstalacion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idInstalacion === false || !Instalacion::existeActiva($bd, $idInstalacion)) {
            responderJson(['success' => false, 'message' => 'Indicá una instalación válida.'], 400);
        }
    }

    $idUsuarioExistente = filter_var($datos['idUsuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    // RF-ADM-02: al administrador solo se le asigna el rol a un usuario que ya existe, nunca se crea la cuenta acá
    if ($idUsuarioExistente === false && $rolTabla === 'administrador') {
        responderJson(['success' => false, 'message' => 'Indicá el usuario al que se le asigna el rol de administrador.'], 400);
    }

    $claveGenerada = null;
    if ($idUsuarioExistente !== false) {
        $idUsuario = $idUsuarioExistente;
        $actual = Usuario::porId($bd, $idUsuario);
        if (!$actual) {
            responderJson(['success' => false, 'message' => 'No existe un usuario con ese ID.'], 404);
        }
        if ($actual['rolGestion'] !== null) {
            // RF-USR-05: como máximo un rol de gestión además de vecino
            responderJson(['success' => false, 'message' => 'Ese usuario ya tiene un rol de gestión asignado.'], 409);
        }
        usuarios_guardarDatosEmpleado($bd, $idUsuario, $actual, $datos, $idAdmin);
    } else {
        $idUsuario = usuarios_crearUsuarioEmpleado($bd, $datos, $idAdmin);
        $claveGenerada = generarClaveTemporal();
        Usuario::establecerClave($bd, $idUsuario, $claveGenerada, true);
    }

    match ($rolTabla) {
        'administrador' => Usuario::asignarAdministrador($bd, $idUsuario),
        'cuadrillero' => Usuario::asignarCuadrillero($bd, $idUsuario),
        'operario' => Usuario::asignarOperario($bd, $idUsuario, $idInstalacion),
    };

    return ['idUsuario' => $idUsuario, 'claveGenerada' => $claveGenerada];
}

// datos de empleado para un usuario NUEVO: nombre, email y CI/carné son obligatorios acá
function usuarios_crearUsuarioEmpleado(PDO $bd, array $datos, int $idAdmin): int
{
    $nombre = trim($datos['nombre'] ?? '');
    $email = trim($datos['email'] ?? '');
    if (!nombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!emailValido($email)) {
        responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }
    [$ci, $vencimiento] = usuarios_validarDatosEmpleado($datos);

    try {
        $idUsuario = Usuario::crear($bd, $nombre, $email);
        Usuario::guardarDatosEmpleado($bd, $idUsuario, $ci, $vencimiento, $idAdmin);
        return $idUsuario;
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ya existe una cuenta con ese correo o esa cédula.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo crear el usuario.'], 500);
    }
}

// datos de empleado para un usuario EXISTENTE: CI/carné solo si le faltan, y puede editar nombre y email
function usuarios_guardarDatosEmpleado(PDO $bd, int $idUsuario, array $actual, array $datos, int $idAdmin): void
{
    $nombre = trim($datos['nombre'] ?? $actual['nombre']);
    $email = trim($datos['email'] ?? $actual['email']);
    if (!nombreValido($nombre)) {
        responderJson(['success' => false, 'message' => 'El nombre solo puede tener letras y espacios.'], 400);
    }
    if (!emailValido($email)) {
        responderJson(['success' => false, 'message' => 'Ingresá un correo electrónico válido.'], 400);
    }
    try {
        Usuario::actualizarDatos($bd, $idUsuario, $nombre, $email, $idAdmin);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ese correo ya está registrado en otra cuenta.'], 409);
        }
        throw $e;
    }

    if ($actual['esEmpleado']) {
        return;
    }
    [$ci, $vencimiento] = usuarios_validarDatosEmpleado($datos);
    try {
        Usuario::guardarDatosEmpleado($bd, $idUsuario, $ci, $vencimiento, $idAdmin);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            responderJson(['success' => false, 'message' => 'Ya existe un empleado con esa cédula.'], 409);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudieron guardar los datos de empleado.'], 500);
    }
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

// RF-ADM-03, RF-CUA-02, RF-OPE-02: listar los usuarios con un rol de gestión, con filtros
function usuarios_listarPorRol(PDO $bd, int $idAdmin, string $rol, array $filtros): array
{
    usuarios_exigirAdmin($bd, $idAdmin);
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
        usuarios_exigirRaiz($bd, $idAdmin);
    } else {
        usuarios_exigirAdmin($bd, $idAdmin);
    }
    if (Usuario::tieneAsignacionActiva($bd, $idUsuario)) {
        responderJson(['success' => false, 'message' => 'No se puede revocar el rol: tiene una incidencia o ruta activa asignada.'], 409);
    }
    Usuario::revocarRolGestion($bd, $idUsuario, $rol);
}

// RF-OPE-02
function usuarios_cambiarInstalacionOperario(PDO $bd, int $idAdmin, int $idOperario, int $idInstalacion): void
{
    usuarios_exigirAdmin($bd, $idAdmin);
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
    usuarios_exigirAdmin($bd, $idAdmin);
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
