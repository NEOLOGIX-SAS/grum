<?php
require_once __DIR__ . '/Ruta.php';

class Incidencia
{
    public const MOTIVOS = ['Rotura', 'Desborde', 'Basura fuera de lugar', 'Vandalizado', 'Otro'];

    // minutos desde la apertura (hasta la resolución, o ninguno si se canceló) y ubicación del contenedor para el mapa (RF-MAP-02)
    private const SQL_BASE = "SELECT id_incidencia AS id, motivo, descripcion, estado, id_contenedor AS idContenedor, latitud, longitud,
            DATE_FORMAT(fecha_hora_creacion, '%d/%m/%Y %H:%i') AS fecha,
            DATE_FORMAT(fecha_hora_resolucion, '%d/%m/%Y %H:%i') AS fechaResolucion,
            IF(estado = 'Cancelada', NULL,
               TIMESTAMPDIFF(MINUTE, fecha_hora_creacion, COALESCE(fecha_hora_resolucion, NOW()))) AS minutos
         FROM incidencia JOIN contenedor USING (id_contenedor) ";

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

    // columnas por las que el administrador puede ordenar (RF-INC-02)
    private const ORDENES = [
        'id' => 'id_incidencia DESC',
        'motivo' => 'motivo, id_incidencia DESC',
        'estado' => 'estado, id_incidencia DESC',
        'creacion' => 'fecha_hora_creacion DESC, id_incidencia DESC',
        'resolucion' => 'fecha_hora_resolucion IS NULL, fecha_hora_resolucion DESC, id_incidencia DESC',
    ];

    public static function todas(PDO $bd, string $orden): array
    {
        $consulta = $bd->query(self::SQL_BASE . 'ORDER BY ' . (self::ORDENES[$orden] ?? self::ORDENES['id']));
        return array_map([self::class, 'formatear'], $consulta->fetchAll());
    }

    // RF-MAP-02: el mapa solo muestra las abiertas, que son una parte chica del total
    public static function abiertas(PDO $bd): array
    {
        $consulta = $bd->query(self::SQL_BASE . "WHERE estado = 'Abierta'");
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

    public static function crear(PDO $bd, int $idUsuario, string $motivo, int $idContenedor, string $descripcion): array
    {
        $bd->prepare(
            'INSERT INTO incidencia (motivo, descripcion, id_usuario_reporta, id_contenedor) VALUES (?, ?, ?, ?)'
        )->execute([$motivo, $descripcion, $idUsuario, $idContenedor]);

        $consulta = $bd->prepare(self::SQL_BASE . 'WHERE id_incidencia = ?');
        $consulta->execute([$bd->lastInsertId()]);
        return self::formatear($consulta->fetch());
    }

    // RF-INC-02: el cuadrillero solo ve las incidencias de las rutas de resolución que tiene asignadas; la ruta cancelada ya no se la asigna
    public static function deCuadrillero(PDO $bd, int $idCuadrillero): array
    {
        $consulta = $bd->prepare(
            self::SQL_BASE . 'WHERE id_incidencia IN (SELECT r.id_incidencia FROM ruta r JOIN ruta_cuadrillero rc ON rc.id_ruta = r.id_ruta
                                                      WHERE rc.id_cuadrillero = ? AND r.fecha_cancelacion IS NULL)
                              ORDER BY fecha_hora_creacion DESC, id_incidencia DESC'
        );
        $consulta->execute([$idCuadrillero]);
        return array_map([self::class, 'formatear'], $consulta->fetchAll());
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
