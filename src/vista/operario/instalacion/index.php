<?php
$perfil = 'operario';
$titulo = 'Mi instalación';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INS-02, RF-INS-03, RF-INS-06: el operario consulta su instalación y modifica su capacidad ocupada y su maquinaria -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Datos de la instalación</h2>
  </div>
  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div id="avisoCapacidad"></div>
  <div class="card-form">
    <dl class="datos" id="datosInstalacion"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Capacidad</h2>
    <div class="bloque-titulo-acciones">
      <button type="button" class="btn btn-accent" id="btnOcupacion">Actualizar capacidad ocupada</button>
    </div>
  </div>
  <!-- RF-INS-02: se escribe la nueva capacidad ocupada total -->
  <form class="card-form form-usuario form-desplegable" id="formOcupacion" hidden>
    <h3>Actualizar capacidad ocupada</h3>
    <p class="form-usuario-aviso" id="ocupacionActual"></p>
    <div class="field">
      <label for="inputOcupacion">Capacidad ocupada (kg)</label>
      <input type="number" id="inputOcupacion" min="0" step="0.01" required />
    </div>
    <p class="form-usuario-aviso" id="ocupacionResultado"></p>
    <div class="dialogo-acciones">
      <button type="button" class="btn btn-ghost" id="btnCancelarOcupacion">Cancelar</button>
      <button type="submit" class="btn btn-accent">Guardar</button>
    </div>
  </form>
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
    <div class="bloque-titulo-acciones">
      <button type="button" class="btn btn-accent" id="btnMaquinaria">Modificar maquinaria</button>
    </div>
  </div>
  <!-- RF-INS-06: al modificarla, la tabla se cambia por un campo por cada tipo del catálogo -->
  <div class="card-form" id="tarjetaMaquinaria">
    <?php
    $tabla = ['id' => 'tablaMaquinaria', 'columnas' => ['Tipo de maquinaria' => 70, 'Cantidad' => 30]];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
  <form class="card-form form-usuario" id="formMaquinaria" hidden>
    <div class="grilla-campos" id="camposMaquinaria"></div>
    <div class="dialogo-acciones">
      <button type="button" class="btn btn-ghost" id="btnCancelarMaquinaria">Cancelar</button>
      <button type="submit" class="btn btn-accent">Guardar</button>
    </div>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
