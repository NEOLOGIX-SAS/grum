<?php
// sin matrícula es el alta de un camión nuevo; con matrícula, la modificación de ese camión
$matricula = isset($_GET['matricula']) ? htmlspecialchars(strtoupper(trim($_GET['matricula']))) : null;

$perfil = 'administrador';
$vista = 'camiones';
require __DIR__ . '/../../../templates/panel.php';
require_once __DIR__ . '/../../../../controlador/modelos/Camion.php';
// RF-CAM-02: en la modificación, la matrícula y los demás datos necesarios se muestran pero no se cambian
$bloqueado = $matricula !== null ? 'disabled' : 'required';
?>
<!-- RF-CAM-01: alta de camiones; RF-CAM-02: modificación -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2><?= $matricula !== null ? "Modificar camión $matricula" : 'Nuevo camión' ?></h2>
    <a href="../camiones.php" class="btn btn-ghost">Volver a camiones</a>
  </div>

  <div class="form-success aviso-cerrable" id="camExito" role="status">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
      <circle cx="12" cy="12" r="9" />
      <path d="m8 12.5 2.8 2.8L16 10" />
    </svg>
    <span id="camExitoTexto"></span>
    <button type="button" class="aviso-cerrar" id="camExitoCerrar" aria-label="Cerrar aviso" title="Cerrar aviso">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M6 6l12 12M18 6 6 18" />
      </svg>
    </button>
  </div>
  <p class="form-usuario-aviso" id="camAviso"></p>

  <form class="card-form form-usuario" id="formCamion" data-matricula="<?= $matricula ?? '' ?>">
    <h3>Datos necesarios</h3>
    <div class="form-row">
      <div class="field">
        <label for="camMatricula">Matrícula</label>
        <input type="text" id="camMatricula" maxlength="8" pattern="[A-Z]{3}[0-9]{4}" title="3 letras y 4 números, por ejemplo SBA1234"
          placeholder="Ej: SBA1234" autocomplete="off" <?= $bloqueado ?> />
      </div>
      <div class="field">
        <label for="camTipo">Tipo de carga</label>
        <select id="camTipo" <?= $bloqueado ?>>
          <?php foreach (Camion::TIPOS_CARGA as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="camCarga">Capacidad de carga (kg)</label>
        <input type="number" id="camCarga" step="0.01" min="0.01" <?= $bloqueado ?> />
      </div>
      <div class="field">
        <label for="camTripulacion">Capacidad de tripulación (personas)</label>
        <input type="number" id="camTripulacion" step="1" min="1" max="255" <?= $bloqueado ?> />
      </div>
    </div>

    <?php if ($matricula !== null): ?>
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
    <?php endif; ?>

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
    <button type="submit" class="btn btn-accent"><?= $matricula !== null ? 'Guardar cambios' : 'Dar de alta camión' ?></button>
  </form>
</div>

<script src="modificar.js"></script>
<?php require __DIR__ . '/../../../templates/panel-pie.php'; ?>
