<?php

class Camion
{

    public function listar()
    {
        return [
            [
                "id" => 1,
                "patente" => "STP 1234",
                "estado" => "Disponible"
            ],
            [
                "id" => 2,
                "patente" => "XYZ789",
                "estado" => "En mantenimiento"
            ]
        ];
    }

}

?>