<?php
class Contenedor
{
    public const TIPOS = ['Orgánico', 'Reciclable', 'Mezclado'];
    // 'eliminado' solo se asigna al dar de baja (RF-CON-05)
    public const ESTADOS = ['Funcional', 'Mantenimiento', 'Deshabilitado'];

    public static function existeActivo(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare("SELECT 1 FROM contenedor WHERE id_contenedor = ? AND estado_operativo <> 'Eliminado'");
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }

    public static function crear(PDO $bd, string $tipo, float $latitud, float $longitud, string $estado, float $capacidad, bool $esRepuesto): int
    {
        $bd->prepare(
            'INSERT INTO contenedor (tipo_residuo, latitud, longitud, estado_operativo, capacidad_total, es_repuesto)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$tipo, $latitud, $longitud, $estado, $capacidad, (int) $esRepuesto]);
        return (int) $bd->lastInsertId();
    }

    // RF-CON-01: búsqueda por ID, tipo de residuo y estado operativo; los eliminados no se muestran (RF-CON-05)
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

    // RF-CON-02: el cuadrillero actualiza la fecha y hora de la última recogida
    public static function registrarRecogida(PDO $bd, int $id, string $fecha, int $idUsuario): void
    {
        $bd->prepare(
            'UPDATE contenedor SET fecha_ultima_recogida = ?, fecha_modificacion = NOW(), id_usuario_modificacion = ? WHERE id_contenedor = ?'
        )->execute([$fecha, $idUsuario, $id]);
    }
}
