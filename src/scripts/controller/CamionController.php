<?php

require_once __DIR__ . "/../models/Camion.php";

class CamionController
{

    public function obtenerCamiones()
    {
        $modelo = new Camion();

        echo json_encode([
            "camiones" => $modelo->listar()
        ]);
    }


    public function registrarCamion()
    {
        $datos = json_decode(file_get_contents("php://input"), true);

        echo json_encode([
            "mensaje" => "Camión registrado correctamente",
            "datos_recibidos" => $datos
        ]);
    }

public function actualizarCamion()
{
    $datos = json_decode(file_get_contents("php://input"), true);

    echo json_encode([
        "mensaje" => "Camion actualizado correctamente",
        "datos_recibidos" => $datos
    ]);
}

public function eliminarCamion()
{
    echo json_encode([
        "mensaje" => "Camion eliminado correctamente"
    ]);
}


}

?>