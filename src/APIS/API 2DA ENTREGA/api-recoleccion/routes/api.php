<?php

require_once __DIR__ . '/../app/controllers/CamionController.php';
require_once __DIR__ . '/../app/controllers/ContenedorController.php';
require_once __DIR__ . '/../app/controllers/InstalacionController.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$metodo = $_SERVER['REQUEST_METHOD'];

$base = '/api-recoleccion/public';
$ruta = str_replace($base, '', $uri);


// =========================
// CAMIONES
// =========================

if ($ruta === '/camiones' && $metodo === 'GET') {

    $controller = new CamionController();
    $controller->listar();

} elseif ($ruta === '/camiones' && $metodo === 'POST') {

    $controller = new CamionController();
    $controller->crear();

} elseif (preg_match('#^/camiones/([^/]+)$#', $ruta, $matches) && $metodo === 'GET') {

    $controller = new CamionController();
    $controller->detalle($matches[1]);

} elseif (preg_match('#^/camiones/([^/]+)$#', $ruta, $matches) && $metodo === 'PUT') {

    $controller = new CamionController();
    $controller->actualizar($matches[1]);

} elseif (preg_match('#^/camiones/([^/]+)$#', $ruta, $matches) && $metodo === 'DELETE') {

    $controller = new CamionController();
    $controller->eliminar($matches[1]);


// =========================
// CONTENEDORES
// =========================

} elseif ($ruta === '/contenedores' && $metodo === 'GET') {

    $controller = new ContenedorController();
    $controller->obtenerContenedores();

} elseif ($ruta === '/contenedores' && $metodo === 'POST') {

    $controller = new ContenedorController();
    $controller->registrarContenedor();

} elseif (preg_match('#^/contenedores/([^/]+)$#', $ruta, $matches) && $metodo === 'GET') {

    $controller = new ContenedorController();
    $controller->obtenerContenedor($matches[1]);

} elseif (preg_match('#^/contenedores/([^/]+)$#', $ruta, $matches) && $metodo === 'PUT') {

    $controller = new ContenedorController();
    $controller->actualizarContenedor($matches[1]);

} elseif (preg_match('#^/contenedores/([^/]+)$#', $ruta, $matches) && $metodo === 'DELETE') {

    $controller = new ContenedorController();
    $controller->eliminarContenedor($matches[1]);


// =========================
// INSTALACIONES (CENTRO DE ACOPIO / VERTEDERO)
// =========================

} elseif ($ruta === '/instalaciones' && $metodo === 'GET') {

    $controller = new InstalacionController();
    $controller->listar();

} elseif ($ruta === '/instalaciones' && $metodo === 'POST') {

    $controller = new InstalacionController();
    $controller->crear();

} elseif (preg_match('#^/instalaciones/([^/]+)$#', $ruta, $matches) && $metodo === 'GET') {

    $controller = new InstalacionController();
    $controller->detalle($matches[1]);

} elseif (preg_match('#^/instalaciones/([^/]+)$#', $ruta, $matches) && $metodo === 'PUT') {

    $controller = new InstalacionController();
    $controller->actualizar($matches[1]);

} elseif (preg_match('#^/instalaciones/([^/]+)$#', $ruta, $matches) && $metodo === 'DELETE') {

    $controller = new InstalacionController();
    $controller->eliminar($matches[1]);


// =========================
// RUTA NO ENCONTRADA
// =========================

} else {

    http_response_code(404);

    echo json_encode([
        "mensaje" => "Ruta no encontrada"
    ]);
}


