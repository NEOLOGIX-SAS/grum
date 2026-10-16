<?php
// la contraseña se une al salt y se hashea con SHA-256 (hexadecimal en minúsculas)
function calcularHashClave(string $clave, string $salt): string
{
    return hash('sha256', $clave . $salt);
}

const ALFABETO_SALT = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

// salt de 12 caracteres alfanuméricos elegidos con el generador aleatorio seguro del sistema
function generarSalt(int $largo = 12): string
{
    $salt = '';
    for ($i = 0; $i < $largo; $i++) {
        $salt .= ALFABETO_SALT[random_int(0, strlen(ALFABETO_SALT) - 1)];
    }
    return $salt;
}

function esNombreValido(string $nombre): bool
{
    return preg_match('/^[\p{L} ]+$/u', $nombre) === 1 && mb_strlen($nombre) <= 100;
}

function esEmailValido(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 254;
}

// 12 caracteres o más, con minúscula, mayúscula, número y carácter especial
function esClaveValida(string $clave): bool
{
    return mb_strlen($clave) >= 12 && preg_match('/\p{Ll}/u', $clave) === 1 && preg_match('/\p{Lu}/u', $clave) === 1
        && preg_match('/[0-9]/', $clave) === 1 && preg_match('/[^\p{L}\p{N}]/u', $clave) === 1;
}

const PESOS_CI = [2, 9, 8, 7, 6, 3, 4];

// formato de 8 dígitos y dígito verificador uruguayo (pesos 2,9,8,7,6,3,4 sobre los primeros 7)
function esCiValida(string $ci): bool
{
    if (preg_match('/^[0-9]{8}$/', $ci) !== 1) {
        return false;
    }
    $suma = 0;
    for ($i = 0; $i < 7; $i++) {
        $suma += (int) $ci[$i] * PESOS_CI[$i];
    }
    $resto = $suma % 10;
    $verificador = $resto === 0 ? 0 : 10 - $resto;
    return $verificador === (int) $ci[7];
}

const CLAVE_MINUSCULAS = 'abcdefghijklmnopqrstuvwxyz';
const CLAVE_MAYUSCULAS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
const CLAVE_NUMEROS = '0123456789';
const CLAVE_ESPECIALES = '!@#$%&*-_';

// contraseña aleatoria que cumple esClaveValida(): un carácter de cada tipo exigido, el resto al azar
function generarClaveTemporal(int $largo = 14): string
{
    $todos = CLAVE_MINUSCULAS . CLAVE_MAYUSCULAS . CLAVE_NUMEROS . CLAVE_ESPECIALES;

    $clave = [
        CLAVE_MINUSCULAS[random_int(0, strlen(CLAVE_MINUSCULAS) - 1)],
        CLAVE_MAYUSCULAS[random_int(0, strlen(CLAVE_MAYUSCULAS) - 1)],
        CLAVE_NUMEROS[random_int(0, strlen(CLAVE_NUMEROS) - 1)],
        CLAVE_ESPECIALES[random_int(0, strlen(CLAVE_ESPECIALES) - 1)],
    ];
    for ($i = count($clave); $i < $largo; $i++) {
        $clave[] = $todos[random_int(0, strlen($todos) - 1)];
    }
    shuffle($clave);
    return implode('', $clave);
}

const PESOS_RUT = [4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

// RUT de la DGI: 12 dígitos, empieza entre 01 y 21, posiciones 3 a 8 no todas en cero, 9 y 10 en "00" y dígito verificador módulo 11
function esRutValido(string $rut): bool
{
    if (preg_match('/^[0-9]{12}$/', $rut) !== 1) {
        return false;
    }
    $prefijo = (int) substr($rut, 0, 2);
    if ($prefijo < 1 || $prefijo > 21 || substr($rut, 2, 6) === '000000' || substr($rut, 8, 2) !== '00') {
        return false;
    }
    $suma = 0;
    for ($i = 0; $i < 11; $i++) {
        $suma += (int) $rut[$i] * PESOS_RUT[$i];
    }
    $verificador = 11 - ($suma % 11);
    if ($verificador === 11) {
        $verificador = 0;
    } elseif ($verificador === 10) {
        $verificador = 1;
    }
    return $verificador === (int) $rut[11];
}
