<?php
require_once __DIR__ . '/../pedido-tabla.php';

class Contenedor
{
    public const TIPOS = ['Orgánico', 'Reciclable', 'Mezclado'];
    // 'eliminado' solo se asigna al dar de baja (RF-CON-05)
    public const ESTADOS = ['Funcional', 'Mantenimiento', 'Deshabilitado'];
    // rectángulo que encierra el departamento de Montevideo según OpenStreetMap, [[sur, oeste], [norte, este]]; también abarca partes de Canelones, San José y el río
    public const LIMITES_MONTEVIDEO = [[-34.9381, -56.4314], [-34.7018, -56.0172]];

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

    public static function crear(PDO $bd, string $tipo, float $latitud, float $longitud, string $estado, float $capacidad, bool $esRepuesto): int
    {
        $bd->prepare(
            'INSERT INTO contenedor (tipo_residuo, latitud, longitud, estado_operativo, capacidad_total, es_repuesto)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$tipo, $latitud, $longitud, $estado, $capacidad, (int) $esRepuesto]);
        return (int) $bd->lastInsertId();
    }

    // RF-CON-01, RF-CON-03, RF-CON-04: contenedores no eliminados por ID, tipos y estados, con cuántas rutas tienen y si llevan más de 72 h sin recoger (los funcionales en la calle, desde el alta si nunca se recogieron)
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

        $consulta = $bd->prepare(
            "SELECT c.id_contenedor AS id, c.tipo_residuo AS tipo, c.estado_operativo AS estado, c.es_repuesto AS esRepuesto,
                    c.capacidad_total AS capacidad, c.latitud, c.longitud,
                    (SELECT COUNT(*) FROM ruta_contenedor rc WHERE rc.id_contenedor = c.id_contenedor) AS rutas,
                    DATE_FORMAT(c.fecha_alta, '%d/%m/%Y') AS fechaAlta,
                    DATE_FORMAT(c.fecha_ultima_recogida, '%d/%m/%Y %H:%i') AS ultimaRecogida,
                    c.estado_operativo = 'Funcional' AND NOT c.es_repuesto
                      AND COALESCE(c.fecha_ultima_recogida, c.fecha_alta) < NOW() - INTERVAL 72 HOUR AS sinRecoger
             FROM contenedor c
             WHERE " . implode(' AND ', $condiciones) . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'c.id_contenedor')
        );
        $consulta->execute($valores);
        return array_map(fn($f) => [...$f, 'esRepuesto' => (bool) $f['esRepuesto'], 'sinRecoger' => (bool) $f['sinRecoger']], $consulta->fetchAll());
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
