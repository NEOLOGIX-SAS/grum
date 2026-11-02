<?php
$perfil = 'cuadrillero';
$titulo = 'Dashboard';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-RUT-03, RF-RUT-04, RF-INS-03: resumen del cuadrillero, las rutas que tiene para hoy y lo que necesita atender -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Resumen</h2>
  </div>
  <p class="form-usuario-aviso" id="dashboardAviso"></p>
  <div class="stats-grid" id="statsGrid"></div>

  <div class="bloque-titulo">
    <h2>Rutas de hoy</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaRutasHoy',
      'ordenInicial' => 'Inicio',
      'columnas' => [
        'ID' => 10,
        'Tipo' => 16,
        'Residuo' => 11,
        'Inicio' => 14,
        'Estado' => 13,
        'Camión' => 10,
        'Destino' => 14,
        'Coordinador' => 12,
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
