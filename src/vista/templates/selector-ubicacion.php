<?php
// mapa para elegir una ubicación dentro de Montevideo, con su latitud y longitud: lo prepara iniciarSelectorUbicacion() de panel-admin.js; con $ubicacionBloqueada = true solo la muestra
require_once __DIR__ . '/../../controlador/core/ubicacion.php';
$ubicacionBloqueada ??= false;
[[$latitudSur, $longitudOeste], [$latitudNorte, $longitudEste]] = LIMITES_MONTEVIDEO;
$campoUbicacion = $ubicacionBloqueada ? 'disabled' : 'required';
?>
<?php if (!$ubicacionBloqueada): ?>
  <p class="mapa-ruta-ayuda">Hacé clic en el mapa para elegir la ubicación, dentro de Montevideo.</p>
<?php endif; ?>
<p class="mapa-aviso" id="ubicacionAviso" hidden></p>
<div class="mapa" id="ubicacionMapa" data-limites="<?= htmlspecialchars(json_encode(LIMITES_MONTEVIDEO)) ?>" data-bloqueado="<?= $ubicacionBloqueada ? '1' : '' ?>"></div>
<div class="form-row">
  <div class="field">
    <label for="ubicacionLatitud">Latitud</label>
    <input type="number" id="ubicacionLatitud" step="any" min="<?= $latitudSur ?>" max="<?= $latitudNorte ?>" placeholder="Ej: -34.9011" <?= $campoUbicacion ?> />
  </div>
  <div class="field">
    <label for="ubicacionLongitud">Longitud</label>
    <input type="number" id="ubicacionLongitud" step="any" min="<?= $longitudOeste ?>" max="<?= $longitudEste ?>" placeholder="Ej: -56.1645" <?= $campoUbicacion ?> />
  </div>
</div>
