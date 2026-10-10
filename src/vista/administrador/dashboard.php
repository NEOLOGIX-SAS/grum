<?php
$perfil = 'administrador';
$vista = 'dashboard';
require __DIR__ . '/../assets/modules/panel.php';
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

<script src="dashboard.js"></script>
<?php require __DIR__ . '/../assets/modules/panel-pie.php'; ?>
