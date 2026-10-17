<?php
$matricula = htmlspecialchars(strtoupper(trim($_GET['matricula'] ?? '')));

$perfil = 'administrador';
$vista = 'camiones';
require __DIR__ . '/../../../templates/panel.php';
?>
<!-- RF-CAM-02: consulta de un camión -->
<div class="view is-active" id="detalleCamion" data-matricula="<?= $matricula ?>">
  <h1>Datos del camión</h1>
  <div class="bloque-titulo">
    <h2>Camión</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="../camiones.php" class="btn btn-ghost">Volver a camiones</a>
    </div>
  </div>

  <?php require __DIR__ . '/../../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div class="card-form">
    <dl class="datos" id="datosNecesarios"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Datos opcionales</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosOpcionales"></dl>
  </div>

  <div class="bloque-titulo">
    <h2>Registro de cambios</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosCambios"></dl>
  </div>
</div>

<script src="camion.js"></script>
<?php require __DIR__ . '/../../../templates/panel-pie.php'; ?>
