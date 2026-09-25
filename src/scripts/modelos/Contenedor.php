<?php
class Contenedor
{
    public static function existeActivo(PDO $bd, int $id): bool
    {
        $consulta = $bd->prepare("SELECT 1 FROM contenedor WHERE id_contenedor = ? AND estado_operativo <> 'Eliminado'");
        $consulta->execute([$id]);
        return (bool) $consulta->fetch();
    }
}
