<?php
$perfil = 'administrador';
$vista = 'camiones';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Camion.php';
?>
<!-- camiones (RF-CAM-02, RF-CAM-03) -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar camiones</h2>
    <a href="camiones/modificar.php" class="btn btn-accent">Nuevo camión</a>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaCamiones',
      'buscador' => 'Matrícula, marca, modelo o año',
      'ordenInicial' => 'Matrícula',
      'columnas' => [
        'Matrícula' => ['ancho' => 11, 'clave' => 'matricula'],
        'Tipo' => ['ancho' => 7, 'clave' => 'tipo', 'opciones' => array_combine(Camion::TIPOS_CARGA, Camion::TIPOS_CARGA), 'selector' => true],
        'Estado' => ['ancho' => 12, 'clave' => 'estado', 'opciones' => array_combine(Camion::ESTADOS, Camion::ESTADOS)],
        'Carga' => ['ancho' => 8, 'clave' => 'carga'],
        'Tripulación' => ['ancho' => 9, 'clave' => 'tripulacion'],
        'Combustible' => ['ancho' => 9, 'clave' => 'combustible'],
        'Vehículo' => ['ancho' => 19, 'clave' => 'vehiculo'],
        'Última ruta' => ['ancho' => 10, 'clave' => 'ruta'],
        'Gestión' => 10,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="camiones.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
