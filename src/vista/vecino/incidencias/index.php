<?php
$perfil = 'vecino';
$titulo = 'Mis incidencias';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INC-02, RF-INC-04: el resumen de las incidencias de todo el sistema y las que reportó el vecino, de la más nueva a la más vieja -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Resumen</h2>
  </div>
  <div class="stats-grid" id="statsGrid"></div>

  <div class="bloque-titulo">
    <h2>Mis reportes</h2>
    <a href="../reportar/index.php" class="btn btn-accent">Reportar incidencia</a>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaIncidencias',
      'sentidoInicial' => 'descending',
      'columnas' => [
        'ID' => 8,
        'Motivo' => 14,
        'Estado' => 11,
        'Contenedor' => 11,
        'Creación' => 14,
        'Resolución' => 14,
        'Tiempo' => ['ancho' => 10, 'orden' => false],
        'Descripción' => ['ancho' => 18, 'orden' => false],
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
