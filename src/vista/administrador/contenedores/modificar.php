<?php
$idContenedor = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
// sin id no hay contenedor que modificar: el alta está en nuevo.php
if (!$idContenedor) {
  header('Location: nuevo.php');
  exit;
}

$perfil = 'administrador';
$titulo = "Modificar contenedor #$idContenedor";
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Contenedor.php';
?>
<!-- RF-CON-02: modificación de contenedores -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Modificar contenedor</h2>
    <a href="index.php" class="btn btn-ghost">Volver a contenedores</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="contCarga"></p>

  <form class="card-form" id="formContenedor" data-id="<?= $idContenedor ?>">
    <div class="form-row">
      <div class="field">
        <label for="contTipo">Tipo de residuo</label>
        <select id="contTipo" required>
          <?php foreach (Contenedor::TIPOS as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="contEstado">Estado operativo</label>
        <select id="contEstado" required>
          <?php foreach (Contenedor::ESTADOS as $estado): ?>
            <option value="<?= $estado ?>"><?= $estado ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="contCapacidad">Capacidad total (litros)</label>
        <!-- RF-CON-02: la capacidad se elige en el alta y no se modifica -->
        <input type="number" id="contCapacidad" step="0.01" min="0.01" disabled />
      </div>
      <div class="field">
        <label for="contRepuesto">Uso</label>
        <label class="campo-casilla">
          <input type="checkbox" id="contRepuesto" />
          Es contenedor de repuesto
        </label>
      </div>
    </div>

    <?php require __DIR__ . '/../../templates/selector-ubicacion.php'; ?>
    <button type="submit" class="btn btn-accent">Guardar cambios</button>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
