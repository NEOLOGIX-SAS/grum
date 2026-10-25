<?php
$idContenedor = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'administrador';
$titulo = $idContenedor ? "Contenedor #$idContenedor" : 'Contenedor';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Incidencia.php';
?>
<!-- RF-CON-02, RF-CON-03, RF-CON-04, RF-INC-04: consulta de un contenedor -->
<div class="view is-active" id="detalleContenedor" data-id="<?= $idContenedor ?>">
  <div class="bloque-titulo">
    <h2>Datos del contenedor</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="index.php" class="btn btn-ghost">Volver a contenedores</a>
    </div>
  </div>
  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>

  <!-- RF-CON-05: al eliminar el contenedor, sus datos dejan de mostrarse -->
  <div id="contenidoDetalle">
    <div class="card-form">
      <dl class="datos" id="datosContenedor"></dl>
    </div>

    <div class="bloque-titulo">
      <h2>Ubicación</h2>
    </div>
    <div class="card-form ubicacion-detalle">
      <div class="mapa" id="mapaContenedor"></div>
      <div class="ubicacion-detalle-datos">
        <dl class="datos" id="datosUbicacion"></dl>
        <div class="bloque-titulo-acciones" id="accionesUbicacion"></div>
      </div>
    </div>

    <div class="bloque-titulo">
      <h2>Rutas asociadas</h2>
    </div>
    <div class="card-form">
      <?php
      $tabla = ['id' => 'tablaRutas', 'columnas' => ['Ruta' => 18, 'Tipo' => 26, 'Tipo de residuo' => 18, 'Parada' => 14, 'Inicio' => 24]];
      require __DIR__ . '/../../templates/tabla.php';
      ?>
    </div>

    <div class="bloque-titulo">
      <h2>Historial de incidencias</h2>
    </div>
    <div class="card-form tabla-seleccion">
      <?php
      $tabla = [
        'id' => 'tablaIncidencias',
        'buscador' => 'ID',
        'sentidoInicial' => 'descending',
        'columnas' => [
          'ID' => ['ancho' => 10, 'clave' => 'id'],
          'Motivo' => ['ancho' => 20, 'clave' => 'motivo', 'opciones' => array_combine(Incidencia::MOTIVOS, Incidencia::MOTIVOS), 'selector' => true],
          'Estado' => ['ancho' => 13, 'clave' => 'estado', 'opciones' => array_combine(Incidencia::ESTADOS, Incidencia::ESTADOS)],
          'Creación' => ['ancho' => 16, 'clave' => 'creacion'],
          'Resolución' => ['ancho' => 16, 'clave' => 'resolucion'],
          'Tiempo' => 13,
          'Ruta' => 12,
        ],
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
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="ver.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
