<?php
// modelo mínimo: el resto de instalaciones (RF-INS) se arma cuando encaremos ese módulo
class Instalacion
{
    public static function existeActiva(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare("SELECT 1 FROM instalacion WHERE id_instalacion = ? AND estado_operativo <> 'Fuera de servicio'");
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }
}
