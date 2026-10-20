<?php
$matricula = htmlspecialchars(strtoupper(trim($_GET['matricula'] ?? '')));
// sin matrícula no hay camión que modificar: el alta está en nuevo.php
if ($matricula === '') {
  header('Location: nuevo.php');
  exit;
}

$perfil = 'administrador';
$titulo = "Modificar camión $matricula";
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Camion.php';
?>
<!-- RF-CAM-02: modificación de camiones; la matrícula y los demás datos necesarios se muestran pero no se cambian -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Modificar camión</h2>
    <a href="index.php" class="btn btn-ghost">Volver a camiones</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="camAviso"></p>

  <form class="card-form form-usuario" id="formCamion" data-matricula="<?= $matricula ?>">
    <h3>Datos necesarios</h3>
    <div class="form-row">
      <div class="field">
        <label for="camMatricula">Matrícula</label>
        <input type="text" id="camMatricula" maxlength="8" pattern="[A-Z]{3}[0-9]{4}" title="3 letras y 4 números, por ejemplo SBA1234"
          placeholder="Ej: SBA1234" autocomplete="off" disabled />
      </div>
      <div class="field">
        <label for="camTipo">Tipo de carga</label>
        <select id="camTipo" disabled>
          <?php foreach (Camion::TIPOS_CARGA as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="camCarga">Capacidad de carga (kg)</label>
        <input type="number" id="camCarga" step="0.01" min="0.01" disabled />
      </div>
      <div class="field">
        <label for="camTripulacion">Capacidad de tripulación (personas)</label>
        <input type="number" id="camTripulacion" step="1" min="1" max="255" disabled />
      </div>
    </div>

    <h3>Estado</h3>
    <div class="form-row">
      <div class="field">
        <label for="camEstado">Estado del vehículo</label>
        <select id="camEstado" required>
          <?php foreach (Camion::ESTADOS_MODIFICABLES as $estado): ?>
            <option value="<?= $estado ?>"><?= $estado ?></option>
          <?php endforeach; ?>
        </select>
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
    <button type="submit" class="btn btn-accent">Guardar cambios</button>
  </form>
</div>

<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
