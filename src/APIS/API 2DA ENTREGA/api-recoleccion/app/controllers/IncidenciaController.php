<?php

require_once __DIR__ . '/../models/Incidencia.php';

class IncidenciaController
{
    private $incidencia;

    public function __construct()
    {
        $this->incidencia = new Incidencia();
    }

    public function listar()
    {
        echo json_encode(
            $this->incidencia->listar(),
            JSON_PRETTY_PRINT
        );
    }

    public function detalle($uuid)
    {
        $data = $this->incidencia->buscarPorUuid($uuid);

        if ($data) {
            echo json_encode(
                $data,
                JSON_PRETTY_PRINT
            );
        } else {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Incidencia no encontrada"
            ]);
        }
    }

    public function crear()
    {
        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!$datos || empty($datos["motivo"]) || empty($datos["id_contenedor"]) || empty($datos["id_usuario"])) {
            http_response_code(400);

            echo json_encode([
                "mensaje" => "Datos inválidos: motivo, id_contenedor e id_usuario son obligatorios"
            ]);

            return;
        }

        $uuid = $this->incidencia->crear($datos);

        if ($uuid) {
            http_response_code(201);

            echo json_encode([
                "mensaje" => "Incidencia creada correctamente",
                "uuid" => $uuid
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al crear la incidencia"
            ]);
        }
    }

    public function actualizar($uuid)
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

        $existe = $this->incidencia->buscarPorUuid($uuid);

        if (!$existe) {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Incidencia no encontrada"
            ]);

            return;
        }

        $resultado = $this->incidencia->actualizar($uuid, $datos);

        if ($resultado) {
            echo json_encode([
                "mensaje" => "Incidencia actualizada correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al actualizar la incidencia"
            ]);
        }
    }

    public function eliminar($uuid)
    {
        $existe = $this->incidencia->buscarPorUuid($uuid);

        if (!$existe) {
            http_response_code(404);

            echo json_encode([
                "mensaje" => "Incidencia no encontrada"
            ]);

            return;
        }

        $resultado = $this->incidencia->eliminar($uuid);

        if ($resultado) {
            echo json_encode([
                "mensaje" => "Incidencia eliminada correctamente"
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                "mensaje" => "Error al eliminar la incidencia"
            ]);
        }
    }
}