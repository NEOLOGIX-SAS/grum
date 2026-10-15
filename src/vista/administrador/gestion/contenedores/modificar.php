<?php
// sin id es el alta de un contenedor nuevo; con id, la modificación de ese contenedor
$idContenedor = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$perfil = 'administrador';
$vista = 'contenedores';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../../assets/modules/panel.php';
require_once __DIR__ . '/../../../../controlador/scripts/modelos/Contenedor.php';
[[$latitudSur, $longitudOeste], [$latitudNorte, $longitudEste]] = Contenedor::LIMITES_MONTEVIDEO;
?>
<!-- RF-CON-01: alta de contenedores; RF-CON-02: modificación -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2><?= $idContenedor ? "Modificar contenedor $idContenedor" : 'Nuevo contenedor' ?></h2>
    <a href="../contenedores.php" class="btn btn-ghost">Volver a contenedores</a>
  </div>

  <div class="form-success aviso-cerrable" id="contExito" role="status">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
      <circle cx="12" cy="12" r="9" />
      <path d="m8 12.5 2.8 2.8L16 10" />
    </svg>
    <span id="contExitoTexto"></span>
    <button type="button" class="aviso-cerrar" id="contExitoCerrar" aria-label="Cerrar aviso" title="Cerrar aviso">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M6 6l12 12M18 6 6 18" />
      </svg>
    </button>
  </div>
  <p class="form-usuario-aviso" id="contCarga"></p>

  <form class="card-form" id="formContenedor" data-id="<?= $idContenedor ?? '' ?>">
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
        <input type="number" id="contCapacidad" step="0.01" min="0.01" <?= $idContenedor ? 'disabled' : 'required' ?> />
      </div>
      <div class="field">
        <label for="contRepuesto">Uso</label>
        <label class="campo-casilla">
          <input type="checkbox" id="contRepuesto" />
          Es contenedor de repuesto
        </label>
      </div>
    </div>

    <p class="mapa-ruta-ayuda">Hacé clic en el mapa para elegir la ubicación del contenedor, dentro de Montevideo.</p>
    <p class="mapa-aviso" id="contAviso" hidden></p>
    <div class="mapa" id="contMapa" data-limites="<?= htmlspecialchars(json_encode(Contenedor::LIMITES_MONTEVIDEO)) ?>"></div>
    <div class="form-row">
      <div class="field">
        <label for="contLatitud">Latitud</label>
        <input type="number" id="contLatitud" step="any" min="<?= $latitudSur ?>" max="<?= $latitudNorte ?>" placeholder="Ej: -34.9011" required />
      </div>
      <div class="field">
        <label for="contLongitud">Longitud</label>
        <input type="number" id="contLongitud" step="any" min="<?= $longitudOeste ?>" max="<?= $longitudEste ?>" placeholder="Ej: -56.1645" required />
      </div>
    </div>
    <button type="submit" class="btn btn-accent"><?= $idContenedor ? 'Guardar cambios' : 'Dar de alta contenedor' ?></button>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="modificar.js"></script>
<?php require __DIR__ . '/../../../assets/modules/panel-pie.php'; ?>
