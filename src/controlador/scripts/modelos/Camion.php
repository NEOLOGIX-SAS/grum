<?php
class Camion
{
    public const TIPOS_CARGA = ['Lateral', 'Trasera', 'Frontal'];
    public const ESTADOS = ['Disponible', 'En circulación', 'No disponible', 'Mantenimiento', 'Dado de baja'];

    public static function estado(PDO $bd, string $matricula): ?string
    {
        $consulta = $bd->prepare('SELECT estado FROM camion WHERE matricula = ?');
        $consulta->execute([$matricula]);
        $estado = $consulta->fetchColumn();
        return $estado === false ? null : $estado;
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

    // RF-RUT-04: el coordinador deja disponible el camión que quedó "No disponible" al terminar la ruta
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
