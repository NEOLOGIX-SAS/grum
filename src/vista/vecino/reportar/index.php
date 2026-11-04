<?php
$perfil = 'vecino';
$titulo = 'Reportar incidencia';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Incidencia.php';
require_once __DIR__ . '/../../../controlador/core/ubicacion.php';
?>
<!-- RF-INC-01, CU-05: el vecino reporta una incidencia sobre un contenedor -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Reportar una incidencia</h2>
    <a href="../incidencias/index.php" class="btn btn-ghost">Volver a mis incidencias</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <form class="card-form" id="formIncidencia">
    <div class="fila-motivo">
      <div class="field">
        <label for="incMotivo">Motivo</label>
        <select id="incMotivo" name="motivo" required>
          <option value="" disabled selected>Elegí una opción</option>
          <?php foreach (Incidencia::MOTIVOS as $motivo): ?>
            <option value="<?= $motivo ?>"><?= $motivo ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- RF-INC-01: el contenedor se ubica en el mapa, por su ID o por calle y esquina; cada parte de abajo se muestra con las formas de su data-modo -->
      <fieldset class="field campo-grupo">
        <legend>Ubicar el contenedor por</legend>
        <div class="filtro-tabla">
          <label><input type="radio" name="modoUbicacion" value="mapa" checked />Mapa interactivo</label>
          <label><input type="radio" name="modoUbicacion" value="id" />ID</label>
          <label><input type="radio" name="modoUbicacion" value="esquina" />Calle y esquina</label>
        </div>
      </fieldset>
    </div>

    <!-- el ID es el dato que se envía, también cuando el contenedor se elige en el mapa o por la esquina -->
    <div class="field" data-modo="id" hidden>
      <label for="incContenedor">ID del contenedor</label>
      <input type="number" id="incContenedor" name="idContenedor" min="1" step="1" placeholder="Número del contenedor" />
    </div>

    <div class="field" data-modo="esquina" hidden>
      <div class="form-row form-row-filtro">
        <div class="field">
          <label for="incCalle">Calle</label>
          <input type="text" id="incCalle" maxlength="100" placeholder="Ej: Convención" />
        </div>
        <div class="field">
          <label for="incEsquina">Esquina</label>
          <input type="text" id="incEsquina" maxlength="100" placeholder="Ej: Mercedes" />
        </div>
        <button type="button" class="btn btn-ghost" id="btnBuscarEsquina">Buscar</button>
      </div>
    </div>

    <p class="form-usuario-aviso" data-modo="mapa">Tocá un contenedor en el mapa para elegirlo.</p>
    <p class="form-usuario-aviso" data-modo="esquina" hidden>Al buscar la esquina se elige el contenedor más cercano; si no es ese, tocá otro en el mapa.</p>
    <div data-modo="mapa esquina">
      <p class="mapa-aviso" id="mapaAviso" hidden></p>
      <div class="mapa" id="mapaReporte" data-limites="<?= htmlspecialchars(json_encode(LIMITES_MONTEVIDEO)) ?>"></div>
      <p class="form-usuario-aviso" id="contenedorElegido">Todavía no elegiste un contenedor.</p>
    </div>

    <div class="field">
      <label for="incDescripcion">Descripción</label>
      <textarea id="incDescripcion" name="descripcion" maxlength="2000" placeholder="Contanos con el mayor detalle posible" required></textarea>
    </div>
    <!-- RF-INC-01: la foto es opcional -->
    <div class="field">
      <label for="incFoto">Foto (opcional)</label>
      <!-- el botón para quitar la foto aparece solo mientras hay una elegida -->
      <div class="campo-archivo">
        <input type="file" id="incFoto" name="foto" accept="image/jpeg,image/png" data-max-bytes="<?= Incidencia::MAX_BYTES_FOTO ?>" />
        <button type="button" class="btn btn-ghost" id="btnQuitarFoto" hidden>Quitar foto</button>
      </div>
      <p class="form-usuario-aviso">JPG o PNG de hasta <?= Incidencia::MAX_BYTES_FOTO / 1048576 ?> MB.</p>
    </div>
    <button type="submit" class="btn btn-accent">Enviar reporte</button>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
