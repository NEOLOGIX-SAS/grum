<?php
$perfil = 'administrador';
$titulo = 'Nuevo camión';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Camion.php';
?>
<!-- RF-CAM-01: alta de camiones -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Registrar camión</h2>
    <a href="index.php" class="btn btn-ghost">Volver a camiones</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <form class="card-form form-usuario" id="formCamion">
    <h3>Datos necesarios</h3>
    <div class="form-row">
      <div class="field">
        <label for="camMatricula">Matrícula</label>
        <input type="text" id="camMatricula" maxlength="8" pattern="[A-Z]{3}[0-9]{4}" title="3 letras y 4 números, por ejemplo SBA1234"
          placeholder="Ej: SBA1234" autocomplete="off" required />
      </div>
      <div class="field">
        <label for="camTipo">Tipo de carga</label>
        <select id="camTipo" required>
          <?php foreach (Camion::TIPOS_CARGA as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="camCarga">Capacidad de carga (kg)</label>
        <input type="number" id="camCarga" step="0.01" min="0.01" required />
      </div>
      <div class="field">
        <label for="camTripulacion">Capacidad de tripulación (personas)</label>
        <input type="number" id="camTripulacion" step="1" min="1" max="255" required />
      </div>
    </div>

    <h3>Datos opcionales</h3>
    <div class="form-row">
      <div class="field">
        <label for="camMarca">Marca</label>
        <input type="text" id="camMarca" maxlength="50" />
      </div>
      <div class="field">
        <label for="camModelo">Modelo</label>
        <input type="text" id="camModelo" maxlength="50" />
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="camAnio">Año</label>
        <input type="number" id="camAnio" step="1" min="1" max="65535" />
      </div>
      <div class="field">
        <label for="camCombustible">Capacidad de combustible (litros)</label>
        <input type="number" id="camCombustible" step="0.01" min="0.01" />
      </div>
    </div>
    <button type="submit" class="btn btn-accent">Dar de alta camión</button>
  </form>
</div>

<script src="nuevo.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
