<?php
require_once __DIR__ . '/../core/pedido-tabla.php';

class Camion
{
    public const TIPOS_CARGA = ['Lateral', 'Trasera', 'Frontal'];
    public const ESTADOS = ['Disponible', 'En circulación', 'No disponible', 'Mantenimiento', 'Dado de baja'];
    // RF-CAM-02: estados que elige el administrador al modificar; "En circulación" lo pone el inicio de una ruta y "Dado de baja", la baja
    public const ESTADOS_MODIFICABLES = ['Disponible', 'No disponible', 'Mantenimiento'];

    // columnas por las que se puede ordenar el listado de camiones
    public const ORDEN_LISTADO = [
        'matricula' => 'matricula',
        'tipo' => 'tipo_carga',
        'estado' => 'estado',
        'carga' => 'capacidad_carga',
        'tripulacion' => 'capacidad_tripulacion',
        'combustible' => 'capacidad_combustible',
        'vehiculo' => "NULLIF(CONCAT_WS(' ', marca, modelo, anio), '')",
        'ruta' => 'id_ruta_ultima',
    ];

    public static function estado(PDO $bd, string $matricula): ?string
    {
        $consulta = $bd->prepare('SELECT estado FROM camion WHERE matricula = ?');
        $consulta->execute([$matricula]);
        $estado = $consulta->fetchColumn();
        return $estado === false ? null : $estado;
    }

    // RF-REP-02: cantidad de camiones en cada estado, sin los dados de baja, que ya no se usan
    public static function porEstado(PDO $bd): array
    {
        $cantidades = $bd->query('SELECT estado, COUNT(*) FROM camion GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);
        $estados = array_diff(self::ESTADOS, ['Dado de baja']);
        return array_map(fn($estado) => (int) ($cantidades[$estado] ?? 0), array_combine($estados, $estados));
    }

    public static function crear(PDO $bd, array $datos): void
    {
        $bd->prepare(
            'INSERT INTO camion (matricula, capacidad_carga, capacidad_tripulacion, tipo_carga, capacidad_combustible, marca, modelo, anio)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $datos['matricula'], $datos['capacidadCarga'], $datos['capacidadTripulacion'], $datos['tipoCarga'],
            $datos['capacidadCombustible'], $datos['marca'], $datos['modelo'], $datos['anio'],
        ]);
    }

    // RF-CAM-01: un camión dado de baja vuelve a estar disponible con los datos nuevos
    public static function reactivar(PDO $bd, array $datos, int $idAdmin): void
    {
        $bd->prepare(
            "UPDATE camion SET capacidad_carga = ?, capacidad_tripulacion = ?, tipo_carga = ?, capacidad_combustible = ?,
                    marca = ?, modelo = ?, anio = ?, estado = 'Disponible', fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE matricula = ?"
        )->execute([
            $datos['capacidadCarga'], $datos['capacidadTripulacion'], $datos['tipoCarga'], $datos['capacidadCombustible'],
            $datos['marca'], $datos['modelo'], $datos['anio'], $idAdmin, $datos['matricula'],
        ]);
    }

    // RF-CAM-02: camiones por matrícula, marca, modelo o año, por tipos de carga y por estados; devuelve el tramo pedido y una fila de más, que avisa que quedan otras
    public static function listar(PDO $bd, array $filtros): array
    {
        $condiciones = ['TRUE'];
        $valores = [];
        if ($filtros['texto'] !== '') {
            $condiciones[] = '(matricula LIKE ? OR marca LIKE ? OR modelo LIKE ? OR anio = ?)';
            array_push($valores, "%{$filtros['texto']}%", "%{$filtros['texto']}%", "%{$filtros['texto']}%", ctype_digit($filtros['texto']) ? (int) $filtros['texto'] : 0);
        }
        foreach (['tipos' => 'tipo_carga', 'estados' => 'estado'] as $clave => $columna) {
            if ($filtros[$clave]) {
                $condiciones[] = "$columna IN (" . implode(', ', array_fill(0, count($filtros[$clave]), '?')) . ')';
                array_push($valores, ...$filtros[$clave]);
            }
        }

        $consulta = $bd->prepare(
            "SELECT matricula, tipo_carga AS tipoCarga, estado, capacidad_carga AS capacidadCarga,
                    capacidad_tripulacion AS capacidadTripulacion, capacidad_combustible AS capacidadCombustible,
                    marca, modelo, anio, id_ruta_ultima AS idRutaUltima
             FROM camion
             WHERE " . implode(' AND ', $condiciones) . formatearOrdenTramo(self::ORDEN_LISTADO, $filtros, 'matricula')
        );
        $consulta->execute($valores);
        return $consulta->fetchAll();
    }

