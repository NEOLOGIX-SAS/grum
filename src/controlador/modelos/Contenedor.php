<?php
require_once __DIR__ . '/../core/pedido-tabla.php';
require_once __DIR__ . '/Ruta.php';

class Contenedor
{
    public const TIPOS = ['Orgánico', 'Reciclable', 'Mezclado'];
    // 'eliminado' solo se asigna al dar de baja (RF-CON-05)
    public const ESTADOS = ['Funcional', 'Mantenimiento', 'Deshabilitado'];

    // RF-CON-04: el contenedor desplegado y funcional lleva más de 72 h sin recoger, contadas desde el alta si nunca se recogió
    private const SIN_RECOGER = "c.estado_operativo = 'Funcional' AND NOT c.es_repuesto
                      AND COALESCE(c.fecha_ultima_recogida, c.fecha_alta) < NOW() - INTERVAL 72 HOUR";
    // RF-CON-03: rutas de recolección programadas o en curso del contenedor c, las mismas que impiden su baja
    private const SQL_RUTAS_ACTIVAS = 'FROM ruta_contenedor rc JOIN ruta r ON r.id_ruta = rc.id_ruta WHERE rc.id_contenedor = c.id_contenedor AND ' . Ruta::SQL_ACTIVA;

    // columnas por las que se puede ordenar el listado de contenedores
    public const ORDEN_LISTADO = [
        'id' => 'c.id_contenedor',
        'tipo' => 'c.tipo_residuo',
        'estado' => 'c.estado_operativo',
        'uso' => 'c.es_repuesto',
        'capacidad' => 'c.capacidad_total',
        'rutas' => 'rutas',
        'alta' => 'c.fecha_alta',
        'recogida' => 'c.fecha_ultima_recogida',
    ];

    public static function existeActivo(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare("SELECT 1 FROM contenedor WHERE id_contenedor = ? AND estado_operativo <> 'Eliminado'");
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }

    // RF-MAP-01: ID, tipo de residuo y ubicación de los contenedores que están en la calle, para que el vecino elija uno en el mapa;
    // no van los de repuesto, que están guardados, ni los eliminados (RF-CON-05)
    public static function ubicaciones(PDO $bd): array
    {
        $filas = $bd->query(
            "SELECT id_contenedor AS id, tipo_residuo AS tipo, latitud, longitud FROM contenedor
             WHERE estado_operativo <> 'Eliminado' AND NOT es_repuesto ORDER BY id_contenedor"
        )->fetchAll();
        return array_map(fn($f) => ['id' => (int) $f['id'], 'tipo' => $f['tipo'], 'latitud' => (float) $f['latitud'], 'longitud' => (float) $f['longitud']], $filas);
    }

    // RF-REP-02: cantidad de contenedores en cada estado, sin los eliminados
    public static function porEstado(PDO $bd): array
    {
        $cantidades = $bd->query('SELECT estado_operativo, COUNT(*) FROM contenedor GROUP BY estado_operativo')->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map(fn($estado) => (int) ($cantidades[$estado] ?? 0), array_combine(self::ESTADOS, self::ESTADOS));
    }

    // RF-REP-03: los contenedores desbordados son los que tienen una incidencia "Desborde" abierta o en curso
    public static function desbordados(PDO $bd): int
    {
        // con EXISTS cada contenedor busca sus incidencias por su índice, en vez de juntar las 120 mil con los contenedores
        return (int) $bd->query(
            "SELECT COUNT(*) FROM contenedor c
             WHERE c.estado_operativo <> 'Eliminado'
               AND EXISTS (SELECT 1 FROM incidencia inc WHERE inc.id_contenedor = c.id_contenedor AND inc.motivo = 'Desborde' AND inc.estado IN ('Abierta', 'En curso'))"
        )->fetchColumn();
    }

    // RF-CON-04: cuántos contenedores llevan más de 72 h sin recoger
    public static function sinRecoger(PDO $bd): int
    {
        return (int) $bd->query('SELECT COUNT(*) FROM contenedor c WHERE ' . self::SIN_RECOGER)->fetchColumn();
    }

