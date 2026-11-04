<?php
require_once __DIR__ . '/../core/pedido-tabla.php';
require_once __DIR__ . '/Ruta.php';

class Usuario
{
    public const ALIAS_ROL = ['administrador' => 'a', 'cuadrillero' => 'c', 'operario' => 'o'];
    public const TABLAS_ROL = ['administrador' => 'administrador', 'cuadrillero' => 'cuadrillero', 'operario' => 'operario'];
    public const FORMATO_FECHA_HORA = "'%d/%m/%Y %H:%i'";

    public static function porId(PDO $bd, int $id): ?array
    {
        $consulta = $bd->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado, u.cambio_clave_pendiente,
                    e.ci, e.vencimiento_carne_salud AS vencimientoIso,
                    DATE_FORMAT(e.vencimiento_carne_salud, '%d/%m/%Y') AS vencimientoCarne,
                    CASE WHEN a.id_usuario IS NOT NULL THEN 'administrador'
                         WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero'
                         WHEN o.id_usuario IS NOT NULL THEN 'operario' END AS rolGestion,
                    o.id_instalacion AS idInstalacion, COALESCE(a.es_raiz, FALSE) AS esRaiz
             FROM usuario u
             LEFT JOIN empleado e ON e.id_usuario = u.id_usuario
             LEFT JOIN administrador a ON a.id_usuario = u.id_usuario AND a.fecha_baja IS NULL
             LEFT JOIN cuadrillero c ON c.id_usuario = u.id_usuario AND c.fecha_baja IS NULL
             LEFT JOIN operario o ON o.id_usuario = u.id_usuario AND o.fecha_baja IS NULL
             WHERE u.id_usuario = ?"
        );
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        if (!$fila) {
            return null;
        }

