<?php
class Usuario
{
    public static function porId(PDO $bd, int $id): ?array
    {
        $consulta = $bd->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado, u.cambio_clave_pendiente,
                    e.ci, e.vencimiento_carne_salud AS vencimientoCrudo,
                    DATE_FORMAT(e.vencimiento_carne_salud, '%d/%m/%Y') AS vencimientoCarne,
                    CASE WHEN a.id_usuario IS NOT NULL THEN 'administrador'
                         WHEN c.id_usuario IS NOT NULL THEN 'cuadrillero'
                         WHEN o.id_usuario IS NOT NULL THEN 'operario' END AS rolGestion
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
        $fila['advertenciaCarne'] = null;
        if ($fila['vencimientoCrudo'] !== null) {
            // RF-USR-02: avisar si el carné vence dentro de 30 días
            $diasRestantes = (int) (new DateTime())->diff(new DateTime($fila['vencimientoCrudo']))->format('%r%a');
            if ($diasRestantes >= 0 && $diasRestantes <= 30) {
                $fila['advertenciaCarne'] = "El carné de salud vence en $diasRestantes día(s).";
            }
        }
        unset($fila['vencimientoCrudo']);
        return $fila;
    }

    // RF-USR-02: filtro por ID (si es numérico), nombre o email
    public static function buscar(PDO $bd, string $texto): array
    {
        $consulta = $bd->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado, e.ci IS NOT NULL AS esEmpleado
             FROM usuario u LEFT JOIN empleado e ON e.id_usuario = u.id_usuario
             WHERE u.id_usuario = ? OR u.nombre LIKE ? OR u.email LIKE ?
             ORDER BY u.nombre LIMIT 20"
        );
        $consulta->execute([ctype_digit($texto) ? (int) $texto : 0, "%$texto%", "%$texto%"]);
        return array_map(fn($f) => [...$f, 'esEmpleado' => (bool) $f['esEmpleado']], $consulta->fetchAll());
    }

    public static function actualizarDatos(PDO $bd, int $id, string $nombre, string $email): void
    {
        $bd->prepare(
            'UPDATE usuario SET nombre = ?, email = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([$nombre, $email, $id, $id]);
    }

    public static function claveCorrecta(PDO $bd, int $id, string $clave): bool
    {
        $consulta = $bd->prepare('SELECT contrasenia_hash, salt FROM usuario WHERE id_usuario = ?');
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        return $fila && hash_equals($fila['contrasenia_hash'], hashClave($clave, $fila['salt']));
    }

    public static function cambiarClave(PDO $bd, int $id, string $claveNueva): void
    {
        $salt = generarSalt();
        $bd->prepare(
            'UPDATE usuario SET contrasenia_hash = ?, salt = ?, cambio_clave_pendiente = FALSE,
             fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([hashClave($claveNueva, $salt), $salt, $id, $id]);
    }

    // RF-USR-03: se actualiza en cada inicio de sesión exitoso
    public static function registrarAcceso(PDO $bd, int $id): void
    {
        $bd->prepare('UPDATE usuario SET fecha_ultimo_acceso = NOW() WHERE id_usuario = ?')->execute([$id]);
    }

    public static function carneVencido(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare('SELECT vencimiento_carne_salud < CURDATE() AS vencido FROM empleado WHERE id_usuario = ?');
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

    public static function esRaiz(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare('SELECT es_raiz FROM administrador WHERE id_usuario = ?');
        $consulta->execute([$id]);
        return (bool) $consulta->fetchColumn();
    }

    // RF-USR-05 / RF-USR-07: una incidencia se resuelve mediante una ruta, así que revisar ruta_cuadrillero
    // alcanza para los dos casos. No hay una tabla equivalente para detectar una asignación futura de un
    // operario, así que para ese rol esta función no encuentra nada y no bloquea (limitación del modelo).
    public static function tieneAsignacionActiva(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare(
            'SELECT 1 FROM ruta_cuadrillero rc JOIN ruta r ON r.id_ruta = rc.id_ruta
             WHERE rc.id_cuadrillero = ? AND r.ultima_finalizacion IS NULL LIMIT 1'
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
            ->execute([hashClave($clave, $salt), $salt, $cambioPendiente, $id]);
    }

    public static function esEmpleado(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare('SELECT 1 FROM empleado WHERE id_usuario = ?');
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }

    // crea la fila de empleado si no existe, o actualiza CI y carné si ya existe
    public static function guardarDatosEmpleado(PDO $bd, int $id, string $ci, string $vencimiento): void
    {
        if (self::esEmpleado($bd, $id)) {
            $bd->prepare(
                'UPDATE empleado SET ci = ?, vencimiento_carne_salud = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
            )->execute([$ci, $vencimiento, $id, $id]);
        } else {
            $bd->prepare('INSERT INTO empleado (id_usuario, ci, vencimiento_carne_salud) VALUES (?, ?, ?)')
                ->execute([$id, $ci, $vencimiento]);
        }
    }

    public static function asignarAdministrador(PDO $bd, int $id): void
    {
        $bd->prepare('INSERT INTO administrador (id_usuario) VALUES (?)')->execute([$id]);
    }

    public static function asignarCuadrillero(PDO $bd, int $id): void
    {
        $bd->prepare('INSERT INTO cuadrillero (id_usuario) VALUES (?)')->execute([$id]);
    }

    public static function asignarOperario(PDO $bd, int $id, int $idInstalacion): void
    {
        $bd->prepare('INSERT INTO operario (id_usuario, id_instalacion) VALUES (?, ?)')->execute([$id, $idInstalacion]);
    }

    public static function cambiarInstalacionOperario(PDO $bd, int $id, int $idInstalacion, int $idAdmin): void
    {
        $bd->prepare(
            'UPDATE operario SET id_instalacion = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_usuario = ?'
        )->execute([$idInstalacion, $idAdmin, $id]);
    }

    // RF-USR-05: revoca el rol de gestión; el usuario sigue existiendo con su rol Vecino
    public static function revocarRolGestion(PDO $bd, int $id, string $rol): void
    {
        $tabla = ['administrador' => 'administrador', 'cuadrillero' => 'cuadrillero', 'operario' => 'operario'][$rol];
        $bd->prepare("UPDATE $tabla SET fecha_baja = NOW() WHERE id_usuario = ?")->execute([$id]);
    }

    // filtros: id, nombre, ci y, según el rol, esta_trabajando (cuadrillero) o id_instalacion (operario)
    public static function listarPorRol(PDO $bd, string $rol, array $filtros): array
    {
        $extra = $rol === 'cuadrillero' ? ', r.esta_trabajando' : ($rol === 'operario' ? ', r.id_instalacion' : '');
        $tabla = ['administrador' => 'administrador', 'cuadrillero' => 'cuadrillero', 'operario' => 'operario'][$rol];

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

    public static function establecerEstado(PDO $bd, int $id, string $estado): void
    {
        if ($estado === 'Eliminado') {
            $bd->prepare("UPDATE usuario SET estado = 'Eliminado', fecha_baja = NOW() WHERE id_usuario = ?")->execute([$id]);
        } else {
            $bd->prepare('UPDATE usuario SET estado = ? WHERE id_usuario = ?')->execute([$estado, $id]);
        }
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
