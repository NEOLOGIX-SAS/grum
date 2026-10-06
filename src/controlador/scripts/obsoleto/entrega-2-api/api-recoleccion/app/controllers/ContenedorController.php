<?php

require_once __DIR__ . "/../models/Contenedor.php";

class ContenedorController
{

    public function obtenerContenedores()
    {
        $modelo = new Contenedor();

        echo json_encode([
            "contenedores" => $modelo->listar()
        ]);
    }


    public function registrarContenedor()
    {
        $datos = json_decode(file_get_contents("php://input"), true);

        echo json_encode([
            "mensaje" => "Contenedor registrado correctamente",
            "datos_recibidos" => $datos
        ]);
    }

public function actualizarContenedor()
{
    $datos = json_decode(file_get_contents("php://input"), true);

    echo json_encode([
        "mensaje" => "Contenedor actualizado correctamente",
        "datos_recibidos" => $datos
    ]);
}

public function eliminarContenedor()
{
    echo json_encode([
        "mensaje" => "Contenedor eliminado correctamente"
    ]);
}




}

?>