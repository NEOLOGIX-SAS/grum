<?php
require_once __DIR__ . '/../modelos/Ruta.php';

// el reloj de la base es el que registra las fechas de las rutas, así que las comparaciones se hacen con él
function obtenerFechaHoraBase(PDO $bd): DateTime
{
    return new DateTime($bd->query('SELECT NOW()')->fetchColumn());
}

// estado de la ruta: cancelada, en curso, finalizada (sin frecuencia) o programada, con su próximo inicio; la cancelada no tiene
function calcularEstadoRuta(array $ruta, DateTime $ahora): array
{
    $dias = $ruta['dias'] ? explode(', ', $ruta['dias']) : [];
    $proximo = $ruta['cancelada'] ? null : Ruta::proximoInicio($ruta['inicioCrudo'], $ruta['finCrudo'], $dias);
    $estado = $ruta['cancelada'] ? 'Cancelada' : ($ruta['iniciada'] ? 'En curso' : ($proximo === null ? 'Finalizada' : 'Programada'));
    $atrasada = $estado === 'Programada' && $proximo < $ahora;

    unset($ruta['inicioCrudo'], $ruta['finCrudo'], $ruta['cancelada']);
    return [
        ...$ruta,
        'estado' => $estado,
        'atrasada' => $atrasada,
        'proximoInicio' => $proximo ? $proximo->format('d/m/Y H:i') : null,
        'proximoCrudo' => $proximo,
    ];
}
