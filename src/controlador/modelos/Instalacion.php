<?php
require_once __DIR__ . '/../core/pedido-tabla.php';

class Instalacion
{
    public const TIPOS = ['Vertedero', 'Centro de acopio'];
    public const TIPOS_RESIDUO = ['Orgánico', 'Reciclable', 'Mezclado'];
    public const ESTADOS = ['Activa', 'Cerrado por capacidad', 'Fuera de servicio'];
    // RF-INS-02, RF-INS-03: estados que elige el administrador; "Cerrado por capacidad" lo pone el sistema según la ocupación
    public const ESTADOS_MODIFICABLES = ['Activa', 'Fuera de servicio'];

    // columnas por las que se puede ordenar el listado de instalaciones
    public const ORDEN_LISTADO = [
        'id' => 'i.id_instalacion',
        'nombre' => 'i.nombre',
        'tipo' => 'i.tipo',
        'estado' => 'i.estado_operativo',
        'residuo' => 'tiposResiduo',
        'total' => 'i.capacidad_total',
        // la columna de ocupación muestra el porcentaje, así que se ordena por la proporción y no por los kg
        'ocupada' => 'i.capacidad_ocupada / i.capacidad_total',
        'maquinaria' => 'maquinaria',
    ];

    public static function existeActiva(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare("SELECT 1 FROM instalacion WHERE id_instalacion = ? AND estado_operativo <> 'Fuera de servicio'");
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }

