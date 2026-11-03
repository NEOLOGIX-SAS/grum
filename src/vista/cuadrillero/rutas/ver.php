<?php
$idRuta = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'cuadrillero';
require_once __DIR__ . '/../../../controlador/modelos/Ruta.php';
$titulo = $idRuta ? 'Ruta #' . Ruta::codigo($idRuta) : 'Ruta';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
// el cuadrillero llega a sus rutas desde el dashboard
$menuActivo = 'dashboard';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-RUT-02, RF-RUT-03, RF-RUT-04, RF-MAP-04: consulta de una ruta asignada; el coordinador la inicia y libera su camión al terminar -->
<div class="view is-active" id="detalleRuta" data-id="<?= $idRuta ?>">
  <div class="bloque-titulo">
    <h2>Datos de la ruta</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="../dashboard/index.php" class="btn btn-ghost">Volver al dashboard</a>
    </div>
  </div>
  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div id="avisoInicio"></div>
  <div class="card-form">
    <dl class="datos" id="datosRuta"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Camión y destino</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosDestino"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Cuadrilla</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = ['id' => 'tablaCuadrilla', 'columnas' => ['Nombre' => 50, 'Rol en la cuadrilla' => 25, 'Trabajando' => 25]];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>

  <!-- solo las rutas de resolución tienen incidencia -->
  <section id="bloqueIncidencia" hidden>
    <div class="bloque-titulo">
      <h2>Incidencia</h2>
    </div>
    <div class="card-form">
      <dl class="datos" id="datosIncidencia"></dl>
    </div>
  </section>

  <div class="bloque-titulo">
    <h2>Recorrido</h2>
  </div>
  <div class="card-form ubicacion-detalle">
    <div class="mapa" id="mapaRuta"></div>
    <div class="ubicacion-detalle-datos">
      <dl class="datos" id="datosRecorrido"></dl>
    </div>
  </div>

  <div class="bloque-titulo">
    <h2>Paradas</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaParadas',
      'ordenInicial' => 'Orden',
      'columnas' => ['Orden' => 20, 'Contenedor' => 35, 'Última recogida' => 45],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="ver.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
