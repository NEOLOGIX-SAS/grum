<?php

require_once __DIR__ . '/../models/Instalacion.php';

class InstalacionController
{
    private $instalacion;

    public function __construct()
    {
        $this->instalacion = new Instalacion();
    }

    public function listar()
    {
        echo json_encode(
            $this->instalacion->listar(),
            JSON_PRETTY_PRINT
        );
    }

    public function detalle($rut)
    {
        $data = $this->instalacion->buscarPorRut($rut);

        if ($data) {
            echo json_encode(
                $data,
                JSON_PRETTY_PRINT
            );
        } else {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Instalación no encontrada"
            ]);
        }
    }

    public function crear()
    {
        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!$datos || empty($datos["rut"]) || empty($datos["tipo"])) {
            http_response_code(400);

            echo json_encode([
                "mensaje" => "Datos inválidos: rut y tipo son obligatorios"
            ]);

            return;
        }

        $resultado = $this->instalacion->crear($datos);

        if ($resultado) {
            http_response_code(201);

            echo json_encode([
                "mensaje" => "Instalación creada correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al crear la instalación"
            ]);
        }
    }

    public function actualizar($rut)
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

        $existe = $this->instalacion->buscarPorRut($rut);

        if (!$existe) {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Instalación no encontrada"
            ]);

            return;
        }

        $resultado = $this->instalacion->actualizar($rut, $datos);

        if ($resultado) {
            echo json_encode([
                "mensaje" => "Instalación actualizada correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al actualizar la instalación"
            ]);
        }
    }

    public function eliminar($rut)
    {
        $existe = $this->instalacion->buscarPorRut($rut);

        if (!$existe) {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Instalación no encontrada"
            ]);

            return;
        }

        $resultado = $this->instalacion->eliminar($rut);

        if ($resultado) {
            echo json_encode([
                "mensaje" => "Instalación eliminada correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al eliminar la instalación"
            ]);
        }
    }
}