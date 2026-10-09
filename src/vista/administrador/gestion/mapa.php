<?php
$perfil = 'administrador';
$vista = 'mapa';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="view is-active">
  <div class="view-head">
    <h2>Mapa de Montevideo</h2>
    <p>Contenedores, incidencias abiertas, instalaciones y rutas. Hacé clic en un marcador para ver su detalle.</p>
  </div>

  <form class="card-form mapa-ruta" id="formRuta">
    <h3>Nueva ruta de recolección</h3>
    <div class="form-row">
      <div class="field">
        <label for="rutaInstalacion">Instalación de partida y destino</label>
        <select id="rutaInstalacion" required></select>
      </div>
      <div class="field">
        <label for="rutaResiduo">Tipo de residuo</label>
        <select id="rutaResiduo" required>
          <option value="Orgánico">Orgánico</option>
          <option value="Reciclable">Reciclable</option>
          <option value="Mezclado">Mezclado</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="rutaCamion">Camión</label>
        <select id="rutaCamion" required></select>
      </div>
      <div class="field">
        <label for="rutaInicio">Fecha y hora de inicio</label>
        <input type="datetime-local" id="rutaInicio" required />
      </div>
    </div>
    <div class="field">
      <span>Frecuencia (opcional)</span>
      <div class="mapa-capas" id="rutaDias">
        <label><input type="checkbox" value="Lunes" /> Lunes</label>
        <label><input type="checkbox" value="Martes" /> Martes</label>
        <label><input type="checkbox" value="Miércoles" /> Miércoles</label>
        <label><input type="checkbox" value="Jueves" /> Jueves</label>
        <label><input type="checkbox" value="Viernes" /> Viernes</label>
        <label><input type="checkbox" value="Sábado" /> Sábado</label>
        <label><input type="checkbox" value="Domingo" /> Domingo</label>
      </div>
    </div>
    <label class="mapa-ruta__modo"><input type="checkbox" id="rutaModo" checked /> Modo selección: el clic en un contenedor lo agrega o lo quita de la ruta</label>
    <p class="mapa-ruta__ayuda" id="rutaSeleccion">Activá el modo selección y hacé clic en los contenedores del mapa para agregarlos o quitarlos de la ruta.</p>
    <div class="mapa-ruta__acciones">
      <button type="button" class="btn btn--ghost" id="rutaTodos">Seleccionar todos los del tipo</button>
      <button type="button" class="btn btn--ghost" id="rutaLimpiar">Limpiar selección</button>
      <button type="submit" class="btn btn--accent" id="rutaGuardar" disabled>Guardar ruta</button>
    </div>
    <p class="mapa-ruta__resumen" id="rutaResumen" hidden></p>
    <div class="form-success" id="rutaExito"></div>
  </form>

  <div class="mapa-capas" id="mapaCapas">
    <label><input type="checkbox" value="contenedores" checked /> Contenedores</label>
    <label><input type="checkbox" value="incidencias" checked /> Incidencias abiertas</label>
    <label><input type="checkbox" value="instalaciones" checked /> Instalaciones</label>
    <label><input type="checkbox" value="rutas" checked /> Rutas</label>
  </div>
  <p class="mapa-aviso" id="mapaAviso" hidden></p>
  <div class="mapa" id="mapaAdmin"></div>
  <div class="mapa-leyenda" id="mapaLeyenda"></div>
  <div class="mapa-leyenda" id="mapaRutas"></div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="mapa.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
