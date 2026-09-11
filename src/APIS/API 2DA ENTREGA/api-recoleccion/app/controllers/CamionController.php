<?php

require_once __DIR__ . '/../models/Camion.php';

class CamionController
{
    private $camion;

    public function __construct()
    {
        $this->camion = new Camion();
    }

    public function listar()
    {
        echo json_encode(
            $this->camion->listar(),
            JSON_PRETTY_PRINT
        );
    }

    public function detalle($matricula)
    {
        $data = $this->camion->buscarPorMatricula($matricula);

        if ($data) {
            echo json_encode(
                $data,
                JSON_PRETTY_PRINT
            );
        } else {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Camión no encontrado"
            ]);
        }
    }

    public function crear()
    {
        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!$datos) {
            http_response_code(400);

            echo json_encode([
                "mensaje" => "Datos inválidos"
            ]);

            return;
        }

        $resultado = $this->camion->crear($datos);

        if ($resultado) {
            http_response_code(201);

            echo json_encode([
                "mensaje" => "Camión creado correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al crear el camión"
            ]);
        }
    }

    public function actualizar($matricula)
    {
        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!$datos) {
            http_response_code(400);

            echo json_encode([
                "mensaje" => "Datos inválidos"
            ]);

            return;
        }

        $camion = $this->camion->buscarPorMatricula($matricula);

        if (!$camion) {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Camión no encontrado"
            ]);

            return;
        }

        $resultado = $this->camion->actualizar(
            $matricula,
            $datos
        );

        if ($resultado) {
            echo json_encode([
                "mensaje" => "Camión actualizado correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al actualizar el camión"
            ]);
        }
    }

    public function eliminar($matricula)
    {

      $camion = $this->camion->buscarPorMatricula($matricula);

    if (!$camion) {
        http_response_code(404);

        echo json_encode([
            "mensaje" => "Camión no encontrado"
        ]);

        return;
    }

    $resultado = $this->camion->eliminar($matricula);

    if ($resultado) {
        echo json_encode([
            "mensaje" => "Camión eliminado correctamente"
        ]);
    } else {
        http_response_code(500);

        echo json_encode([
            "mensaje" => "Error al eliminar el camión"
        ]);
    }

    }

}