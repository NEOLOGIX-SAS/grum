<?php

$usuarios = [
    [
        "id" => 1,
        "nombre" => "Administrador",
        "email" => "admin@grum.com",
        "contrasena" => password_hash("admin123", PASSWORD_DEFAULT),
        "rol" => "ADMIN"
    ],
    [
        "id" => 2,
        "nombre" => "Cuadrilla",
        "email" => "cuadrilla@grum.com",
        "contrasena" => password_hash("cuadrilla123", PASSWORD_DEFAULT),
        "rol" => "Cuadrilla"
    ],
    [
        "id" => 3,
        "nombre" => "Operario Vertedero",
        "email" => "operarioVertedero@grum.com",
        "contrasena" => password_hash("vertedero123", PASSWORD_DEFAULT),
        "rol" => "vertedero"
    ]
];