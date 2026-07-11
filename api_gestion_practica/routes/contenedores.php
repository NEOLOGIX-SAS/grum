<?php

require_once __DIR__ . "/../controllers/ContenedorController.php";

$controller = new ContenedorController();

$metodo = $_SERVER["REQUEST_METHOD"];

switch ($metodo) {

    case "GET":
        $controller->obtenerContenedores();
        break;

    case "POST":
        $controller->registrarContenedor();
        break;

    case "PUT":
        $controller->actualizarContenedor();
        break;

    case "DELETE":
        $controller->eliminarContenedor();
        break;

    default:
        http_response_code(405);

        echo json_encode([
            "error" => "Método no permitido"
        ]);
}