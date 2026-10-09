<?php
$perfil = 'administrador';
$vista = 'incidencias';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="view-head">
    <h2>Incidencias</h2>
    <p>Todos los reportes enviados por los vecinos. Podés cancelar los que estén abiertos o en curso.</p>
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

<script src="incidencias.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
