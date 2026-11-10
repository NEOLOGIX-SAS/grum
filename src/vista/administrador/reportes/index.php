<?php
$perfil = 'administrador';
$titulo = 'Reportes';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/core/ubicacion.php';
?>
<!-- RF-REP-02: estadísticas de incidencias, contenedores y camiones, con gráficos de línea, barras y torta -->
<div class="view is-active">
  <p class="form-usuario-aviso" id="reportesAviso"></p>
  <div class="stats-grid" id="reportesTotales"></div>

  <div class="bloques-lado-a-lado">
    <div class="bloque-titulo">
      <h2>Incidencias por motivo</h2>
    </div>
    <div class="card-form">
      <div class="grafico"><canvas id="graficoMotivos" role="img" aria-label="Gráfico de torta de las incidencias por motivo"></canvas></div>
    </div>
    <div class="bloque-titulo">
      <h2>Cantidad y porcentaje por motivo</h2>
    </div>
    <div class="card-form">
      <?php
      // las filas quedan en el orden de los motivos, el mismo de la leyenda del gráfico
      $tabla = [
        'id' => 'tablaMotivos',
        'anchoPc' => 32,
        'columnas' => ['Motivo' => ['ancho' => 50, 'orden' => false], 'Cantidad' => ['ancho' => 25, 'orden' => false], 'Porcentaje' => ['ancho' => 25, 'orden' => false]],
      ];
      require __DIR__ . '/../../templates/tabla.php';
      ?>
    </div>
  </div>

  <div class="bloque-titulo">
    <h2>Incidencias reportadas y resueltas por día</h2>
  </div>
  <div class="card-form">
    <div class="grafico"><canvas id="graficoDias" role="img" aria-label="Gráfico de líneas de las incidencias reportadas y resueltas por día"></canvas></div>
  </div>

  <div class="bloque-titulo">
    <h2>Tiempo promedio de resolución por motivo</h2>
  </div>
  <div class="card-form">
    <div class="grafico"><canvas id="graficoResolucion" role="img" aria-label="Gráfico de barras del tiempo promedio de resolución por motivo"></canvas></div>
  </div>

  <div class="bloques-lado-a-lado">
    <div class="bloque-titulo">
      <h2>Incidencias por municipio</h2>
    </div>
    <div class="mapa mapa-reporte" id="mapaMunicipios" data-municipios="<?= htmlspecialchars(json_encode(MUNICIPIOS_MONTEVIDEO)) ?>"></div>
    <div class="bloque-titulo">
      <h2>Cantidad por municipio</h2>
    </div>
    <div class="card-form">
      <div class="grafico"><canvas id="graficoMunicipios" role="img" aria-label="Gráfico de barras de las incidencias por municipio"></canvas></div>
      <p class="form-usuario-aviso" id="fueraDeMontevideo"></p>
    </div>
  </div>

  <div class="bloques-lado-a-lado">
    <div class="bloque-titulo">
      <h2>Contenedores por estado</h2>
    </div>
    <div class="card-form">
      <div class="grafico"><canvas id="graficoContenedores" role="img" aria-label="Gráfico de torta de los contenedores por estado"></canvas></div>
    </div>
    <div class="bloque-titulo">
      <h2>Camiones por estado</h2>
    </div>
    <div class="card-form">
      <div class="grafico"><canvas id="graficoCamiones" role="img" aria-label="Gráfico de torta de los camiones por estado"></canvas></div>
    </div>
  </div>

  <div class="bloque-titulo">
    <h2>Rutas por camión</h2>
  </div>
  <div class="card-form">
    <div class="grafico"><canvas id="graficoRutas" role="img" aria-label="Gráfico de barras de las rutas de cada camión"></canvas></div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/chart.js@4.4.1/dist/chart.umd.js"></script>
<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
