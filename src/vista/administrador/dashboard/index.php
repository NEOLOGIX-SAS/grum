<?php
$perfil = 'administrador';
$titulo = 'Dashboard';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-REP-01, RF-REP-03: estado actual del sistema y advertencias de rutas, instalaciones e incidencias -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Resumen</h2>
  </div>
  <p class="form-usuario-aviso" id="dashboardAviso"></p>
  <div class="stats-grid" id="statsGrid"></div>

  <div class="bloque-titulo">
    <h2>Advertencias</h2>
  </div>
  <div class="card-form avisos-dashboard" id="dashboardAvisos"></div>

  <div class="bloque-titulo">
    <h2>Últimas incidencias</h2>
  </div>
  <div class="incident-list" id="dashboardIncidentPreview"></div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
