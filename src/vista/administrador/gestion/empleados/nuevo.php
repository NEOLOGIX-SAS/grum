<?php
$perfil = 'administrador';
$vista = 'empleados';
require __DIR__ . '/../../../assets/modules/panel.php';
require_once __DIR__ . '/../../../../controlador/administrador/instalaciones.php';

// RF-OPE-01: un operario nuevo solo va a una instalación que no esté fuera de servicio
$instalaciones = array_filter(buscarInstalaciones($bd, $usuarioPanel['id_usuario'], []), fn($instalacion) => $instalacion['estado'] !== 'Fuera de servicio');
?>
<!-- RF-USR-02, RF-CUA-01, RF-OPE-01: alta de empleados a partir de un usuario que ya existe -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Nuevo empleado</h2>
    <div class="bloque-titulo-acciones">
      <a href="../empleados.php" class="btn btn-ghost">Volver a empleados</a>
      <!-- RF-USR-02: si la persona no tiene cuenta, se crea el usuario junto con su rol -->
      <a href="../usuarios/modificar.php" class="btn btn-accent">Registrar usuario empleado</a>
    </div>
  </div>

  <?php
  $altaRol = ['titulo' => 'Datos del nuevo empleado', 'volver' => '../empleados.php', 'instalaciones' => array_column($instalaciones, 'nombre', 'id')];
  require __DIR__ . '/../../../assets/modules/alta-rol.php';
  ?>
</div>

<?php require __DIR__ . '/../../../assets/modules/panel-pie.php'; ?>
