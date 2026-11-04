<?php
require_once __DIR__ . '/../../core/respuesta.php';
require_once __DIR__ . '/../../core/sesion.php';
require_once __DIR__ . '/../incidencias.php';

// RF-INC-01: el vecino ubica el contenedor de la incidencia por calle y esquina
requerirSesion('vecino');
exigirMetodo('GET');
responderJson(['success' => true, 'data' => buscarEsquina(trim($_GET['calle'] ?? ''), trim($_GET['esquina'] ?? ''))]);
