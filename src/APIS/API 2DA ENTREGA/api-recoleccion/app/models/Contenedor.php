<?php

require_once __DIR__ . '/../database/Database.php';

class Contenedor
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = Database::conectar();
    }

    public function listar()
    {
        $sql = "SELECT * FROM contenedores";

        $resultado = $this->conexion->query($sql);

        $contenedores = [];

        while ($fila = $resultado->fetch_assoc()) {
            $contenedores[] = $fila;
        }

        return $contenedores;
    }

    public function buscarPorId($id_conenedor)
    {
        $sql = "SELECT * FROM contenedores WHERE id_contenedor = ?";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $id_conenedor);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    public function crear($datos)
    {
        $sql = "INSERT INTO contenedores
                (id_contenedor, estado_operativo, estado_actividad, tipo_residuo, capacidad_total, capacidad_actual, capacidad_alerta, latitud, longitud, id_ruta, fecha_creacion)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
             "ssssdddddss",
            $datos["id_contenedor"],
            $datos["estado_operativo"],
            $datos["estado_actividad"],
            $datos["tipo_residuo"],
            $datos["capacidad_actual"],
            $datos["capacidad_alerta"],
            $datos["latitud"],
            $datos["longitud"],
            $datos["id_ruta"],
            $datos["fecha_creacion"],



        );

        return $stmt->execute();
    }

    public function actualizar($id_conenedor, $datos)
    {
        $sql = "UPDATE contenedores
                SET estado_operativo = ?,
                    estado_actividad = ?,
                    tipo_residuo = ?,
                    capacidad_total = ?,
                    capacidad_actual = ?,
                    capacidad_alerta = ?,
                    latitud = ?,
                    longitud = ?,
                    id_ruta =?,
                    fecha_creacion = ?
                WHERE id_contenedor= ?";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
            
            "sssdddddsss",

            $datos["id_contenedor"],
            $datos["estado_operativo"],
            $datos["estado_actividad"],
            $datos["tipo_residuo"],
            $datos["capacidad_actual"],
            $datos["capacidad_alerta"],
            $datos["latitud"],
            $datos["longitud"],
            $datos["id_ruta"],
            $datos["fecha_creacion"],

        );

        return $stmt->execute();
    }

    public function eliminar($id_conenedor)
    {

    $sql = "DELETE FROM contenedores WHERE id_contenedor=?";

    $stmt = $this->conexion->prepare($sql);
    $stmt->bind_param("s", $id);


    return $stmt->execute();

    }

}