<?php
require_once __DIR__ . '/../../scripts/sesion.php';

cerrarSesion();
header('Location: ../../../vista/inicio/signin.php');
exit();
