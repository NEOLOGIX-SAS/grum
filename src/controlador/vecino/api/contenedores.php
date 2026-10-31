<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/conexion-bd.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../../modelos/Contenedor.php';

// RF-MAP-01: los contenedores del mapa para reportar una incidencia
requerirSesion('vecino');
exigirMetodo('GET');
responderJson(['success' => true, 'data' => Contenedor::ubicaciones($bd)]);