    public static function buscar(PDO $bd, array $filtros): array
    {
        $condiciones = ['1 = 1'];
        $valores = [];
        if (!empty($filtros['matricula'])) {
            $condiciones[] = 'matricula LIKE ?';
            $valores[] = '%' . $filtros['matricula'] . '%';
        }
        if (!empty($filtros['estado'])) {
            $condiciones[] = 'estado = ?';
            $valores[] = $filtros['estado'];
        }

        $consulta = $bd->prepare(
            "SELECT matricula, capacidad_carga AS capacidadCarga, capacidad_tripulacion AS capacidadTripulacion,
                    tipo_carga AS tipoCarga, capacidad_combustible AS capacidadCombustible, marca, modelo, anio, estado,
                    DATE_FORMAT(fecha_alta, '%d/%m/%Y %H:%i') AS fechaAlta, id_ruta_ultima AS idRutaUltima
             FROM camion WHERE " . implode(' AND ', $condiciones) . ' ORDER BY matricula'
        );
        $consulta->execute($valores);
        return $consulta->fetchAll();
    }

    // RF-CAM-02: todos los datos de un camión, con quién lo modificó por última vez
    public static function detalle(PDO $bd, string $matricula): ?array
    {
        $consulta = $bd->prepare(
            "SELECT c.matricula, c.tipo_carga AS tipoCarga, c.estado, c.capacidad_carga AS capacidadCarga,
                    c.capacidad_tripulacion AS capacidadTripulacion, c.capacidad_combustible AS capacidadCombustible,
                    c.marca, c.modelo, c.anio, c.id_ruta_ultima AS idRutaUltima,
                    DATE_FORMAT(c.fecha_alta, '%d/%m/%Y %H:%i') AS fechaAlta,
                    DATE_FORMAT(c.fecha_modificacion, '%d/%m/%Y %H:%i') AS fechaModificacion,
                    c.id_usuario_modificacion AS idModificador, u.nombre AS modificador
             FROM camion c
             LEFT JOIN usuario u ON u.id_usuario = c.id_usuario_modificacion
             WHERE c.matricula = ?"
        );
        $consulta->execute([$matricula]);
        return $consulta->fetch() ?: null;
    }

    // RF-CAM-02: solo cambian los datos opcionales y el estado, y no si el camión salió a una ruta o se dio de baja
    public static function modificar(PDO $bd, string $matricula, array $opcionales, string $estado, int $idAdmin): bool
    {
        $consulta = $bd->prepare(
            "UPDATE camion SET capacidad_combustible = ?, marca = ?, modelo = ?, anio = ?, estado = ?,
                    fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE matricula = ? AND estado IN ('" . implode("', '", self::ESTADOS_MODIFICABLES) . "')"
        );
        $consulta->execute([
            $opcionales['capacidadCombustible'], $opcionales['marca'], $opcionales['modelo'], $opcionales['anio'], $estado, $idAdmin, $matricula,
        ]);
        return $consulta->rowCount() > 0;
    }

    // RF-CAM-03: la baja no borra la fila; un camión en circulación no se da de baja
    public static function darBaja(PDO $bd, string $matricula, int $idAdmin): bool
    {
        $consulta = $bd->prepare(
            "UPDATE camion SET estado = 'Dado de baja', fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE matricula = ? AND estado NOT IN ('En circulación', 'Dado de baja')"
        );
        $consulta->execute([$idAdmin, $matricula]);
        return $consulta->rowCount() > 0;
    }

    // RF-RUT-04: el coordinador deja disponible el camión que quedó "no disponible" al terminar la ruta
    public static function liberar(PDO $bd, string $matricula, int $idUsuario): bool
    {
        $consulta = $bd->prepare(
            "UPDATE camion SET estado = 'Disponible', fecha_modificacion = NOW(), id_usuario_modificacion = ?
             WHERE matricula = ? AND estado = 'No disponible'"
        );
        $consulta->execute([$idUsuario, $matricula]);
        return $consulta->rowCount() > 0;
    }
}
