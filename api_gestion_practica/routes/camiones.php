<?php

require_once __DIR__ . "/../controllers/CamionController.php";

$controller = new CamionController();

$metodo = $_SERVER["REQUEST_METHOD"];

switch ($metodo) {

    case "GET":
        $controller->obtenerCamiones();
        break;

    case "POST":
        $controller->registrarCamion();
        break;

    case "PUT":
        $controller->actualizarCamion();
        break;

    case "DELETE":
        $controller->eliminarCamion();
        break;

    default:
        http_response_code(405);

        echo json_encode([
            "error" => "Método no permitido"
        ]);
}