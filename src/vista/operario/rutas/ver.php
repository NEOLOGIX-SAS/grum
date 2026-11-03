<?php
$idRuta = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$perfil = 'operario';
require_once __DIR__ . '/../../../controlador/modelos/Ruta.php';
$titulo = $idRuta ? 'Ruta #' . Ruta::codigo($idRuta) : 'Ruta';
// el operario llega a las rutas desde el dashboard
$menuActivo = 'dashboard';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-RUT-02, RF-INS-03, RF-INS-04, CU-10: consulta de una ruta hacia la instalación del operario; con la ruta en curso, registra la recepción y la finaliza -->
<div class="view is-active" id="detalleRuta" data-id="<?= $idRuta ?>">
  <div class="bloque-titulo">
    <h2>Datos de la ruta</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="../dashboard/index.php" class="btn btn-ghost">Volver al dashboard</a>
    </div>
  </div>
  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div id="avisoCapacidad"></div>

  <!-- CU-10, pasos 3 y 4: aparece con "Registrar recepción y finalizar" -->
  <form class="card-form form-usuario form-desplegable" id="formRecepcion" hidden>
    <h3>Registrar recepción</h3>
    <p class="form-usuario-aviso" id="recepcionActual"></p>
    <div class="field">
      <label for="inputEntrada">Residuos recibidos (kg)</label>
      <input type="number" id="inputEntrada" min="0" step="0.01" placeholder="Ej: 8500" required />
    </div>
    <p class="form-usuario-aviso" id="recepcionResultado"></p>
    <div class="dialogo-acciones">
      <button type="button" class="btn btn-ghost" id="btnCancelarRecepcion">Cancelar</button>
      <button type="submit" class="btn btn-accent">Finalizar ruta</button>
    </div>
  </form>

  <div class="card-form">
    <dl class="datos" id="datosRuta"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Cuadrilla</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = ['id' => 'tablaCuadrilla', 'columnas' => ['Nombre' => 70, 'Rol en la cuadrilla' => 30]];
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
    <h2>Paradas</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = ['id' => 'tablaParadas', 'ordenInicial' => 'Orden', 'columnas' => ['Orden' => 30, 'Contenedor' => 70]];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="ver.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
