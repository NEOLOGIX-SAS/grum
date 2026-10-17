<?php
$perfil = 'administrador';
$vista = 'instalaciones';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Instalacion.php';
?>
<!-- instalaciones (RF-INS-02, RF-INS-03) -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar instalaciones</h2>
    <a href="instalaciones/modificar.php" class="btn btn-accent">Nueva instalación</a>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaInstalaciones',
      'buscador' => 'ID o nombre',
      'columnas' => [
        'ID' => ['ancho' => 6, 'clave' => 'id'],
        'Nombre' => ['ancho' => 20, 'clave' => 'nombre'],
        'Tipo' => ['ancho' => 10, 'clave' => 'tipo', 'opciones' => array_combine(Instalacion::TIPOS, Instalacion::TIPOS), 'selector' => true],
        'Estado' => ['ancho' => 13, 'clave' => 'estado', 'opciones' => array_combine(Instalacion::ESTADOS, Instalacion::ESTADOS)],
        'Residuos' => ['ancho' => 15, 'clave' => 'residuo', 'opciones' => array_combine(Instalacion::TIPOS_RESIDUO, Instalacion::TIPOS_RESIDUO), 'selector' => true],
        'Capacidad' => ['ancho' => 11, 'clave' => 'total'],
        'Ocupación' => ['ancho' => 13, 'clave' => 'ocupada'],
        'Maquinaria' => ['ancho' => 7, 'clave' => 'maquinaria'],
        'Gestión' => 5,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="instalaciones.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
