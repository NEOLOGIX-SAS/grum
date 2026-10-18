<?php
require_once __DIR__ . '/../core/pedido-tabla.php';

class Ruta
{
    public const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
    // el requisito RF-RUT-01 fija entre 60 y 120 contenedores; el mínimo se baja a 2 durante las pruebas
    public const MIN_CONTENEDORES = 2;
    public const MAX_CONTENEDORES = 120;
    public const TIPOS = ['Recolección', 'Resolución de incidencia'];
    // el estado no se guarda en la base: se calcula con SQL_ESTADO
    public const ESTADOS = ['Programada', 'En curso', 'Finalizada'];

    public const ORDEN_LISTADO = [
        'id' => 'r.id_ruta',
        'tipo' => 'r.tipo',
        'residuo' => 'r.tipo_residuo',
        'estado' => 'estado',
        'camion' => 'r.matricula',
        'destino' => 'i.nombre',
        'inicio' => 'inicio',
        'paradas' => 'paradas',
    ];

    // en curso si está iniciada, finalizada si terminó y no tiene frecuencia, programada en los demás casos (el mismo criterio que calcularEstadoRuta)
    private const SQL_ESTADO = "CASE WHEN r.iniciada THEN 'En curso'
        WHEN r.ultima_finalizacion IS NULL OR EXISTS (SELECT 1 FROM ruta_dia d WHERE d.id_ruta = r.id_ruta) THEN 'Programada'
        ELSE 'Finalizada' END";

