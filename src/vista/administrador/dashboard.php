<?php
$perfil = 'administrador';
$vista = 'dashboard';
require __DIR__ . '/../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="view-head">
    <h2>Resumen general</h2>
    <p>Estado actual del servicio en toda la ciudad.</p>
  </div>

  <div class="stats-grid" id="statsGrid"></div>

  <div class="view-head">
    <h2>Últimas incidencias</h2>
    <p>Los reportes más recientes de los vecinos.</p>
  </div>
  <div class="incident-list" id="dashboardIncidentPreview"></div>
</div>

<script src="dashboard.js"></script>
<?php require __DIR__ . '/../assets/modules/panel-pie.php'; ?>
