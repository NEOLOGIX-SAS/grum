<?php
$perfil = 'cuadrillero';
$titulo = 'Incidencias';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INC-02, RF-INC-04, RF-RUT-03: las incidencias de las rutas de resolución del cuadrillero, de la más nueva a la más vieja, con su ruta -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Mis incidencias</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaIncidencias',
      'sentidoInicial' => 'descending',
      'columnas' => [
        'ID' => 9,
        'Motivo' => 15,
        'Estado' => 12,
        'Contenedor' => 12,
        'Ruta' => 12,
        'Creación' => 15,
        'Resolución' => 15,
        'Tiempo' => ['ancho' => 10, 'orden' => false],
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
