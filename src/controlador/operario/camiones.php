<?php
require_once __DIR__ . '/../modelos/Camion.php';
require_once __DIR__ . '/../core/sesion.php';

// RF-CAM-02: lo que el operario consulta de un camión: los datos necesarios y opcionales y su estado; la fecha de alta, la última ruta y los
// cambios son datos del administrador
const CAMPOS_CAMION_OPERARIO = ['matricula', 'estado', 'tipoCarga', 'capacidadCarga', 'capacidadTripulacion', 'capacidadCombustible', 'marca', 'modelo', 'anio'];

// RF-CAM-02: el operario consulta la información de un camión por su matrícula, que son 3 letras y 4 números (RF-CAM-01)
function obtenerCamionOperario(PDO $bd, int $idOperario, string $matricula): array
{
    exigirOperario($bd, $idOperario);
    if (!preg_match('/^[A-Z]{3}[0-9]{4}$/', $matricula)) {
        responderJson(['success' => false, 'message' => 'Escribí la matrícula con 3 letras y 4 números, por ejemplo SIM0001.'], 400);
    }
    $camion = Camion::detalle($bd, $matricula);
    if (!$camion) {
        responderJson(['success' => false, 'message' => "No hay ningún camión con la matrícula $matricula."], 404);
    }
    return array_intersect_key($camion, array_flip(CAMPOS_CAMION_OPERARIO));
}
