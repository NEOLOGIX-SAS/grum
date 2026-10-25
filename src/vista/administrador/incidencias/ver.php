<?php
$idIncidencia = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'administrador';
$titulo = $idIncidencia ? "Incidencia #$idIncidencia" : 'Incidencia';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INC-02, RF-INC-03, RF-INC-04: consulta de una incidencia -->
<div class="view is-active" id="detalleIncidencia" data-id="<?= $idIncidencia ?>">
  <div class="bloque-titulo">
    <h2>Datos de la incidencia</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="index.php" class="btn btn-ghost">Volver a incidencias</a>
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
      <div class="bloque-titulo-acciones" id="accionesContenedor"></div>
    </div>
  </div>

  <div class="bloque-titulo">
    <h2>Rutas de resolución</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaRutas',
      'ordenInicial' => 'Ruta',
      'sentidoInicial' => 'descending',
      'columnas' => ['Ruta' => 16, 'Estado' => 20, 'Inicio' => 22, 'Camión' => 16, 'Destino' => 26],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>

  <div class="bloque-titulo">
    <h2>Registro de cambios</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosCambios"></dl>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="ver.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
