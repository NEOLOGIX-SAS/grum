<?php
$idInstalacion = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
// sin id no hay instalación que modificar: el alta está en nuevo.php
if (!$idInstalacion) {
  header('Location: nuevo.php');
  exit;
}

$perfil = 'administrador';
$titulo = "Modificar instalación #$idInstalacion";
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Instalacion.php';
// RF-INS-02: el tipo, la ubicación y los tipos de residuo se muestran pero no se cambian
$ubicacionBloqueada = true;
?>
<!-- RF-INS-02: modificación de instalaciones -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Modificar instalación</h2>
    <a href="index.php" class="btn btn-ghost">Volver a instalaciones</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="insAviso"></p>

  <form class="card-form form-usuario" id="formInstalacion" data-id="<?= $idInstalacion ?>">
    <h3>Instalación</h3>
    <div class="form-row">
      <div class="field">
        <label for="insTipo">Tipo de instalación</label>
        <select id="insTipo" disabled>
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
          <label class="campo-casilla"><input type="checkbox" name="insResiduo" value="<?= $residuo ?>" disabled /> <?= $residuo ?></label>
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

    <h3>Estado</h3>
    <div class="form-row">
      <div class="field">
        <label for="insEstado">Estado operativo</label>
        <select id="insEstado" required>
          <?php foreach (Instalacion::ESTADOS_MODIFICABLES as $estado): ?>
            <option value="<?= $estado ?>"><?= $estado ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <p class="form-usuario-aviso" id="insNotaEstado"></p>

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
    <p class="form-usuario-aviso">El RUT y la razón social de la organización no se cambian: si faltaban se pueden cargar, pero una vez guardados quedan fijos.</p>

    <!-- RF-INS-05, RF-INS-06: una cantidad por cada tipo del catálogo; los campos los arma modificar.js -->
    <h3>Maquinaria</h3>
    <div class="grilla-campos" id="insMaquinaria"></div>

    <button type="submit" class="btn btn-accent">Guardar cambios</button>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