    public static function crear(PDO $bd, string $tipo, float $latitud, float $longitud, string $estado, float $capacidad, bool $esRepuesto): int
    {
        $bd->prepare(
            'INSERT INTO contenedor (tipo_residuo, latitud, longitud, estado_operativo, capacidad_total, es_repuesto)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$tipo, $latitud, $longitud, $estado, $capacidad, (int) $esRepuesto]);
        return (int) $bd->lastInsertId();
    }

    // RF-CON-01, RF-CON-03, RF-CON-04: contenedores no eliminados por ID, tipos, estados y si no tienen ruta, con cuántas rutas activas tienen y si llevan más de 72 h sin recoger (los funcionales en la calle, desde el alta si nunca se recogieron)
    public static function listar(PDO $bd, array $filtros): array
    {
        $condiciones = ["c.estado_operativo <> 'Eliminado'"];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condiciones[] = 'c.id_contenedor = ?';
            $valores[] = ctype_digit($filtros['texto']) ? (int) $filtros['texto'] : 0;
        }
        foreach (['tipos' => 'c.tipo_residuo', 'estados' => 'c.estado_operativo'] as $clave => $columna) {
            if ($filtros[$clave]) {
                $condiciones[] = "$columna IN (" . implode(', ', array_fill(0, count($filtros[$clave]), '?')) . ')';
                array_push($valores, ...$filtros[$clave]);
            }
        }
        if ($filtros['sinRuta']) {
            $condiciones[] = 'NOT EXISTS (SELECT 1 ' . self::SQL_RUTAS_ACTIVAS . ')';
        }

        $consulta = $bd->prepare(
            "SELECT c.id_contenedor AS id, c.tipo_residuo AS tipo, c.estado_operativo AS estado, c.es_repuesto AS esRepuesto,
                    c.capacidad_total AS capacidad, c.latitud, c.longitud,
                    (SELECT COUNT(*) " . self::SQL_RUTAS_ACTIVAS . ") AS rutas,
                    DATE_FORMAT(c.fecha_alta, '%d/%m/%Y') AS fechaAlta,
                    DATE_FORMAT(c.fecha_ultima_recogida, '%d/%m/%Y %H:%i') AS ultimaRecogida,
                    " . self::SIN_RECOGER . " AS sinRecoger
             FROM contenedor c
             WHERE " . implode(' AND ', $condiciones) . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'c.id_contenedor')
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'esRepuesto' => (bool) $f['esRepuesto'], 'sinRecoger' => (bool) $f['sinRecoger']], $consulta->fetchAll());
    }

    // RF-CON-01: búsqueda por ID, tipo de residuo y estado operativo; los eliminados no se muestran (RF-CON-05)
    // RF-CON-02: toda la información registrada de un contenedor no eliminado, con quién lo modificó por última vez
    public static function detalle(PDO $bd, int $id): ?array
    {
        $consulta = $bd->prepare(
            "SELECT c.id_contenedor AS id, c.tipo_residuo AS tipo, c.estado_operativo AS estado, c.es_repuesto AS esRepuesto,
                    c.capacidad_total AS capacidad, c.latitud, c.longitud,
                    DATE_FORMAT(c.fecha_alta, '%d/%m/%Y %H:%i') AS fechaAlta,
                    DATE_FORMAT(c.fecha_ultima_recogida, '%d/%m/%Y %H:%i') AS ultimaRecogida,
                    " . self::SIN_RECOGER . " AS sinRecoger,
                    DATE_FORMAT(c.fecha_modificacion, '%d/%m/%Y %H:%i') AS fechaModificacion,
                    c.id_usuario_modificacion AS idModificador, u.nombre AS modificador
             FROM contenedor c
             LEFT JOIN usuario u ON u.id_usuario = c.id_usuario_modificacion
             WHERE c.id_contenedor = ? AND c.estado_operativo <> 'Eliminado'"
        );
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        return $fila ? [...$fila, 'esRepuesto' => (bool) $fila['esRepuesto'], 'sinRecoger' => (bool) $fila['sinRecoger']] : null;
    }

    // RF-CON-03: rutas no canceladas a las que está asociado el contenedor y su lugar en cada recorrido
    public static function rutas(PDO $bd, int $id): array
    {
        $consulta = $bd->prepare(
            "SELECT r.id_ruta AS id, r.tipo, r.tipo_residuo AS tipoResiduo, rc.orden,
                    DATE_FORMAT(r.fecha_hora_inicio, '%d/%m/%Y %H:%i') AS inicio
             FROM ruta_contenedor rc
             JOIN ruta r ON r.id_ruta = rc.id_ruta
             WHERE rc.id_contenedor = ? AND r.fecha_cancelacion IS NULL
             ORDER BY r.id_ruta"
        );
        $consulta->execute([$id]);
        return $consulta->fetchAll();
    }

    public static function buscar(PDO $bd, array $filtros): array
    {
        $condiciones = ["estado_operativo <> 'Eliminado'"];
        $valores = [];
        if (!empty($filtros['id'])) {
            $condiciones[] = 'id_contenedor = ?';
            $valores[] = (int) $filtros['id'];
        }
        if (!empty($filtros['tipo'])) {
            $condiciones[] = 'tipo_residuo = ?';
            $valores[] = $filtros['tipo'];
        }
        if (!empty($filtros['estado'])) {
            $condiciones[] = 'estado_operativo = ?';
            $valores[] = $filtros['estado'];
        }

        $consulta = $bd->prepare(
            "SELECT id_contenedor AS id, tipo_residuo AS tipo, latitud, longitud, estado_operativo AS estado,
                    capacidad_total AS capacidad, es_repuesto AS esRepuesto,
                    DATE_FORMAT(fecha_alta, '%d/%m/%Y') AS fechaAlta,
                    DATE_FORMAT(fecha_ultima_recogida, '%d/%m/%Y %H:%i') AS ultimaRecogida
             FROM contenedor WHERE " . implode(' AND ', $condiciones) . ' ORDER BY id_contenedor'
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'esRepuesto' => (bool) $f['esRepuesto']], $consulta->fetchAll());
    }

    // RF-CON-02: queda registrado quién hizo el cambio y cuándo
    public static function modificar(PDO $bd, int $id, string $tipo, float $latitud, float $longitud, string $estado, bool $esRepuesto, int $idAdmin): void
    {
        $bd->prepare(
            'UPDATE contenedor SET tipo_residuo = ?, latitud = ?, longitud = ?, estado_operativo = ?, es_repuesto = ?,
                    fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE id_contenedor = ?'
        )->execute([$tipo, $latitud, $longitud, $estado, (int) $esRepuesto, $idAdmin, $id]);
    }

    // RF-CON-05: incidencias sin resolver y rutas programadas o en curso, que impiden la baja
    public static function impedimentosBaja(PDO $bd, int $id): array
    {
        $consulta = $bd->prepare(
            "SELECT (SELECT COUNT(*) FROM incidencia WHERE id_contenedor = ? AND estado IN ('Abierta', 'En curso')) AS incidencias,
                    (SELECT COUNT(*) FROM ruta_contenedor rc JOIN ruta r ON r.id_ruta = rc.id_ruta
                      WHERE rc.id_contenedor = ? AND " . Ruta::SQL_ACTIVA . ') AS rutas'
        );
        $consulta->execute([$id, $id]);
        return array_map('intval', $consulta->fetch());
    }

    // RF-CON-05: la baja no borra la fila, el contenedor pasa a Eliminado y deja de mostrarse
    public static function eliminar(PDO $bd, int $id, int $idAdmin): void
    {
        $bd->prepare(
            "UPDATE contenedor SET estado_operativo = 'Eliminado', fecha_baja = NOW(), fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_contenedor = ?"
        )->execute([$idAdmin, $id]);
    }

    // RF-CON-02: el cuadrillero actualiza la fecha y hora de la última recogida
    public static function registrarRecogida(PDO $bd, int $id, string $fecha, int $idUsuario): void
    {
        $bd->prepare(
            'UPDATE contenedor SET fecha_ultima_recogida = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_contenedor = ?'
        )->execute([$fecha, $idUsuario, $id]);
    }
}
