<?php

header("Content-Type: application/json");

// Obtiene la ruta solicitada
$ruta = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

// Quita la parte de la carpeta del proyecto
$ruta = str_replace("/api_gestion_practica", "", $ruta);

// Según la ruta, carga el archivo correspondiente
switch ($ruta) {

    case "/":
    case "":
    case "/index.php":
        echo json_encode([
            "mensaje" => "API Gestión funcionando correctamente"
        ]);
        break;

    case "/contenedores":
        require_once "routes/contenedores.php";
        break;

    default:
        http_response_code(404);
        echo json_encode([
            "error" => "Ruta no encontrada"
        ]);

case "/camiones":
    require_once "routes/camiones.php";
    break;

} 
