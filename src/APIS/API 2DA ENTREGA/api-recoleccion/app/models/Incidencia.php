<?php

require_once __DIR__ . '/../database/Database.php';

class Incidencia
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = Database::conectar();
    }

    private function generarUuid()
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public function listar()
    {
        $sql = "SELECT * FROM incidencia";

        $resultado = $this->conexion->query($sql);

        $incidencias = [];

        while ($fila = $resultado->fetch_assoc()) {
            $incidencias[] = $fila;
        }

        return $incidencias;
    }

    public function buscarPorUuid($uuid)
    {
        $sql = "SELECT * FROM incidencia WHERE uuid = ?";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $uuid);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    public function crear($datos)
    {
        $uuid = $this->generarUuid();
        $estado = $datos["estado"] ?? "abierta";
        $fecha = date("Y-m-d");
        $hora = date("H:i:s");

        $tipo = $datos["tipo"] ?? null;
        $descripcion = $datos["descripcion"] ?? null;
        $foto = $datos["foto"] ?? null;

        $sql = "INSERT INTO incidencia
                (uuid, motivo, tipo, descripcion, foto, estado, fecha, hora, id_contenedor, id_usuario)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
            "ssssssssii",
            $uuid,
            $datos["motivo"],
            $tipo,
            $descripcion,
            $foto,
            $estado,
            $fecha,
            $hora,
            $datos["id_contenedor"],
            $datos["id_usuario"]
        );

        if ($stmt->execute()) {
            return $uuid;
        }

        return false;
    }

    public function actualizar($uuid, $datos)
    {
        $sql = "UPDATE incidencia
                SET motivo = ?,
                    tipo = ?,
                    descripcion = ?,
                    foto = ?,
                    estado = ?
                WHERE uuid = ?";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
            "ssssss",
            $datos["motivo"],
            $datos["tipo"],
            $datos["descripcion"],
            $datos["foto"],
            $datos["estado"],
            $uuid
        );

        return $stmt->execute();
    }

    public function eliminar($uuid)
    {
        $sql = "DELETE FROM incidencia WHERE uuid = ?";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $uuid);

        return $stmt->execute();
    }
}