<?php
// la contraseña se une al salt y se hashea con SHA-256 (hexadecimal en minúsculas)
function hashClave(string $clave, string $salt): string
{
    return hash('sha256', $clave . $salt);
}

// salt de 12 caracteres alfanuméricos elegidos con el generador aleatorio seguro del sistema
function generarSalt(int $largo = 12): string
{
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $salt = '';
    for ($i = 0; $i < $largo; $i++) {
        $salt .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    }
    return $salt;
}

function nombreValido(string $nombre): bool
{
    return preg_match('/^[\p{L} ]+$/u', $nombre) === 1 && mb_strlen($nombre) <= 100;
}

function emailValido(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 254;
}

// 12 caracteres o más, con minúscula, mayúscula, número y carácter especial
function claveValida(string $clave): bool
{
    return mb_strlen($clave) >= 12 && preg_match('/\p{Ll}/u', $clave) === 1 && preg_match('/\p{Lu}/u', $clave) === 1
        && preg_match('/[0-9]/', $clave) === 1 && preg_match('/[^\p{L}\p{N}]/u', $clave) === 1;
}

// formato de 8 dígitos y dígito verificador uruguayo (pesos 2,9,8,7,6,3,4 sobre los primeros 7)
function ciValida(string $ci): bool
{
    if (preg_match('/^[0-9]{8}$/', $ci) !== 1) {
        return false;
    }
    $pesos = [2, 9, 8, 7, 6, 3, 4];
    $suma = 0;
    for ($i = 0; $i < 7; $i++) {
        $suma += (int) $ci[$i] * $pesos[$i];
    }
    $resto = $suma % 10;
    $verificador = $resto === 0 ? 0 : 10 - $resto;
    return $verificador === (int) $ci[7];
}

// contraseña aleatoria que cumple claveValida(): un carácter de cada tipo exigido, el resto al azar
function generarClaveTemporal(int $largo = 14): string
{
    $minusculas = 'abcdefghijklmnopqrstuvwxyz';
    $mayusculas = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $numeros = '0123456789';
    $especiales = '!@#$%&*-_';
    $todos = $minusculas . $mayusculas . $numeros . $especiales;

    $clave = [
        $minusculas[random_int(0, strlen($minusculas) - 1)],
        $mayusculas[random_int(0, strlen($mayusculas) - 1)],
        $numeros[random_int(0, strlen($numeros) - 1)],
        $especiales[random_int(0, strlen($especiales) - 1)],
    ];
    for ($i = count($clave); $i < $largo; $i++) {
        $clave[] = $todos[random_int(0, strlen($todos) - 1)];
    }
    shuffle($clave);
    return implode('', $clave);
}

// RUT de la DGI: 12 dígitos, empieza entre 01 y 21, posiciones 3 a 8 no todas en cero, 9 y 10 en "00" y dígito verificador módulo 11
function rutValido(string $rut): bool
{
    if (preg_match('/^[0-9]{12}$/', $rut) !== 1) {
        return false;
    }
    $prefijo = (int) substr($rut, 0, 2);
    if ($prefijo < 1 || $prefijo > 21 || substr($rut, 2, 6) === '000000' || substr($rut, 8, 2) !== '00') {
        return false;
    }
    $pesos = [4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    $suma = 0;
    for ($i = 0; $i < 11; $i++) {
        $suma += (int) $rut[$i] * $pesos[$i];
    }
    $verificador = 11 - ($suma % 11);
    if ($verificador === 11) {
        $verificador = 0;
    } elseif ($verificador === 10) {
        $verificador = 1;
    }
    return $verificador === (int) $rut[11];
}
