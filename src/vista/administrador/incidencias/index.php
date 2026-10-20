<?php
$perfil = 'administrador';
$titulo = 'Incidencias';
require __DIR__ . '/../../templates/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Consultar incidencias</h2>
  </div>

  <div class="card-form">
    <div class="field">
      <label for="ordenIncidencias">Ordenar por</label>
      <select id="ordenIncidencias">
        <option value="id">ID</option>
        <option value="motivo">Motivo</option>
        <option value="estado">Estado</option>
        <option value="creacion">Fecha de creación</option>
        <option value="resolucion">Fecha de resolución</option>
      </select>
    </div>
  </div>

  <div class="incident-list" id="incidentList"></div>
  <div class="empty-state" id="incidentEmpty">
    <p>No hay incidencias reportadas.</p>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
