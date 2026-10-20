<?php
$perfil = 'administrador';
$titulo = 'Mapa';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Consultar mapa</h2>
  </div>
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
<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
