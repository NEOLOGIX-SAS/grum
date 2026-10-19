<?php
$idInstalacion = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'administrador';
$titulo = $idInstalacion ? "Instalación $idInstalacion" : 'Instalación';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INS-02, RF-INS-03, RF-INS-06: consulta de una instalación -->
<div class="view is-active" id="detalleInstalacion" data-id="<?= $idInstalacion ?>">
  <h1>Datos de la instalación</h1>
  <div class="bloque-titulo">
    <h2>Instalación</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="index.php" class="btn btn-ghost">Volver a instalaciones</a>
    </div>
  </div>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div class="card-form">
    <dl class="datos" id="datosInstalacion"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Capacidad</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosCapacidad"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Ubicación</h2>
  </div>
  <div class="card-form ubicacion-detalle">
    <div class="mapa" id="mapaInstalacion"></div>
    <div class="ubicacion-detalle-datos">
      <dl class="datos" id="datosUbicacion"></dl>
      <div class="bloque-titulo-acciones" id="accionesUbicacion"></div>
    </div>
  </div>

  <div class="bloque-titulo">
    <h2>Datos opcionales</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosOpcionales"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Maquinaria</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = ['id' => 'tablaMaquinaria', 'columnas' => ['Tipo de maquinaria' => 70, 'Cantidad' => 30]];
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
