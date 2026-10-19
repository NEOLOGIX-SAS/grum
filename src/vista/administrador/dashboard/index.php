<?php
$perfil = 'administrador';
$titulo = 'Dashboard';
require __DIR__ . '/../../templates/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Resumen</h2>
  </div>
  <div class="stats-grid" id="statsGrid"></div>

  <div class="bloque-titulo">
    <h2>Últimas incidencias</h2>
  </div>
  <div class="incident-list" id="dashboardIncidentPreview"></div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
