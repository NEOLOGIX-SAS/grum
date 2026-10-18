<?php
// rectángulo que encierra el departamento de Montevideo según OpenStreetMap, [[sur, oeste], [norte, este]]; también abarca partes de Canelones, San José y el río
const LIMITES_MONTEVIDEO = [[-34.9381, -56.4314], [-34.7018, -56.0172]];

// las coordenadas de un formulario (false si no llegaron como números) caen dentro de Montevideo
function esUbicacionEnMontevideo($latitud, $longitud): bool
{
    [[$sur, $oeste], [$norte, $este]] = LIMITES_MONTEVIDEO;
    return $latitud !== false && $longitud !== false && $latitud >= $sur && $latitud <= $norte && $longitud >= $oeste && $longitud <= $este;
}