    // alta con sus tipos de residuo y la maquinaria del catálogo en 0 (RF-INS-05), todo o nada
    public static function crear(PDO $bd, array $datos): int
    {
        $bd->beginTransaction();
        try {
            $bd->prepare(
                'INSERT INTO instalacion (tipo, nombre, latitud, longitud, capacidad_total, capacidad_ocupada,
                                          tolerancia_capacidad, razon_social, rut, estado_operativo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $datos['tipo'], $datos['nombre'], $datos['latitud'], $datos['longitud'], $datos['capacidadTotal'],
                $datos['capacidadOcupada'], $datos['tolerancia'], $datos['razonSocial'], $datos['rut'], $datos['estado'],
            ]);
            $id = (int) $bd->lastInsertId();

            $residuo = $bd->prepare('INSERT INTO instalacion_tipo_residuo (id_instalacion, tipo_residuo) VALUES (?, ?)');
            foreach ($datos['tiposResiduo'] as $tipoResiduo) {
                $residuo->execute([$id, $tipoResiduo]);
            }

            $bd->prepare(
                'INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
                 SELECT ?, id_tipo_maquinaria, 0 FROM tipo_maquinaria'
            )->execute([$id]);

            $bd->commit();
            return $id;
        } catch (PDOException $e) {
            $bd->rollBack();
            throw $e;
        }
    }

    // RF-INS-02: instalaciones por ID o nombre, por tipos, estados y tipos de residuo; devuelve el tramo pedido y una fila de más, que avisa que quedan otras
    public static function listar(PDO $bd, array $filtros): array
    {
        $condiciones = ['i.fecha_baja IS NULL'];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condiciones[] = '(i.id_instalacion = ? OR i.nombre LIKE ?)';
            array_push($valores, ctype_digit($filtros['texto']) ? (int) $filtros['texto'] : 0, "%{$filtros['texto']}%");
        }
        foreach (['tipos' => 'i.tipo', 'estados' => 'i.estado_operativo'] as $clave => $columna) {
            if ($filtros[$clave]) {
                $condiciones[] = "$columna IN (" . implode(', ', array_fill(0, count($filtros[$clave]), '?')) . ')';
                array_push($valores, ...$filtros[$clave]);
            }
        }
        if ($filtros['residuos']) {
            $condiciones[] = 'EXISTS (SELECT 1 FROM instalacion_tipo_residuo r WHERE r.id_instalacion = i.id_instalacion AND r.tipo_residuo IN ('
                . implode(', ', array_fill(0, count($filtros['residuos']), '?')) . '))';
            array_push($valores, ...$filtros['residuos']);
        }

        $consulta = $bd->prepare(
            "SELECT i.id_instalacion AS id, i.nombre, i.tipo, i.estado_operativo AS estado, i.latitud, i.longitud,
                    i.capacidad_total AS capacidadTotal, i.capacidad_ocupada AS capacidadOcupada,
                    (SELECT IF(COUNT(*) = " . count(self::TIPOS_RESIDUO) . ", 'Todos', GROUP_CONCAT(r.tipo_residuo ORDER BY r.tipo_residuo SEPARATOR ', '))
                       FROM instalacion_tipo_residuo r WHERE r.id_instalacion = i.id_instalacion) AS tiposResiduo,
                    (SELECT COALESCE(SUM(m.cantidad), 0)
                       FROM instalacion_maquinaria m WHERE m.id_instalacion = i.id_instalacion) AS maquinaria
             FROM instalacion i
             WHERE " . implode(' AND ', $condiciones) . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'i.id_instalacion')
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'maquinaria' => (int) $f['maquinaria']], $consulta->fetchAll());
    }

    // RF-INS-02: todos los datos de una instalación, con sus tipos de residuo y quién la modificó por última vez
    public static function detalle(PDO $bd, int $id): ?array
    {
        $consulta = $bd->prepare(
            "SELECT i.id_instalacion AS id, i.tipo, i.nombre, i.latitud, i.longitud,
                    i.capacidad_total AS capacidadTotal, i.capacidad_ocupada AS capacidadOcupada, i.tolerancia_capacidad AS tolerancia,
                    i.razon_social AS razonSocial, i.rut, i.estado_operativo AS estado,
                    DATE_FORMAT(i.fecha_ingreso, '%d/%m/%Y %H:%i') AS fechaIngreso,
                    DATE_FORMAT(i.fecha_modificacion, '%d/%m/%Y %H:%i') AS fechaModificacion,
                    i.id_usuario_modificacion AS idModificador, u.nombre AS modificador,
                    (SELECT GROUP_CONCAT(r.tipo_residuo ORDER BY r.tipo_residuo)
                       FROM instalacion_tipo_residuo r WHERE r.id_instalacion = i.id_instalacion) AS tiposResiduo
             FROM instalacion i
             LEFT JOIN usuario u ON u.id_usuario = i.id_usuario_modificacion
             WHERE i.id_instalacion = ? AND i.fecha_baja IS NULL"
        );
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        return $fila ? [...$fila, 'tiposResiduo' => $fila['tiposResiduo'] === null ? [] : explode(',', $fila['tiposResiduo'])] : null;
    }

    // RF-INS-02: queda registrado quién hizo el cambio; la maquinaria del catálogo que falte se agrega en 0 (RF-INS-05) para poder guardar sus cantidades
    public static function modificar(PDO $bd, int $id, array $datos, int $idAdmin): void
    {
        $bd->prepare(
            'UPDATE instalacion SET nombre = ?, capacidad_total = ?, capacidad_ocupada = ?, tolerancia_capacidad = ?, razon_social = ?, rut = ?,
                    estado_operativo = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE id_instalacion = ?'
        )->execute([
            $datos['nombre'], $datos['capacidadTotal'], $datos['capacidadOcupada'], $datos['tolerancia'], $datos['razonSocial'], $datos['rut'],
            $datos['estado'], $idAdmin, $id,
        ]);
        $bd->prepare(
            'INSERT IGNORE INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
             SELECT ?, id_tipo_maquinaria, 0 FROM tipo_maquinaria'
        )->execute([$id]);
    }

    // RF-INS-02: filtros por ID, estado operativo, tipo, nombre y tipo de residuo
    public static function buscar(PDO $bd, array $filtros): array
    {
        $condiciones = ['i.fecha_baja IS NULL'];
        $valores = [];
        if (!empty($filtros['id'])) {
            $condiciones[] = 'i.id_instalacion = ?';
            $valores[] = (int) $filtros['id'];
        }
        if (!empty($filtros['estado'])) {
            $condiciones[] = 'i.estado_operativo = ?';
            $valores[] = $filtros['estado'];
        }
        if (!empty($filtros['tipo'])) {
            $condiciones[] = 'i.tipo = ?';
            $valores[] = $filtros['tipo'];
        }
        if (!empty($filtros['nombre'])) {
            $condiciones[] = 'i.nombre LIKE ?';
            $valores[] = '%' . $filtros['nombre'] . '%';
        }
        if (!empty($filtros['tipoResiduo'])) {
            $condiciones[] = 'EXISTS (SELECT 1 FROM instalacion_tipo_residuo r WHERE r.id_instalacion = i.id_instalacion AND r.tipo_residuo = ?)';
            $valores[] = $filtros['tipoResiduo'];
        }

        $consulta = $bd->prepare(
            "SELECT i.id_instalacion AS id, i.tipo, i.nombre, i.latitud, i.longitud,
                    i.capacidad_total AS capacidadTotal, i.capacidad_ocupada AS capacidadOcupada,
                    i.tolerancia_capacidad AS tolerancia, i.razon_social AS razonSocial, i.rut,
                    i.estado_operativo AS estado, DATE_FORMAT(i.fecha_ingreso, '%d/%m/%Y %H:%i') AS fechaIngreso,
                    (SELECT GROUP_CONCAT(r.tipo_residuo ORDER BY r.tipo_residuo SEPARATOR ', ')
                       FROM instalacion_tipo_residuo r WHERE r.id_instalacion = i.id_instalacion) AS tiposResiduo,
                    (SELECT COALESCE(SUM(m.cantidad), 0)
                       FROM instalacion_maquinaria m WHERE m.id_instalacion = i.id_instalacion) AS maquinaria
             FROM instalacion i
             WHERE " . implode(' AND ', $condiciones) . ' ORDER BY i.id_instalacion'
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'maquinaria' => (int) $f['maquinaria']], $consulta->fetchAll());
    }

    // RF-INS-03: al llegar al 100% queda cerrada como destino; si baja de ese valor vuelve a estar activa
    public static function actualizarOcupacion(PDO $bd, int $id, float $ocupacion, int $idUsuario): void
    {
        $bd->prepare(
            "UPDATE instalacion SET capacidad_ocupada = ?,
                    estado_operativo = CASE WHEN estado_operativo = 'Fuera de servicio' THEN estado_operativo
                                            WHEN ? >= capacidad_total THEN 'Cerrado por capacidad' ELSE 'Activa' END,
                    fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE id_instalacion = ?"
        )->execute([$ocupacion, $ocupacion, $idUsuario, $id]);
    }

    // RF-INS-03: la entrada de residuos se suma en la base, así dos recepciones a la vez no se pisan; el estado se calcula con la ocupación
    // anterior más la entrada, y por eso va antes que el cambio de la ocupación
    public static function sumarOcupacion(PDO $bd, int $id, float $entrada, int $idUsuario): void
    {
        $bd->prepare(
            "UPDATE instalacion SET
                    estado_operativo = CASE WHEN estado_operativo = 'Fuera de servicio' THEN estado_operativo
                                            WHEN capacidad_ocupada + ? >= capacidad_total THEN 'Cerrado por capacidad' ELSE 'Activa' END,
                    capacidad_ocupada = capacidad_ocupada + ?,
                    fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE id_instalacion = ?"
        )->execute([$entrada, $entrada, $idUsuario, $id]);
    }

    // RF-INS-06: cantidad de cada tipo de maquinaria del catálogo en la instalación
    public static function maquinaria(PDO $bd, int $id): array
    {
        $consulta = $bd->prepare(
            'SELECT t.id_tipo_maquinaria AS id, t.nombre, COALESCE(m.cantidad, 0) AS cantidad
             FROM tipo_maquinaria t
             LEFT JOIN instalacion_maquinaria m ON m.id_tipo_maquinaria = t.id_tipo_maquinaria AND m.id_instalacion = ?
             ORDER BY t.id_tipo_maquinaria'
        );
        $consulta->execute([$id]);
        return array_map(fn($f) => ['id' => (int) $f['id'], 'nombre' => $f['nombre'], 'cantidad' => (int) $f['cantidad']], $consulta->fetchAll());
    }

    // recibe [idTipoMaquinaria => cantidad]; toda instalación tiene una fila por tipo desde su alta (RF-INS-05)
    public static function actualizarMaquinaria(PDO $bd, int $id, array $cantidades, int $idUsuario): void
    {
        $bd->beginTransaction();
        try {
            $consulta = $bd->prepare(
                'UPDATE instalacion_maquinaria SET cantidad = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ?
                 WHERE id_instalacion = ? AND id_tipo_maquinaria = ? AND cantidad <> ?'
            );
            foreach ($cantidades as $idTipo => $cantidad) {
                $consulta->execute([$cantidad, $idUsuario, $id, $idTipo, $cantidad]);
            }
            $bd->commit();
        } catch (PDOException $e) {
            $bd->rollBack();
            throw $e;
        }
    }
}
