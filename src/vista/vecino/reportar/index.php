<?php
$perfil = 'vecino';
$titulo = 'Reportar incidencia';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Incidencia.php';
?>
<!-- RF-INC-01, CU-05: el vecino reporta una incidencia sobre un contenedor -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Reportar una incidencia</h2>
    <a href="../incidencias/index.php" class="btn btn-ghost">Volver a mis incidencias</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <form class="card-form" id="formIncidencia">
    <div class="form-row">
      <div class="field">
        <label for="incMotivo">Motivo</label>
        <select id="incMotivo" required>
          <option value="" disabled selected>Elegí una opción</option>
          <?php foreach (Incidencia::MOTIVOS as $motivo): ?>
            <option value="<?= $motivo ?>"><?= $motivo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="incContenedor">ID del contenedor</label>
        <input type="number" id="incContenedor" min="1" step="1" placeholder="Número del contenedor" required />
      </div>
    </div>
    <div class="field">
      <label for="incDescripcion">Descripción</label>
      <textarea id="incDescripcion" maxlength="2000" placeholder="Contanos con el mayor detalle posible" required></textarea>
    </div>
    <button type="submit" class="btn btn-accent">Enviar reporte</button>
  </form>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
