<?php
$perfil = 'operario';
$titulo = 'Camiones';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Camion.php';
?>
<!-- RF-CAM-02: el operario consulta la información de los camiones, buscándolos por su matrícula -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar camiones</h2>
  </div>
  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaCamiones',
      'buscador' => 'Matrícula, marca, modelo o año',
      'ordenInicial' => 'Matrícula',
      'columnas' => [
        'Matrícula' => ['ancho' => 13, 'clave' => 'matricula'],
        'Tipo' => ['ancho' => 10, 'clave' => 'tipo', 'opciones' => array_combine(Camion::TIPOS_CARGA, Camion::TIPOS_CARGA), 'selector' => true],
        'Estado' => ['ancho' => 15, 'clave' => 'estado', 'opciones' => array_combine(Camion::ESTADOS, Camion::ESTADOS)],
        'Carga' => ['ancho' => 12, 'clave' => 'carga'],
        'Tripulación' => ['ancho' => 12, 'clave' => 'tripulacion'],
        'Combustible' => ['ancho' => 13, 'clave' => 'combustible'],
        'Vehículo' => ['ancho' => 25, 'clave' => 'vehiculo'],
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
