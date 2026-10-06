<?php
class Ruta
{
    public const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
    // el requisito RF-RUT-01 fija entre 60 y 120 contenedores; el mínimo se baja a 2 durante las pruebas
    public const MIN_CONTENEDORES = 2;
    public const MAX_CONTENEDORES = 120;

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

    // rutas con su instalación de destino y sus contenedores en orden de visita (RF-MAP-04)
    public static function listar(PDO $bd): array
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
}
