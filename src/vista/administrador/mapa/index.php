<?php
$perfil = 'administrador';
$titulo = 'Mapa';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/core/ubicacion.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Consultar mapa</h2>
  </div>
  <!-- capas que se muestran u ocultan, con las mismas píldoras que los filtros de las tablas -->
  <div class="card-form mapa-panel">
    <div class="filtro-tabla" id="mapaCapas" role="group" aria-label="Capas del mapa">
      <label><input type="checkbox" value="contenedores" checked />Contenedores</label>
      <label><input type="checkbox" value="incidencias" checked />Incidencias abiertas</label>
      <label><input type="checkbox" value="instalaciones" checked />Instalaciones</label>
      <label><input type="checkbox" value="rutas" checked />Rutas</label>
    </div>
  </div>
  <p class="mapa-aviso" id="mapaAviso" hidden></p>
  <div class="mapa" id="mapaAdmin" data-limites="<?= htmlspecialchars(json_encode(LIMITES_MONTEVIDEO)) ?>"></div>
  <div class="card-form mapa-panel">
    <div class="mapa-leyenda" id="mapaLeyenda"></div>
    <div class="mapa-leyenda" id="mapaRutas"></div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
