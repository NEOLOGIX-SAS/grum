<?php
$idUsuario = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
// la página vuelve a la tabla desde la que se abrió
$desde = $_GET['desde'] ?? '';
$origen = in_array($desde, ['empleados', 'administradores'], true) ? $desde : 'usuarios';

$perfil = 'administrador';
$titulo = $idUsuario ? "Usuario $idUsuario" : 'Usuario';
$menuActivo = $origen;
require __DIR__ . '/../../templates/panel.php';
?>
<div class="view is-active" id="detalleUsuario" data-id="<?= $idUsuario ?>" data-origen="<?= $origen ?>">
  <h1>Datos del usuario</h1>
  <div class="bloque-titulo">
    <h2>Cuenta</h2>
    <div class="bloque-titulo-acciones" id="accionesDetalle">
      <a href="../<?= $origen ?>/index.php" class="btn btn-ghost">Volver a <?= $origen ?></a>
    </div>
  </div>
  <p class="form-usuario-aviso" id="detalleAviso"></p>
  <div class="card-form">
    <dl class="datos" id="datosCuenta"></dl>
  </div>

  <div id="bloqueEmpleado" hidden>
    <div class="bloque-titulo">
      <h2>Datos de empleado</h2>
    </div>
    <div class="card-form">
      <dl class="datos" id="datosEmpleado"></dl>
    </div>
  </div>

  <div class="bloque-titulo">
    <h2>Rol de gestión</h2>
  </div>
  <div class="card-form">
    <dl class="datos" id="datosRol"></dl>
    <?php
    $tabla = ['id' => 'tablaRoles', 'columnas' => ['Rol' => 30, 'Alta' => 25, 'Baja' => 25, 'Estado' => 20]];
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

<script src="ver.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>