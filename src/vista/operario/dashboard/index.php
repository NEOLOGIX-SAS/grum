<?php
$perfil = 'operario';
$titulo = 'Dashboard';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INS-03, RF-INS-04, RF-RUT-04: resumen del operario, su instalación y los camiones que tiene que recibir -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2 id="tituloResumen">Resumen</h2>
  </div>
  <p class="form-usuario-aviso" id="dashboardAviso"></p>
  <div class="stats-grid" id="statsGrid"></div>

  <div class="bloque-titulo">
    <h2>Recepciones pendientes</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaRecepciones',
      'ordenInicial' => 'Salió',
      'columnas' => [
        'ID' => 9,
        'Tipo' => 18,
        'Residuo' => 11,
        'Camión' => 10,
        'Salió' => 15,
        'Paradas' => 17,
        'Coordinador' => 20,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>

  <div class="bloque-titulo">
    <h2>Avisos</h2>
  </div>
  <div class="card-form avisos-dashboard" id="dashboardAvisos"></div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