        $fila['esEmpleado'] = $fila['ci'] !== null;
        $fila['esRaiz'] = (bool) $fila['esRaiz'];
        $fila['advertenciaCarne'] = null;
        // RF-USR-02: los días que le quedan al carné si vence dentro de 30 días, o null
        $fila['diasCarne'] = null;
        if ($fila['vencimientoIso'] !== null) {
            // se cuenta desde hoy a las 00:00, como la fecha de vencimiento: con la hora actual, el que vence mañana daría 0 días
            $diasRestantes = (int) (new DateTime('today'))->diff(new DateTime($fila['vencimientoIso']))->format('%r%a');
            if ($diasRestantes >= 0 && $diasRestantes <= 30) {
                $fila['diasCarne'] = $diasRestantes;
                $fila['advertenciaCarne'] = "El carné de salud vence en $diasRestantes día(s).";
            }
        }
        return $fila;
    }

    // todos los datos de un usuario para su detalle, nunca la contraseña: fechas de la cuenta, quién modificó cada parte, datos del rol e historial de roles
    public static function detalle(PDO $bd, int $id): ?array
    {
        $usuario = self::porId($bd, $id);
        if (!$usuario) {
            return null;
        }
        // copia local porque PHP no interpola constantes dentro del SQL
        $formato = self::FORMATO_FECHA_HORA;
        $consulta = $bd->prepare(
            "SELECT DATE_FORMAT(u.fecha_creacion, $formato) AS fechaCreacion,
                    DATE_FORMAT(u.fecha_ultimo_acceso, $formato) AS ultimoAcceso,
                    DATE_FORMAT(u.fecha_baja, $formato) AS fechaBaja,
                    DATE_FORMAT(u.fecha_modificacion, $formato) AS cuentaModificada, mu.id_usuario AS idModificadorCuenta, mu.nombre AS modificadorCuenta,
                    DATE_FORMAT(e.fecha_modificacion, $formato) AS empleadoModificado, me.id_usuario AS idModificadorEmpleado, me.nombre AS modificadorEmpleado,
                    e.vencimiento_carne_salud < CURDATE() AS carneVencido,
                    c.esta_trabajando AS estaTrabajando, i.nombre AS instalacion,
                    DATE_FORMAT(o.fecha_modificacion, $formato) AS operarioModificado, mo.id_usuario AS idModificadorOperario, mo.nombre AS modificadorOperario
             FROM usuario u
             LEFT JOIN usuario mu ON mu.id_usuario = u.id_usuario_modificacion
             LEFT JOIN empleado e ON e.id_usuario = u.id_usuario
             LEFT JOIN usuario me ON me.id_usuario = e.id_usuario_modificacion
             LEFT JOIN cuadrillero c ON c.id_usuario = u.id_usuario AND c.fecha_baja IS NULL
             LEFT JOIN operario o ON o.id_usuario = u.id_usuario AND o.fecha_baja IS NULL
             LEFT JOIN instalacion i ON i.id_instalacion = o.id_instalacion
             LEFT JOIN usuario mo ON mo.id_usuario = o.id_usuario_modificacion
             WHERE u.id_usuario = ?"
        );
        $consulta->execute([$id]);
        $extra = $consulta->fetch();

        // RF-ADM-02, RF-CUA-01, RF-OPE-01: cada rol que tuvo, con su alta y su baja (sin baja si sigue vigente)
        $roles = $bd->prepare(
            "SELECT 'administrador' AS rol, es_raiz AS esRaiz, DATE_FORMAT(fecha_alta, $formato) AS fechaAlta, DATE_FORMAT(fecha_baja, $formato) AS fechaBaja, fecha_alta AS orden
             FROM administrador WHERE id_usuario = ?
             UNION ALL
             SELECT 'cuadrillero', FALSE, DATE_FORMAT(fecha_alta, $formato), DATE_FORMAT(fecha_baja, $formato), fecha_alta FROM cuadrillero WHERE id_usuario = ?
             UNION ALL
             SELECT 'operario', FALSE, DATE_FORMAT(fecha_alta, $formato), DATE_FORMAT(fecha_baja, $formato), fecha_alta FROM operario WHERE id_usuario = ?
             ORDER BY orden DESC"
        );
        $roles->execute([$id, $id, $id]);

        return [
            ...$usuario,
            ...$extra,
            'carneVencido' => (bool) $extra['carneVencido'],
            'estaTrabajando' => $extra['estaTrabajando'] === null ? null : (bool) $extra['estaTrabajando'],
            'cambio_clave_pendiente' => (bool) $usuario['cambio_clave_pendiente'],
            'roles' => array_map(fn($r) => ['rol' => $r['rol'], 'esRaiz' => (bool) $r['esRaiz'], 'fechaAlta' => $r['fechaAlta'], 'fechaBaja' => $r['fechaBaja']], $roles->fetchAll()),
        ];
    }

    // columnas por las que se puede ordenar el listado de usuarios
    public const ORDEN_LISTADO = [
        'id' => 'u.id_usuario',
        'nombre' => 'u.nombre',
        'email' => 'u.email',
        'rol' => "CASE WHEN a.id_usuario IS NOT NULL THEN 'administrador' WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero'
                       WHEN o.id_usuario IS NOT NULL THEN 'operario' ELSE 'vecino' END",
        'estado' => 'u.estado',
        'alta' => 'u.fecha_creacion',
        'baja' => 'u.fecha_baja',
    ];

    // RF-USR-02: usuarios por ID, nombre o email, por roles ('vecino' = sin rol de gestión) y por estados; devuelve el tramo pedido y una fila de más, que avisa que quedan otras
    public static function listar(PDO $bd, array $filtros): array
    {
        $condiciones = ['TRUE'];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condiciones[] = '(u.id_usuario = ? OR u.nombre LIKE ? OR u.email LIKE ?)';
            array_push($valores, ctype_digit($filtros['texto']) ? (int) $filtros['texto'] : 0, "%{$filtros['texto']}%", "%{$filtros['texto']}%");
        }
        $condicionesRol = array_map(
            fn($rol) => $rol === 'vecino'
                ? '(a.id_usuario IS NULL AND c.id_usuario IS NULL AND o.id_usuario IS NULL)'
                : self::ALIAS_ROL[$rol] . '.id_usuario IS NOT NULL',
            $filtros['roles']
        );
        if ($condicionesRol) {
            $condiciones[] = '(' . implode(' OR ', $condicionesRol) . ')';
        }
        if ($filtros['estados']) {
            $condiciones[] = 'u.estado IN (' . implode(', ', array_fill(0, count($filtros['estados']), '?')) . ')';
            array_push($valores, ...$filtros['estados']);
        }


        $consulta = $bd->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado,
                    DATE_FORMAT(u.fecha_creacion, '%d/%m/%Y') AS fechaCreacion,
                    DATE_FORMAT(u.fecha_baja, '%d/%m/%Y') AS fechaBaja,
                    CASE WHEN a.id_usuario IS NOT NULL THEN 'administrador'
                         WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero'
                         WHEN o.id_usuario IS NOT NULL THEN 'operario' END AS rolGestion,
                    COALESCE(a.es_raiz, FALSE) AS esRaiz
             FROM usuario u
             LEFT JOIN administrador a ON a.id_usuario = u.id_usuario AND a.fecha_baja IS NULL
             LEFT JOIN cuadrillero c ON c.id_usuario = u.id_usuario AND c.fecha_baja IS NULL
             LEFT JOIN operario o ON o.id_usuario = u.id_usuario AND o.fecha_baja IS NULL
             WHERE " . implode(' AND ', $condiciones) . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'u.id_usuario')
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'esRaiz' => (bool) $f['esRaiz']], $consulta->fetchAll());
    }

    // el modificador es el propio usuario cuando edita su perfil, o el administrador que lo editó
    public static function actualizarDatos(PDO $bd, int $id, string $nombre, string $email, int $idModificador): void
    {
        $bd->prepare(
            'UPDATE usuario SET nombre = ?, email = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([$nombre, $email, $idModificador, $id]);
    }

    public static function claveCorrecta(PDO $bd, int $id, string $clave): bool
    {
        $consulta = $bd->prepare('SELECT contrasenia_hash, salt FROM usuario WHERE id_usuario = ?');
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        return $fila && hash_equals($fila['contrasenia_hash'], calcularHashClave($clave, $fila['salt']));
    }

    public static function cambiarClave(PDO $bd, int $id, string $claveNueva): void
    {
        $salt = generarSalt();
        $bd->prepare(
            'UPDATE usuario SET contrasenia_hash = ?, salt = ?, cambio_clave_pendiente = FALSE,
             fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([calcularHashClave($claveNueva, $salt), $salt, $id, $id]);
    }

    // RF-USR-03: se actualiza en cada inicio de sesión exitoso
    public static function registrarAcceso(PDO $bd, int $id): void
    {
        $bd->prepare('UPDATE usuario SET fecha_ultimo_acceso = NOW() WHERE id_usuario = ?')->execute([$id]);
    }

    // RF-USR-04: el carné vencido solo cuenta para quien hoy es empleado (cuadrillero u operario); RF-USR-05: quien perdió el rol conserva
    // su carné guardado, pero sigue entrando como vecino aunque haya vencido
    public static function carneVencido(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare(
            'SELECT e.vencimiento_carne_salud < CURDATE() AS vencido FROM empleado e
             WHERE e.id_usuario = ?
               AND (EXISTS (SELECT 1 FROM cuadrillero c WHERE c.id_usuario = e.id_usuario AND c.fecha_baja IS NULL)
                    OR EXISTS (SELECT 1 FROM operario o WHERE o.id_usuario = e.id_usuario AND o.fecha_baja IS NULL))'
        );
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        return $fila && (bool) $fila['vencido'];
    }

    // RF-USR-04: el carné vencido suspende al empleado hasta que un administrador lo actualice
    public static function suspenderPorCarneVencido(PDO $bd, int $id): void
    {
        $bd->prepare("UPDATE usuario SET estado = 'Suspendido' WHERE id_usuario = ? AND estado = 'Activo'")->execute([$id]);
    }

    // 'administrador' | 'cuadrillero' | 'operario' | null; ningún usuario tiene más de uno (regla de negocio)
    public static function rolGestion(PDO $bd, int $id): ?string
    {
        $consulta = $bd->prepare(
            "SELECT CASE WHEN a.id_usuario IS NOT NULL THEN 'administrador'
                         WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero'
                         WHEN o.id_usuario IS NOT NULL THEN 'operario' END AS rol
             FROM usuario u
             LEFT JOIN administrador a ON a.id_usuario = u.id_usuario AND a.fecha_baja IS NULL
             LEFT JOIN cuadrillero c ON c.id_usuario = u.id_usuario AND c.fecha_baja IS NULL
             LEFT JOIN operario o ON o.id_usuario = u.id_usuario AND o.fecha_baja IS NULL
             WHERE u.id_usuario = ?"
        );
        $consulta->execute([$id]);
        return $consulta->fetchColumn() ?: null;
    }

    // RF-REP-01: usuarios no eliminados con un rol de gestión vigente (administrador, cuadrillero u operario)
    public static function cantidadEmpleados(PDO $bd): int
    {
        $tieneRol = array_map(fn($tabla) => "EXISTS (SELECT 1 FROM $tabla r WHERE r.id_usuario = u.id_usuario AND r.fecha_baja IS NULL)", self::TABLAS_ROL);
        return (int) $bd->query("SELECT COUNT(*) FROM usuario u WHERE u.estado <> 'Eliminado' AND (" . implode(' OR ', $tieneRol) . ')')->fetchColumn();
    }

    public static function esRaiz(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare('SELECT es_raiz FROM administrador WHERE id_usuario = ?');
        $consulta->execute([$id]);
        return (bool) $consulta->fetchColumn();
    }

    // RF-USR-05, RF-USR-07: ruta_cuadrillero cubre incidencias y rutas, y cuenta la ruta programada (también la que ya salió y tiene frecuencia)
    // o en curso; el operario no tiene tabla equivalente y no se bloquea
    public static function tieneAsignacionActiva(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare(
            'SELECT 1 FROM ruta_cuadrillero rc JOIN ruta r ON r.id_ruta = rc.id_ruta
             WHERE rc.id_cuadrillero = ? AND ' . Ruta::SQL_ACTIVA . ' LIMIT 1'
        );
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }

    public static function crear(PDO $bd, string $nombre, string $email): int
    {
        $bd->prepare('INSERT INTO usuario (nombre, email, contrasenia_hash, salt) VALUES (?, ?, ?, ?)')
            ->execute([$nombre, $email, '', '']);
        return (int) $bd->lastInsertId();
    }

    public static function establecerClave(PDO $bd, int $id, string $clave, bool $cambioPendiente): void
    {
        $salt = generarSalt();
        $bd->prepare('UPDATE usuario SET contrasenia_hash = ?, salt = ?, cambio_clave_pendiente = ? WHERE id_usuario = ?')
            ->execute([calcularHashClave($clave, $salt), $salt, (int) $cambioPendiente, $id]);
    }

    public static function esEmpleado(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare('SELECT 1 FROM empleado WHERE id_usuario = ?');
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }

    // crea la fila de empleado si no existe, o actualiza CI y carné si ya existe
    public static function guardarDatosEmpleado(PDO $bd, int $id, string $ci, string $vencimiento, int $idModificador): void
    {
        if (self::esEmpleado($bd, $id)) {
            $bd->prepare(
                'UPDATE empleado SET ci = ?, vencimiento_carne_salud = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
            )->execute([$ci, $vencimiento, $idModificador, $id]);
        } else {
            $bd->prepare('INSERT INTO empleado (id_usuario, ci, vencimiento_carne_salud) VALUES (?, ?, ?)')
                ->execute([$id, $ci, $vencimiento]);
        }
    }

    // cada rol tiene una fila por usuario: si ya lo tuvo y se le revocó, la misma fila se vuelve a dar de alta
    public static function asignarAdministrador(PDO $bd, int $id): void
    {
        $bd->prepare(
            'INSERT INTO administrador (id_usuario) VALUES (?) ON DUPLICATE KEY UPDATE fecha_alta = NOW(), fecha_baja = NULL'
        )->execute([$id]);
    }

    public static function asignarCuadrillero(PDO $bd, int $id): void
    {
        $bd->prepare(
            'INSERT INTO cuadrillero (id_usuario) VALUES (?)
             ON DUPLICATE KEY UPDATE esta_trabajando = FALSE, fecha_alta = NOW(), fecha_baja = NULL'
        )->execute([$id]);
    }

    public static function asignarOperario(PDO $bd, int $id, int $idInstalacion): void
    {
        $bd->prepare(
            'INSERT INTO operario (id_usuario, id_instalacion) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE id_instalacion = ?, fecha_alta = NOW(), fecha_baja = NULL'
        )->execute([$id, $idInstalacion, $idInstalacion]);
    }

    public static function cambiarInstalacionOperario(PDO $bd, int $id, int $idInstalacion, int $idAdmin): void
    {
        $bd->prepare(
            'UPDATE operario SET id_instalacion = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([$idInstalacion, $idAdmin, $id]);
    }

    // RF-USR-05: revoca el rol de gestión; el usuario sigue existiendo con su rol vecino
    public static function revocarRolGestion(PDO $bd, int $id, string $rol): void
    {
        $tabla = self::TABLAS_ROL[$rol];
        $bd->prepare("UPDATE $tabla SET fecha_baja = NOW() WHERE id_usuario = ?")->execute([$id]);
    }

    // fecha de hoy (AAAA-MM-DD) según la base, la misma con la que se calculan los días que le quedan al carné
    public static function hoy(PDO $bd): string
    {
        return $bd->query('SELECT CURDATE()')->fetchColumn();
    }

    // columnas por las que se puede ordenar el listado de empleados
    public const ORDEN_EMPLEADOS = [
        'id' => 'u.id_usuario',
        'nombre' => 'u.nombre',
        'ci' => 'e.ci',
        'rol' => "CASE WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero' ELSE 'operario' END",
        'instalacion' => 'i.nombre',
        'trabajando' => 'c.esta_trabajando',
        'carne' => 'e.vencimiento_carne_salud',
        'estado' => 'u.estado',
    ];

    // RF-CUA-02, RF-OPE-02: cuadrilleros y operarios no eliminados por ID, nombre o CI y por rol; si está trabajando filtra solo a los cuadrilleros y la instalación solo a los operarios
    public static function listarEmpleados(PDO $bd, array $filtros): array
    {
        $condiciones = ["u.estado <> 'Eliminado'"];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condiciones[] = '(u.id_usuario = ? OR u.nombre LIKE ? OR e.ci LIKE ?)';
            array_push($valores, ctype_digit($filtros['texto']) ? (int) $filtros['texto'] : 0, "%{$filtros['texto']}%", "%{$filtros['texto']}%");
        }

        // una condición por rol pedido (o por los dos, sin rol marcado), cada una con el filtro propio de ese rol
        $porRol = [];
        $filtroDelRol = ['cuadrillero' => ['c.esta_trabajando', $filtros['trabajando']], 'operario' => ['o.id_instalacion', $filtros['instalaciones']]];
        foreach ($filtros['roles'] ?: ['cuadrillero', 'operario'] as $rol) {
            [$columna, $elegidos] = $filtroDelRol[$rol];
            $condicion = self::ALIAS_ROL[$rol] . '.id_usuario IS NOT NULL';
            if ($elegidos) {
                $condicion .= " AND $columna IN (" . implode(', ', array_fill(0, count($elegidos), '?')) . ')';
                array_push($valores, ...array_map('intval', $elegidos));
            }
            $porRol[] = "($condicion)";
        }
        $condiciones[] = '(' . implode(' OR ', $porRol) . ')';

        $consulta = $bd->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado, e.ci,
                    DATE_FORMAT(e.vencimiento_carne_salud, '%d/%m/%Y') AS vencimientoCarne,
                    DATEDIFF(e.vencimiento_carne_salud, CURDATE()) AS diasCarne,
                    CASE WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero' ELSE 'operario' END AS rol,
                    c.esta_trabajando AS estaTrabajando, i.nombre AS instalacion
             FROM usuario u
             JOIN empleado e ON e.id_usuario = u.id_usuario
             LEFT JOIN cuadrillero c ON c.id_usuario = u.id_usuario AND c.fecha_baja IS NULL
             LEFT JOIN operario o ON o.id_usuario = u.id_usuario AND o.fecha_baja IS NULL
             LEFT JOIN instalacion i ON i.id_instalacion = o.id_instalacion
             WHERE " . implode(' AND ', $condiciones) . formatearOrdenTramo(self::ORDEN_EMPLEADOS, $filtros, 'u.id_usuario')
        );
        $consulta->execute($valores);
        return array_map(
            fn($f) => [...$f, 'estaTrabajando' => $f['estaTrabajando'] === null ? null : (bool) $f['estaTrabajando']],
            $consulta->fetchAll()
        );
    }

    // columnas por las que se puede ordenar el listado de administradores
    public const ORDEN_ADMINISTRADORES = [
        'id' => 'u.id_usuario',
        'nombre' => 'u.nombre',
        'email' => 'u.email',
        'ci' => 'e.ci',
        'alta' => 'a.fecha_alta',
        'estado' => 'u.estado',
    ];

    // RF-ADM-03: administradores con rol vigente y no eliminados, por ID, nombre o email
    public static function listarAdministradores(PDO $bd, array $filtros): array
    {
        $condicion = '';
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condicion = 'AND (u.id_usuario = ? OR u.nombre LIKE ? OR u.email LIKE ?)';
            $valores = [ctype_digit($filtros['texto']) ? (int) $filtros['texto'] : 0, "%{$filtros['texto']}%", "%{$filtros['texto']}%"];
        }
        $consulta = $bd->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado, e.ci, a.es_raiz AS esRaiz,
                    DATE_FORMAT(a.fecha_alta, '%d/%m/%Y %H:%i') AS fechaAlta
             FROM administrador a
             JOIN usuario u ON u.id_usuario = a.id_usuario
             JOIN empleado e ON e.id_usuario = a.id_usuario
             WHERE a.fecha_baja IS NULL AND u.estado <> 'Eliminado' $condicion" . formatearOrdenTramo(self::ORDEN_ADMINISTRADORES, $filtros, 'u.id_usuario')
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'esRaiz' => (bool) $f['esRaiz']], $consulta->fetchAll());
    }

    // filtros: id, nombre, ci y, según el rol, esta_trabajando (cuadrillero) o id_instalacion (operario)
    public static function listarPorRol(PDO $bd, string $rol, array $filtros): array
    {
        $extra = $rol === 'cuadrillero' ? ', r.esta_trabajando' : ($rol === 'operario' ? ', r.id_instalacion' : '');
        $tabla = self::TABLAS_ROL[$rol];

        $condiciones = ['r.fecha_baja IS NULL'];
        $valores = [];
        if (!empty($filtros['id'])) {
            $condiciones[] = 'u.id_usuario = ?';
            $valores[] = (int) $filtros['id'];
        }
        if (!empty($filtros['nombre'])) {
            $condiciones[] = 'u.nombre LIKE ?';
            $valores[] = '%' . $filtros['nombre'] . '%';
        }
        if (!empty($filtros['ci'])) {
            $condiciones[] = 'e.ci = ?';
            $valores[] = $filtros['ci'];
        }
        if ($rol === 'cuadrillero' && isset($filtros['estaTrabajando'])) {
            $condiciones[] = 'r.esta_trabajando = ?';
            $valores[] = (bool) $filtros['estaTrabajando'];
        }
        if ($rol === 'operario' && !empty($filtros['idInstalacion'])) {
            $condiciones[] = 'r.id_instalacion = ?';
            $valores[] = (int) $filtros['idInstalacion'];
        }

        $sql = "SELECT u.id_usuario, u.nombre, u.email, e.ci,
                       DATE_FORMAT(e.vencimiento_carne_salud, '%d/%m/%Y') AS vencimientoCarne,
                       r.fecha_alta $extra
                FROM $tabla r
                JOIN usuario u ON u.id_usuario = r.id_usuario
                JOIN empleado e ON e.id_usuario = r.id_usuario
                WHERE " . implode(' AND ', $condiciones) . ' ORDER BY u.nombre';
        $consulta = $bd->prepare($sql);
        $consulta->execute($valores);
        return $consulta->fetchAll();
    }

    // RF-USR-07: la baja definitiva también registra su fecha
    public static function establecerEstado(PDO $bd, int $id, string $estado, int $idModificador): void
    {
        $fechaBaja = $estado === 'Eliminado' ? ', fecha_baja = NOW()' : '';
        $bd->prepare(
            "UPDATE usuario SET estado = ?$fechaBaja, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?"
        )->execute([$estado, $idModificador, $id]);
    }

    // RF-OPE-01: instalación a la que pertenece el operario activo, o null si no lo es
    public static function instalacionOperario(PDO $bd, int $id): ?int
    {
        $consulta = $bd->prepare('SELECT id_instalacion FROM operario WHERE id_usuario = ? AND fecha_baja IS NULL');
        $consulta->execute([$id]);
        $idInstalacion = $consulta->fetchColumn();
        return $idInstalacion === false ? null : (int) $idInstalacion;
    }
}
