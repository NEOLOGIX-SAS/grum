// API CENTRO DE ACOPIO

<?php

require_once __DIR__ . '/../database/Database.php';

class Instalacion
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = Database::conectar();
    }

    public function listar()
    {
        $sql = "SELECT * FROM instalacion_acopio_vertedero";

        $resultado = $this->conexion->query($sql);

        $instalacion_acopio_vertedero = [];

        while ($fila = $resultado->fetch_assoc()) {
            $instalacion_acopio_vertedero[] = $fila;
        }

        return $instalacion_acopio_vertedero;
    }

    public function buscarPorRut($rut)
    {
        $sql = "SELECT * FROM instalacion_acopio_vertedero WHERE rut = ?";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $rut);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    public function crear($datos)
    {
        $sql = "INSERT INTO instalacion_acopio_vertedero
                (rut, tipo, direccion, latitud, longitud,)
                VALUES (?, ?, ?, ?, ?,)";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
             "sssdds",
            $datos["rut"],
            $datos["tipo"],
            $datos["direccion"],
            $datos["latitud"],
            $datos["longitud"],
        );

        return $stmt->execute();
    }

    public function actualizar($rut, $datos)
    {
        $sql = "UPDATE instalacion_acopio_vertedero
                SET rut = ?,
                    tipo = ?,
                    direccion = ?,
                    latitud = ?,
                    longitud = ?,

                 WHERE rut = ?";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param(
            
            "sssdds",

            $datos["rut"],
            $datos["tipo"],
            $datos["direccion"],
            $datos["latitud"],
            $datos["longitud"],
            $rut
      
        );

        return $stmt->execute();
    }

    public function eliminar($rut)
    {

    $sql = "DELETE FROM instalacion_acopio_vertedero  WHERE rut=?";

    $stmt = $this->conexion->prepare($sql);
    $stmt->bind_param("s", $rut);


    return $stmt->execute();

    }

}
