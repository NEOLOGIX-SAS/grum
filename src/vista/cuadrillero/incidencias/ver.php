<?php
$idIncidencia = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'cuadrillero';
$titulo = $idIncidencia ? "Incidencia #$idIncidencia" : 'Incidencia';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INC-02, RF-INC-04, RF-RUT-03: el cuadrillero consulta una incidencia asignada y la marca como resuelta durante su ruta -->
<div class="view is-active" id="detalleIncidencia" data-id="<?= $idIncidencia ?>">
  <div class="bloque-titulo">
    <h2>Datos de la incidencia</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="index.php" class="btn btn-ghost">Volver a mis incidencias</a>
    </div>
  </div>
  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div class="card-form">
    <dl class="datos" id="datosIncidencia"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Descripción</h2>
  </div>
  <div class="card-form">
    <p id="descripcionIncidencia"></p>
    <!-- RF-INC-01: la foto es opcional; desde ella se abre en tamaño completo -->
    <a id="enlaceFoto" target="_blank" rel="noopener" hidden><img class="foto-incidencia" id="fotoIncidencia" alt="" /></a>
  </div>

  <div class="bloque-titulo">
    <h2>Contenedor</h2>
  </div>
  <div class="card-form ubicacion-detalle">
    <div class="mapa" id="mapaIncidencia"></div>
    <div class="ubicacion-detalle-datos">
      <dl class="datos" id="datosContenedor"></dl>
    </div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="ver.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
