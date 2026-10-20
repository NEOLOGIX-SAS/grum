<?php
$perfil = 'administrador';
$titulo = 'Nueva instalación';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Instalacion.php';
?>
<!-- RF-INS-01: alta de instalaciones -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Registrar instalación</h2>
    <a href="index.php" class="btn btn-ghost">Volver a instalaciones</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <form class="card-form form-usuario" id="formInstalacion">
    <h3>Instalación</h3>
    <div class="form-row">
      <div class="field">
        <label for="insTipo">Tipo de instalación</label>
        <select id="insTipo" required>
          <?php foreach (Instalacion::TIPOS as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="insNombre">Nombre</label>
        <input type="text" id="insNombre" maxlength="100" required />
      </div>
    </div>
    <fieldset class="field campo-grupo">
      <legend>Tipos de residuo</legend>
      <div class="mapa-capas">
        <?php foreach (Instalacion::TIPOS_RESIDUO as $residuo): ?>
          <label class="campo-casilla"><input type="checkbox" name="insResiduo" value="<?= $residuo ?>" /> <?= $residuo ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <h3>Ubicación</h3>
    <?php require __DIR__ . '/../../templates/selector-ubicacion.php'; ?>

    <h3>Capacidad (kg)</h3>
    <div class="form-row">
      <div class="field">
        <label for="insTotal">Capacidad total</label>
        <input type="number" id="insTotal" step="0.01" min="0.01" required />
      </div>
      <div class="field">
        <label for="insOcupada">Capacidad ocupada</label>
        <input type="number" id="insOcupada" step="0.01" min="0" value="0" required />
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="insTolerancia">Tolerancia aceptada</label>
        <input type="number" id="insTolerancia" step="0.01" min="0" required />
      </div>
    </div>

    <h3>Datos opcionales</h3>
    <div class="form-row">
      <div class="field">
        <label for="insRazon">Razón social</label>
        <input type="text" id="insRazon" maxlength="150" />
      </div>
      <div class="field">
        <label for="insRut">RUT</label>
        <input type="text" id="insRut" inputmode="numeric" maxlength="12" pattern="[0-9]{12}" title="12 dígitos, según la DGI" placeholder="12 dígitos" />
      </div>
    </div>

    <button type="submit" class="btn btn-accent">Dar de alta instalación</button>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="nuevo.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
