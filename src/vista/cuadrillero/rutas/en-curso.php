<?php
$idRuta = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'cuadrillero';
require_once __DIR__ . '/../../../controlador/modelos/Ruta.php';
require_once __DIR__ . '/../../../controlador/core/ubicacion.php';
$titulo = $idRuta ? 'Ruta #' . Ruta::codigo($idRuta) . ' en curso' : 'Ruta en curso';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-MAP-04, RF-CON-02, RF-INC-02, CU-09 paso 6: durante la ruta, la cuadrilla sigue el recorrido y registra la recogida de cada contenedor -->
<div class="view is-active" id="rutaEnCurso" data-id="<?= $idRuta ?>">
  <div class="bloque-titulo">
    <h2 id="tituloActual">Contenedor actual</h2>
    <div class="bloque-titulo-acciones">
      <a href="ver.php?id=<?= $idRuta ?>" class="btn btn-ghost">Ver datos de la ruta</a>
    </div>
  </div>
  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div class="card-form parada-actual">
    <p class="parada-actual-avance" id="avanceRuta"></p>
    <div class="parada-actual-cuerpo">
      <dl class="datos" id="datosParadaActual"></dl>
      <div id="accionParada"></div>
    </div>
  </div>

  <!-- solo las rutas de resolución tienen incidencia -->
  <section id="bloqueIncidencia" hidden>
    <div class="bloque-titulo">
      <h2>Incidencia</h2>
      <div class="bloque-titulo-acciones" id="accionesIncidencia"></div>
    </div>
    <div class="card-form">
      <dl class="datos" id="datosIncidencia"></dl>
    </div>
  </section>

  <div class="bloque-titulo">
    <h2>Recorrido</h2>
  </div>
  <div class="card-form ubicacion-detalle">
    <div class="mapa" id="mapaRuta" data-limites="<?= htmlspecialchars(json_encode(LIMITES_MONTEVIDEO)) ?>"></div>
    <div class="ubicacion-detalle-datos">
      <dl class="datos" id="datosRecorrido"></dl>
      <div class="bloque-titulo-acciones">
        <button type="button" class="btn btn-ghost btn-ajustar-zoom" id="btnAjustarZoom">Ajustar zoom</button>
      </div>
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
      'columnas' => ['Orden' => 20, 'Contenedor' => 35, 'Recogido a las' => ['ancho' => 45, 'orden' => false]],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="en-curso.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
