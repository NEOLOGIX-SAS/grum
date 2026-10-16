<?php
require_once __DIR__ . '/../../core/sesion.php';

cerrarSesion();
header('Location: ../../../vista/inicio/signin.php');
exit();
