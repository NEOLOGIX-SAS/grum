<?php
require_once __DIR__ . '/Ruta.php';

class Incidencia
{
    public const MOTIVOS = ['Rotura', 'Desborde', 'Basura fuera de lugar', 'Vandalizado', 'Otro'];
    public const ESTADOS = ['Abierta', 'En curso', 'Resuelta', 'Cancelada'];
    // fuera de src/, así las fotos no se abren desde el navegador: las envía la api, que controla quién las ve
    public const CARPETA_FOTOS = __DIR__ . '/../../../uploads/';
    // lo que puede pesar la foto que sube el vecino (RF-INC-01)
    public const MAX_BYTES_FOTO = 10 * 1024 * 1024;

    // RF-INC-04: minutos desde la apertura hasta la resolución, o hasta ahora si sigue pendiente; ninguno si se canceló
    private const SQL_MINUTOS = "IF(inc.estado = 'Cancelada', NULL,
        TIMESTAMPDIFF(MINUTE, inc.fecha_hora_creacion, COALESCE(inc.fecha_hora_resolucion, NOW())))";

    // con la ubicación del contenedor para el mapa (RF-MAP-02)
    private const SQL_COLUMNAS = "SELECT id_incidencia AS id, motivo, descripcion, inc.estado, id_contenedor AS idContenedor, latitud, longitud,
            DATE_FORMAT(fecha_hora_creacion, '%d/%m/%Y %H:%i') AS fecha,
            DATE_FORMAT(fecha_hora_resolucion, '%d/%m/%Y %H:%i') AS fechaResolucion, " . self::SQL_MINUTOS . " AS minutos";
    private const SQL_TABLAS = ' FROM incidencia inc JOIN contenedor USING (id_contenedor) ';
    private const SQL_BASE = self::SQL_COLUMNAS . self::SQL_TABLAS;

    // columnas por las que el administrador ordena la tabla (RF-INC-02); el estado va en su orden de avance y el motivo, alfabético
    public const ORDEN_LISTADO = [
        'id' => 'inc.id_incidencia',
        'motivo' => 'CAST(inc.motivo AS CHAR)',
        'estado' => 'inc.estado',
        'contenedor' => 'inc.id_contenedor',
        'creacion' => 'inc.fecha_hora_creacion',
        'resolucion' => 'inc.fecha_hora_resolucion',
    ];

    private static function formatear(array $fila): array
    {
        $fila['id'] = (int) $fila['id'];
        $fila['idContenedor'] = (int) $fila['idContenedor'];
        $fila['latitud'] = (float) $fila['latitud'];
        $fila['longitud'] = (float) $fila['longitud'];
        $fila['minutos'] = $fila['minutos'] === null ? null : (int) $fila['minutos'];
        return $fila;
    }

    public static function deUsuario(PDO $bd, int $idUsuario): array
    {
        $consulta = $bd->prepare(self::SQL_BASE . 'WHERE id_usuario_reporta = ? ORDER BY fecha_hora_creacion DESC, id_incidencia DESC');
        $consulta->execute([$idUsuario]);
        return array_map([self::class, 'formatear'], $consulta->fetchAll());
    }

    // RF-INC-02, RF-INC-04: incidencias por ID o contenedor, motivos y estados, o las de un contenedor, de a tramos para la tabla;
    // cada una con el estado de su contenedor y la última ruta no cancelada que la resuelve
    public static function listar(PDO $bd, array $filtros): array
    {
        $condiciones = [];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $numero = ltrim($filtros['texto'], '#');
            $numero = ctype_digit($numero) ? $numero : '';
            // el ID coincide en parte ("50" encuentra la 50, la 500 y la 5083) y el contenedor, entero; sin número, LIKE '' y el contenedor 0 no coinciden con ninguna
            $condiciones[] = '(inc.id_incidencia LIKE ? OR inc.id_contenedor = ?)';
            array_push($valores, $numero === '' ? '' : "%{$numero}%", (int) $numero);
        }
        if ($filtros['contenedor']) {
            $condiciones[] = 'inc.id_contenedor = ?';
            $valores[] = $filtros['contenedor'];
        }
        foreach (['motivos' => 'inc.motivo', 'estados' => 'inc.estado'] as $clave => $columna) {
            if ($filtros[$clave]) {
                $condiciones[] = "$columna IN (" . implode(', ', array_fill(0, count($filtros[$clave]), '?')) . ')';
                array_push($valores, ...$filtros[$clave]);
            }
        }

        // el contenedor y la ruta van en subconsultas, que se calculan solo para las filas del tramo y no para toda la tabla al ordenar
        $consulta = $bd->prepare(
            "SELECT inc.id_incidencia AS id, inc.motivo, inc.descripcion, inc.estado, inc.id_contenedor AS idContenedor,
                    (SELECT c.estado_operativo FROM contenedor c WHERE c.id_contenedor = inc.id_contenedor) AS estadoContenedor,
                    DATE_FORMAT(inc.fecha_hora_creacion, '%d/%m/%Y %H:%i') AS fecha,
                    DATE_FORMAT(inc.fecha_hora_resolucion, '%d/%m/%Y %H:%i') AS fechaResolucion, " . self::SQL_MINUTOS . " AS minutos,
                    (SELECT MAX(r.id_ruta) FROM ruta r WHERE r.id_incidencia = inc.id_incidencia AND r.fecha_cancelacion IS NULL) AS idRuta
             FROM incidencia inc"
            . ($condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '') . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'inc.id_incidencia')
        );
        $consulta->execute($valores);
        return array_map(fn($i) => [
            ...$i,
            'id' => (int) $i['id'],
            'idContenedor' => (int) $i['idContenedor'],
            'minutos' => $i['minutos'] === null ? null : (int) $i['minutos'],
            'idRuta' => $i['idRuta'] === null ? null : (int) $i['idRuta'],
            'codigoRuta' => $i['idRuta'] === null ? null : Ruta::codigo((int) $i['idRuta']),
        ], $consulta->fetchAll());
    }

    // RF-INC-02, RF-INC-04: todos los datos de una incidencia para el administrador: quién la reportó, su contenedor, las rutas que la resolvieron
    // o la resuelven y quién la modificó por última vez
    public static function detalle(PDO $bd, int $id): ?array
    {
        $consulta = $bd->prepare(
            "SELECT inc.id_incidencia AS id, inc.motivo, inc.descripcion, inc.estado,
                    DATE_FORMAT(inc.fecha_hora_creacion, '%d/%m/%Y %H:%i') AS fecha,
                    DATE_FORMAT(inc.fecha_hora_resolucion, '%d/%m/%Y %H:%i') AS fechaResolucion, " . self::SQL_MINUTOS . " AS minutos,
                    inc.foto IS NOT NULL AS tieneFoto, inc.id_usuario_reporta AS idVecino, v.nombre AS vecino,
                    c.id_contenedor AS idContenedor, c.tipo_residuo AS tipoResiduo, c.estado_operativo AS estadoContenedor, c.latitud, c.longitud,
                    DATE_FORMAT(inc.fecha_modificacion, '%d/%m/%Y %H:%i') AS fechaModificacion,
                    inc.id_usuario_modificacion AS idModificador, m.nombre AS modificador
             FROM incidencia inc
             JOIN contenedor c ON c.id_contenedor = inc.id_contenedor
             JOIN usuario v ON v.id_usuario = inc.id_usuario_reporta
             LEFT JOIN usuario m ON m.id_usuario = inc.id_usuario_modificacion
             WHERE inc.id_incidencia = ?"
        );
        $consulta->execute([$id]);
        $incidencia = $consulta->fetch();
        if (!$incidencia) {
            return null;
        }

        // RF-INC-03: sus rutas de resolución, de la más nueva a la más vieja
        $rutas = Ruta::listar($bd, [
            'texto' => '', 'tipos' => [], 'residuos' => [], 'estados' => [], 'incidencia' => $id,
            'orden' => 'id', 'descendente' => true, 'desde' => 0, 'cantidad' => MAX_FILAS_PEDIDO,
        ]);

        return [
            ...$incidencia,
            'id' => (int) $incidencia['id'],
            'minutos' => $incidencia['minutos'] === null ? null : (int) $incidencia['minutos'],
            'tieneFoto' => (bool) $incidencia['tieneFoto'],
            'idVecino' => (int) $incidencia['idVecino'],
            'idContenedor' => (int) $incidencia['idContenedor'],
            'rutas' => $rutas,
        ];
    }

    // RF-MAP-02: el mapa solo muestra las abiertas, que son una parte chica del total
    public static function abiertas(PDO $bd): array
    {
        $consulta = $bd->query(self::SQL_BASE . "WHERE inc.estado = 'Abierta' ORDER BY id_incidencia DESC");
        return array_map([self::class, 'formatear'], $consulta->fetchAll());
    }

    // RF-INC-02: solo pasa a cancelada si está abierta o en curso, y su ruta de resolución se cancela o se finaliza con ella; devuelve si se modificó
    public static function cancelar(PDO $bd, int $id, int $idAdmin): bool
    {
        $bd->beginTransaction();
        try {
            // la ruta se bloquea antes que la incidencia, en el mismo orden que al iniciarla
            Ruta::soltarIncidencia($bd, $id, $idAdmin);
            $consulta = $bd->prepare(
                "UPDATE incidencia SET estado = 'Cancelada', fecha_modificacion = NOW(), id_usuario_modificacion = ?
                 WHERE id_incidencia = ? AND estado IN ('Abierta', 'En curso')"
            );
            $consulta->execute([$idAdmin, $id]);
            if ($consulta->rowCount() === 0) {
                $bd->rollBack();
                return false;
            }
            $bd->commit();
            return true;
        } catch (PDOException $e) {
            $bd->rollBack();
            throw $e;
        }
    }

    // RF-INC-01: el archivo de la foto y quién reportó la incidencia, para decidir quién la ve; null si no tiene foto
    public static function foto(PDO $bd, int $id): ?array
    {
        $consulta = $bd->prepare('SELECT foto, id_usuario_reporta AS idVecino FROM incidencia WHERE id_incidencia = ? AND foto IS NOT NULL');
        $consulta->execute([$id]);
        $fila = $consulta->fetch();
        return $fila ? ['foto' => $fila['foto'], 'idVecino' => (int) $fila['idVecino']] : null;
    }

    // el vecino no ve el detalle de otras incidencias, pero sí estos totales del sistema (RF-INC-04)
    public static function resumen(PDO $bd): array
    {
        $fila = $bd->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(fecha_hora_creacion >= NOW() - INTERVAL 7 DAY), 0) AS reportadas7d,
                    COALESCE(SUM(estado = 'Resuelta' AND fecha_hora_resolucion >= NOW() - INTERVAL 7 DAY), 0) AS resueltas7d
             FROM incidencia"
        )->fetch();
        return array_map('intval', $fila);
    }

    // RF-REP-03: cantidad de incidencias en cada estado, en el orden de ESTADOS
    public static function porEstado(PDO $bd): array
    {
        $cantidades = $bd->query('SELECT estado, COUNT(*) FROM incidencia GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map(fn($estado) => (int) ($cantidades[$estado] ?? 0), array_combine(self::ESTADOS, self::ESTADOS));
    }

    // RF-REP-01: incidencias abiertas que todavía no tienen una ruta de resolución programada o en curso, cuántas son y las $cantidad más viejas
    public static function sinRuta(PDO $bd, int $cantidad): array
    {
        $condicion = "inc.estado = 'Abierta' AND NOT EXISTS (SELECT 1 FROM ruta r WHERE r.id_incidencia = inc.id_incidencia AND " . Ruta::SQL_ACTIVA . ')';
        $consulta = $bd->prepare(
            "SELECT inc.id_incidencia AS id, inc.motivo, inc.id_contenedor AS idContenedor, DATE_FORMAT(inc.fecha_hora_creacion, '%d/%m/%Y %H:%i') AS fecha
             FROM incidencia inc WHERE $condicion ORDER BY inc.id_incidencia LIMIT ?"
        );
        $consulta->bindValue(1, $cantidad, PDO::PARAM_INT);
        $consulta->execute();
        return [
            'total' => (int) $bd->query("SELECT COUNT(*) FROM incidencia inc WHERE $condicion")->fetchColumn(),
            'lista' => array_map(fn($f) => [...$f, 'id' => (int) $f['id'], 'idContenedor' => (int) $f['idContenedor']], $consulta->fetchAll()),
        ];
    }

    // RF-REP-02: cantidad de incidencias de cada motivo, en el orden de MOTIVOS, y minutos promedio desde la apertura hasta la resolución de las resueltas
    public static function porMotivo(PDO $bd): array
    {
        $filas = $bd->query(
            "SELECT motivo, COUNT(*) AS cantidad, SUM(estado = 'Resuelta') AS resueltas,
                    AVG(IF(estado = 'Resuelta', TIMESTAMPDIFF(MINUTE, fecha_hora_creacion, fecha_hora_resolucion), NULL)) AS minutos
             FROM incidencia GROUP BY motivo"
        )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        return array_map(fn($motivo) => [
            'motivo' => $motivo,
            'cantidad' => (int) ($filas[$motivo]['cantidad'] ?? 0),
            'resueltas' => (int) ($filas[$motivo]['resueltas'] ?? 0),
            'minutos' => isset($filas[$motivo]['minutos']) ? (int) round($filas[$motivo]['minutos']) : null,
        ], self::MOTIVOS);
    }

    // RF-REP-02: incidencias reportadas y resueltas cada uno de los últimos $dias días, hasta hoy; los días sin ninguna van con 0
    public static function porDia(PDO $bd, int $dias): array
    {
        // cantidad por día de la fecha de la columna, desde el primer día del período
        $contar = function (string $columna, string $condicion) use ($bd, $dias): array {
            $consulta = $bd->prepare("SELECT DATE($columna), COUNT(*) FROM incidencia WHERE $condicion $columna >= CURDATE() - INTERVAL ? DAY GROUP BY 1");
            $consulta->execute([$dias - 1]);
            return $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
        };
        $reportadas = $contar('fecha_hora_creacion', '');
        $resueltas = $contar('fecha_hora_resolucion', "estado = 'Resuelta' AND");

        // los días se cuentan desde la fecha de la base, la misma con la que se guardan las incidencias
        $dia = new DateTime($bd->query('SELECT CURDATE()')->fetchColumn());
        $dia->modify('-' . ($dias - 1) . ' days');
        $resultado = [];
        for ($i = 0; $i < $dias; $i++, $dia->modify('+1 day')) {
            $fecha = $dia->format('Y-m-d');
            $resultado[] = ['dia' => $dia->format('d/m'), 'reportadas' => (int) ($reportadas[$fecha] ?? 0), 'resueltas' => (int) ($resueltas[$fecha] ?? 0)];
        }
        return $resultado;
    }

    // RF-REP-02: ubicación y cantidad de incidencias de cada contenedor que tiene alguna, para contarlas por zona
    public static function porContenedor(PDO $bd): array
    {
        $filas = $bd->query(
            'SELECT c.latitud, c.longitud, x.cantidad
             FROM (SELECT id_contenedor, COUNT(*) AS cantidad FROM incidencia GROUP BY id_contenedor) x JOIN contenedor c USING (id_contenedor)'
        )->fetchAll();
        return array_map(fn($f) => ['latitud' => (float) $f['latitud'], 'longitud' => (float) $f['longitud'], 'cantidad' => (int) $f['cantidad']], $filas);
    }

    // $foto es el nombre del archivo dentro de CARPETA_FOTOS, o null si no tiene
    public static function crear(PDO $bd, int $idUsuario, string $motivo, int $idContenedor, string $descripcion, ?string $foto): array
    {
        $bd->prepare(
            'INSERT INTO incidencia (motivo, descripcion, id_usuario_reporta, id_contenedor, foto) VALUES (?, ?, ?, ?, ?)'
        )->execute([$motivo, $descripcion, $idUsuario, $idContenedor, $foto]);

        $consulta = $bd->prepare(self::SQL_BASE . 'WHERE id_incidencia = ?');
        $consulta->execute([$bd->lastInsertId()]);
        return self::formatear($consulta->fetch());
    }

    // RF-INC-02: el cuadrillero solo ve las incidencias de las rutas de resolución que tiene asignadas; la ruta cancelada ya no se la asigna.
    // RF-RUT-03: cada una con su ruta asociada, la más nueva de las suyas si estuvo en más de una
    public static function deCuadrillero(PDO $bd, int $idCuadrillero): array
    {
        $consulta = $bd->prepare(
            self::SQL_COLUMNAS . ', mias.idRuta' . self::SQL_TABLAS .
            'JOIN (SELECT r.id_incidencia AS idIncidencia, MAX(r.id_ruta) AS idRuta
                   FROM ruta r JOIN ruta_cuadrillero rc ON rc.id_ruta = r.id_ruta
                   WHERE rc.id_cuadrillero = ? AND r.fecha_cancelacion IS NULL AND r.id_incidencia IS NOT NULL
                   GROUP BY r.id_incidencia) mias ON mias.idIncidencia = inc.id_incidencia
             ORDER BY fecha_hora_creacion DESC, id_incidencia DESC'
        );
        $consulta->execute([$idCuadrillero]);
        return array_map(fn($fila) => [...self::formatear($fila), 'idRuta' => (int) $fila['idRuta']], $consulta->fetchAll());
    }

    // RF-INC-02: solo pasa a resuelta si está en curso y su ruta, de la que participa el cuadrillero, está iniciada
    public static function resolver(PDO $bd, int $id, int $idCuadrillero): bool
    {
        $consulta = $bd->prepare(
            "UPDATE incidencia SET estado = 'Resuelta', fecha_hora_resolucion = NOW(), fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE id_incidencia = ? AND estado = 'En curso'
               AND id_incidencia IN (SELECT r.id_incidencia FROM ruta r JOIN ruta_cuadrillero rc ON rc.id_ruta = r.id_ruta
                                     WHERE rc.id_cuadrillero = ? AND r.iniciada)"
        );
        $consulta->execute([$idCuadrillero, $id, $idCuadrillero]);
        return $consulta->rowCount() > 0;
    }
}
