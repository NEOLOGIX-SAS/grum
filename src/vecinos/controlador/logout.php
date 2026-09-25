<?php
require_once __DIR__ . '/../../scripts/sesion.php';

cerrarSesion();
header('Location: ../../inicio/vista/signin.php');
exit();