    // el día de la última finalización a la hora de inicio programada, o el siguiente si esa hora ya había pasado (como $candidato en proximoInicio)
    private const SQL_CANDIDATO = 'TIMESTAMP(DATE(r.ultima_finalizacion), TIME(r.fecha_hora_inicio))
        + INTERVAL (TIME(r.fecha_hora_inicio) <= TIME(r.ultima_finalizacion)) DAY';
    // el mismo criterio que proximoInicio: la fecha programada si nunca terminó, o el primer día de su frecuencia desde el candidato; null si terminó y no tiene frecuencia
    private const SQL_PROXIMO = '(IF(r.ultima_finalizacion IS NULL, r.fecha_hora_inicio,
        (SELECT MIN(' . self::SQL_CANDIDATO . ' + INTERVAL ((d.dia_semana - 1 - WEEKDAY(' . self::SQL_CANDIDATO . ') + 7) % 7) DAY)
           FROM ruta_dia d WHERE d.id_ruta = r.id_ruta)))';

    // las rutas se identifican por su número incremental con el formato RUTA-01
    public static function codigo(int $id): string
    {
        return sprintf('RUTA-%02d', $id);
    }

    // devuelve los contenedores activos de la lista que tienen el tipo de residuo indicado
    public static function contenedoresValidos(PDO $bd, array $ids, string $tipoResiduo): array
    {
        $marcas = implode(', ', array_fill(0, count($ids), '?'));
        $consulta = $bd->prepare(
            "SELECT id_contenedor FROM contenedor
             WHERE id_contenedor IN ($marcas) AND estado_operativo <> 'Eliminado' AND tipo_residuo = ?"
        );
        $consulta->execute([...$ids, $tipoResiduo]);
        return array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));
    }

    // alta de la ruta de recolección con sus contenedores en orden de visita y sus días, todo o nada
    public static function crear(PDO $bd, array $datos, int $idAdmin): int
    {
        $bd->beginTransaction();
        try {
            $bd->prepare(
                "INSERT INTO ruta (tipo, tipo_residuo, fecha_hora_inicio, matricula, id_instalacion_destino, id_usuario_modificacion)
                 VALUES ('Recolección', ?, ?, ?, ?, ?)"
            )->execute([$datos['tipoResiduo'], $datos['fechaInicio'], $datos['matricula'], $datos['idInstalacion'], $idAdmin]);
            $id = (int) $bd->lastInsertId();

            $contenedor = $bd->prepare('INSERT INTO ruta_contenedor (id_ruta, id_contenedor, orden) VALUES (?, ?, ?)');
            foreach ($datos['contenedores'] as $i => $idContenedor) {
                $contenedor->execute([$id, $idContenedor, $i + 1]);
            }

            $dia = $bd->prepare('INSERT INTO ruta_dia (id_ruta, dia_semana) VALUES (?, ?)');
            foreach ($datos['dias'] as $diaSemana) {
                $dia->execute([$id, $diaSemana]);
            }

            $bd->commit();
            return $id;
        } catch (PDOException $e) {
            $bd->rollBack();
            throw $e;
        }
    }

    // RF-RUT-02, RF-RUT-03, RF-INS-03: rutas por ID, matrícula o destino, tipos, residuos y estados, con su próximo inicio, si se atrasaron, el estado de su destino y cuántas paradas tienen
    public static function listar(PDO $bd, array $filtros): array
    {
        $condiciones = [];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condiciones[] = '(r.id_ruta = ? OR r.matricula LIKE ? OR i.nombre LIKE ?)';
            // el ID se busca como se muestra en la tabla (RUTA-03) o solo con el número
            $id = preg_match('/^(?:RUTA-)?(\d+)$/i', $filtros['texto'], $partes) ? (int) $partes[1] : 0;
            array_push($valores, $id, "%{$filtros['texto']}%", "%{$filtros['texto']}%");
        }
        foreach (['tipos' => 'r.tipo', 'residuos' => 'r.tipo_residuo', 'estados' => self::SQL_ESTADO] as $clave => $columna) {
            if ($filtros[$clave]) {
                $condiciones[] = "($columna) IN (" . implode(', ', array_fill(0, count($filtros[$clave]), '?')) . ')';
                array_push($valores, ...$filtros[$clave]);
            }
        }

        // la ruta finalizada no tiene próximo inicio, así que muestra el que tuvo; la ruta de resolución tiene una sola parada: el contenedor de la incidencia
        $consulta = $bd->prepare(
            "SELECT r.id_ruta AS id, r.tipo, r.tipo_residuo AS tipoResiduo, r.matricula, r.id_incidencia AS idIncidencia,
                    i.nombre AS instalacion, i.estado_operativo AS estadoInstalacion,
                    IF(r.id_incidencia IS NULL, (SELECT COUNT(*) FROM ruta_contenedor rc WHERE rc.id_ruta = r.id_ruta), 1) AS paradas,
                    " . self::SQL_ESTADO . " AS estado,
                    COALESCE(" . self::SQL_PROXIMO . ", r.fecha_hora_inicio) AS inicio,
                    NOT r.iniciada AND " . self::SQL_PROXIMO . " < NOW() AS atrasada
             FROM ruta r JOIN instalacion i ON i.id_instalacion = r.id_instalacion_destino"
            . ($condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '') . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'r.id_ruta')
        );
        $consulta->execute($valores);
        return array_map(fn($r) => [
            ...$r,
            'id' => (int) $r['id'],
            'codigo' => self::codigo((int) $r['id']),
            'idIncidencia' => $r['idIncidencia'] === null ? null : (int) $r['idIncidencia'],
            'paradas' => (int) $r['paradas'],
            'inicio' => date('d/m/Y H:i', strtotime($r['inicio'])),
            'atrasada' => (bool) $r['atrasada'],
        ], $consulta->fetchAll());
    }

    // rutas con su instalación de destino y sus contenedores en orden de visita (RF-MAP-04)
    public static function recorridos(PDO $bd): array
    {
        $rutas = $bd->query(
            "SELECT r.id_ruta AS id, r.tipo, r.tipo_residuo AS tipoResiduo, r.matricula, r.iniciada,
                    DATE_FORMAT(r.fecha_hora_inicio, '%d/%m/%Y %H:%i') AS fechaInicio,
                    i.id_instalacion AS idInstalacion, i.nombre AS instalacion, i.latitud, i.longitud,
                    (SELECT GROUP_CONCAT(d.dia_semana ORDER BY d.dia_semana SEPARATOR ', ')
                       FROM ruta_dia d WHERE d.id_ruta = r.id_ruta) AS dias
             FROM ruta r JOIN instalacion i ON i.id_instalacion = r.id_instalacion_destino
             ORDER BY r.id_ruta"
        )->fetchAll();

        $paradas = [];
        $consulta = $bd->query(
            'SELECT rc.id_ruta, rc.id_contenedor AS id, rc.orden, c.latitud, c.longitud
             FROM ruta_contenedor rc JOIN contenedor c USING (id_contenedor)
             ORDER BY rc.id_ruta, rc.orden'
        );
        foreach ($consulta as $fila) {
            $paradas[$fila['id_ruta']][] = [
                'id' => (int) $fila['id'], 'orden' => (int) $fila['orden'], 'latitud' => $fila['latitud'], 'longitud' => $fila['longitud'],
            ];
        }

        return array_map(fn($r) => [
            ...$r,
            'id' => (int) $r['id'],
            'codigo' => self::codigo((int) $r['id']),
            'iniciada' => (bool) $r['iniciada'],
            'idInstalacion' => (int) $r['idInstalacion'],
            'contenedores' => $paradas[$r['id']] ?? [],
        ], $rutas);
    }

    // datos de la ruta con su camión, su destino y, si es de resolución, el estado de la incidencia
    private const SQL_DETALLE = "SELECT r.id_ruta AS id, r.tipo, r.tipo_residuo AS tipoResiduo, r.matricula, r.iniciada,
            DATE_FORMAT(r.fecha_hora_inicio, '%d/%m/%Y %H:%i') AS fechaInicio, r.fecha_hora_inicio AS inicioCrudo,
            DATE_FORMAT(r.ultima_finalizacion, '%d/%m/%Y %H:%i') AS ultimaFinalizacion, r.ultima_finalizacion AS finCrudo,
            r.id_incidencia AS idIncidencia, inc.estado AS estadoIncidencia, inc.motivo AS motivoIncidencia,
            cam.estado AS estadoCamion, cam.id_ruta_ultima AS rutaUltimaCamion,
            i.id_instalacion AS idInstalacion, i.nombre AS instalacion, i.latitud, i.longitud, i.estado_operativo AS estadoInstalacion,
            (SELECT GROUP_CONCAT(d.dia_semana ORDER BY d.dia_semana SEPARATOR ', ')
               FROM ruta_dia d WHERE d.id_ruta = r.id_ruta) AS dias
         FROM ruta r
         JOIN instalacion i ON i.id_instalacion = r.id_instalacion_destino
         JOIN camion cam ON cam.matricula = r.matricula
         LEFT JOIN incidencia inc ON inc.id_incidencia = r.id_incidencia ";

    // RF-RUT-03: rutas en las que participa el cuadrillero, incluidas las que tienen frecuencia
    public static function deCuadrillero(PDO $bd, int $idCuadrillero, ?int $idRuta = null): array
    {
        $condicion = 'EXISTS (SELECT 1 FROM ruta_cuadrillero rc WHERE rc.id_ruta = r.id_ruta AND rc.id_cuadrillero = ?)';
        $valores = [$idCuadrillero];
        if ($idRuta !== null) {
            $condicion .= ' AND r.id_ruta = ?';
            $valores[] = $idRuta;
        }
        return self::consultar($bd, $condicion, $valores);
    }

    // RF-RUT-04: rutas cuyo destino es la instalación del operario
    public static function deInstalacion(PDO $bd, int $idInstalacion, ?int $idRuta = null): array
    {
        $condicion = 'r.id_instalacion_destino = ?';
        $valores = [$idInstalacion];
        if ($idRuta !== null) {
            $condicion .= ' AND r.id_ruta = ?';
            $valores[] = $idRuta;
        }
        return self::consultar($bd, $condicion, $valores);
    }

    // agrega a cada ruta su cuadrilla y sus paradas en orden de visita
    private static function consultar(PDO $bd, string $condicion, array $valores): array
    {
        $consulta = $bd->prepare(self::SQL_DETALLE . "WHERE $condicion ORDER BY r.iniciada DESC, r.fecha_hora_inicio, r.id_ruta");
        $consulta->execute($valores);
        $rutas = $consulta->fetchAll();
        if (!$rutas) {
            return [];
        }

        $ids = array_column($rutas, 'id');
        $marcas = implode(', ', array_fill(0, count($ids), '?'));

        $cuadrillas = [];
        $consulta = $bd->prepare(
            "SELECT rc.id_ruta, u.id_usuario AS id, u.nombre, rc.es_coordinador AS esCoordinador, c.esta_trabajando AS estaTrabajando
             FROM ruta_cuadrillero rc
             JOIN usuario u ON u.id_usuario = rc.id_cuadrillero
             JOIN cuadrillero c ON c.id_usuario = rc.id_cuadrillero
             WHERE rc.id_ruta IN ($marcas) ORDER BY rc.es_coordinador DESC, u.nombre"
        );
        $consulta->execute($ids);
        foreach ($consulta as $fila) {
            $cuadrillas[$fila['id_ruta']][] = [
                'id' => (int) $fila['id'], 'nombre' => $fila['nombre'],
                'esCoordinador' => (bool) $fila['esCoordinador'], 'estaTrabajando' => (bool) $fila['estaTrabajando'],
            ];
        }

        // la ruta de resolución tiene una sola parada: el contenedor de la incidencia
        $paradas = [];
        $consulta = $bd->prepare(
            "SELECT rc.id_ruta, c.id_contenedor AS id, rc.orden, c.latitud, c.longitud,
                    DATE_FORMAT(c.fecha_ultima_recogida, '%d/%m/%Y %H:%i') AS ultimaRecogida
             FROM ruta_contenedor rc JOIN contenedor c USING (id_contenedor)
             WHERE rc.id_ruta IN ($marcas)
             UNION ALL
             SELECT r.id_ruta, c.id_contenedor, 1, c.latitud, c.longitud,
                    DATE_FORMAT(c.fecha_ultima_recogida, '%d/%m/%Y %H:%i')
             FROM ruta r JOIN incidencia inc ON inc.id_incidencia = r.id_incidencia JOIN contenedor c ON c.id_contenedor = inc.id_contenedor
             WHERE r.id_ruta IN ($marcas)
             ORDER BY 1, 3"
        );
        $consulta->execute([...$ids, ...$ids]);
        foreach ($consulta as $fila) {
            $paradas[$fila['id_ruta']][] = [
                'id' => (int) $fila['id'], 'orden' => (int) $fila['orden'],
                'latitud' => $fila['latitud'], 'longitud' => $fila['longitud'], 'ultimaRecogida' => $fila['ultimaRecogida'],
            ];
        }

        return array_map(fn($r) => [
            ...$r,
            'id' => (int) $r['id'],
            'codigo' => self::codigo((int) $r['id']),
            'iniciada' => (bool) $r['iniciada'],
            'idIncidencia' => $r['idIncidencia'] === null ? null : (int) $r['idIncidencia'],
            'rutaUltimaCamion' => $r['rutaUltimaCamion'] === null ? null : (int) $r['rutaUltimaCamion'],
            'idInstalacion' => (int) $r['idInstalacion'],
            'cuadrilleros' => $cuadrillas[$r['id']] ?? [],
            'contenedores' => $paradas[$r['id']] ?? [],
        ], $rutas);
    }

    // próxima fecha y hora de inicio: la programada si nunca terminó, o el siguiente día de su frecuencia; null si ya no se repite
    public static function proximoInicio(string $inicio, ?string $fin, array $dias): ?DateTime
    {
        $base = new DateTime($inicio);
        if ($fin === null) {
            return $base;
        }
        if (!$dias) {
            return null;
        }
        $finalizada = new DateTime($fin);
        $candidato = (clone $finalizada)->setTime((int) $base->format('H'), (int) $base->format('i'));
        if ($candidato <= $finalizada) {
            $candidato->modify('+1 day');
        }
        for ($i = 0; $i < 7; $i++) {
            if (in_array(self::DIAS[(int) $candidato->format('N') - 1], $dias, true)) {
                return $candidato;
            }
            $candidato->modify('+1 day');
        }
        return null;
    }

    // RF-CON-02: el contenedor es una parada de una ruta en curso de la que participa el cuadrillero
    public static function contenedorEnRutaIniciada(PDO $bd, int $idCuadrillero, int $idContenedor): bool
    {
        $consulta = $bd->prepare(
            'SELECT 1 FROM ruta r JOIN ruta_cuadrillero rc ON rc.id_ruta = r.id_ruta
             LEFT JOIN incidencia inc ON inc.id_incidencia = r.id_incidencia
             WHERE rc.id_cuadrillero = ? AND r.iniciada
               AND (inc.id_contenedor = ? OR EXISTS (SELECT 1 FROM ruta_contenedor rct WHERE rct.id_ruta = r.id_ruta AND rct.id_contenedor = ?))
             LIMIT 1'
        );
        $consulta->execute([$idCuadrillero, $idContenedor, $idContenedor]);
        return (bool) $consulta->fetch();
    }

    // RF-RUT-03: al iniciar, la cuadrilla pasa a trabajar, el camión a circular y la incidencia a estar en curso
    public static function iniciar(PDO $bd, array $ruta, int $idUsuario): bool
    {
        $bd->beginTransaction();
        try {
            $consulta = $bd->prepare(
                'UPDATE ruta SET iniciada = TRUE, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_ruta = ? AND NOT iniciada'
            );
            $consulta->execute([$idUsuario, $ruta['id']]);
            if ($consulta->rowCount() === 0) {
                $bd->rollBack();
                return false;
            }

            $bd->prepare(
                'UPDATE cuadrillero SET esta_trabajando = TRUE WHERE id_usuario IN (SELECT id_cuadrillero FROM ruta_cuadrillero WHERE id_ruta = ?)'
            )->execute([$ruta['id']]);

            // una ruta solo puede ser la última de un camión, así que se libera de cualquier otro
            $bd->prepare('UPDATE camion SET id_ruta_ultima = NULL WHERE id_ruta_ultima = ? AND matricula <> ?')
                ->execute([$ruta['id'], $ruta['matricula']]);
            $bd->prepare(
                "UPDATE camion SET estado = 'En circulación', id_ruta_ultima = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ?
                 WHERE matricula = ?"
            )->execute([$ruta['id'], $idUsuario, $ruta['matricula']]);

            if ($ruta['idIncidencia'] !== null) {
                $bd->prepare(
                    "UPDATE incidencia SET estado = 'En curso', fecha_modificacion = NOW(), id_usuario_modificacion = ?
                     WHERE id_incidencia = ? AND estado = 'Abierta'"
                )->execute([$idUsuario, $ruta['idIncidencia']]);
            }

            $bd->commit();
            return true;
        } catch (PDOException $e) {
            $bd->rollBack();
            throw $e;
        }
    }

    // RF-INS-04, RF-RUT-04: el operario finaliza la ruta y registra la nueva ocupación de su instalación
    public static function finalizar(PDO $bd, array $ruta, int $idOperario, float $ocupacion): bool
    {
        $bd->beginTransaction();
        try {
            $consulta = $bd->prepare(
                'UPDATE ruta SET iniciada = FALSE, ultima_finalizacion = NOW(), id_operario_finaliza = ?,
                        fecha_modificacion = NOW(), id_usuario_modificacion = ?
                 WHERE id_ruta = ? AND iniciada'
            );
            $consulta->execute([$idOperario, $idOperario, $ruta['id']]);
            if ($consulta->rowCount() === 0) {
                $bd->rollBack();
                return false;
            }

            $bd->prepare(
                'UPDATE cuadrillero SET esta_trabajando = FALSE WHERE id_usuario IN (SELECT id_cuadrillero FROM ruta_cuadrillero WHERE id_ruta = ?)'
            )->execute([$ruta['id']]);
            $bd->prepare(
                "UPDATE camion SET estado = 'No disponible', fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE matricula = ?"
            )->execute([$idOperario, $ruta['matricula']]);
            Instalacion::actualizarOcupacion($bd, $ruta['idInstalacion'], $ocupacion, $idOperario);

            $bd->commit();
            return true;
        } catch (PDOException $e) {
            $bd->rollBack();
            throw $e;
        }
    }
}
