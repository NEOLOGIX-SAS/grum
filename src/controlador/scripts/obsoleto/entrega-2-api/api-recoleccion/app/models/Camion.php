<?php

require_once __DIR__ . '/../database/Database.php';

class Camion
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = Database::conectar();
    }

    public function listar()
    {
        $sql = "SELECT * FROM camion";

        $resultado = $this->conexion->query($sql);

        $camiones = [];

        while ($fila = $resultado->fetch_assoc()) {
            $camiones[] = $fila;
        }

        return $camiones;
    }

    public function buscarPorMatricula($matricula)
    {
        $sql = "SELECT * FROM camion WHERE matricula = ?";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $matricula);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    public function crear($datos)
    {
        $sql = "INSERT INTO camion
                (matricula, marca, modelo, año, nafta, carga_maxima, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
            "sssidds",
            $datos["matricula"],
            $datos["marca"],
            $datos["modelo"],
            $datos["año"],
            $datos["nafta"],
            $datos["carga_maxima"],
            $datos["estado"]
        );

        return $stmt->execute();
    }

    public function actualizar($matricula, $datos)
    {
        $sql = "UPDATE camion
                SET marca = ?,
                    modelo = ?,
                    año = ?,
                    nafta = ?,
                    carga_maxima = ?,
                    estado = ?
                WHERE matricula = ?";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
            "ssiddss",
            $datos["marca"],
            $datos["modelo"],
            $datos["año"],
            $datos["nafta"],
            $datos["carga_maxima"],
            $datos["estado"],
            $matricula
        );

        return $stmt->execute();
    }

    public function eliminar($matricula)
    {

    $sql = "DELETE FROM camion WHERE matricula=?";

    $stmt = $this->conexion->prepare($sql);
    $stmt->bind_param("s", $matricula);


    return $stmt->execute();

    }

}