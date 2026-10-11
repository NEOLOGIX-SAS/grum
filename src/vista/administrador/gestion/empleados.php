<?php
$perfil = 'administrador';
$vista = 'empleados';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Búsqueda</h2>
    <a href="usuarios/modificar.php" class="btn btn-accent">Nuevo empleado</a>
  </div>

  <form class="card-form" id="formFiltroEmpleados">
    <div class="form-row form-row-filtro">
      <div class="field">
        <label for="filtroTexto">ID, nombre o CI</label>
        <input type="text" id="filtroTexto" placeholder="Ej: 5, Lucía o 45123455" />
      </div>
      <div class="field">
        <label for="filtroRol">Rol</label>
        <select id="filtroRol">
          <option value="">Todos</option>
          <option value="cuadrillero">Cuadrillero</option>
          <option value="operario">Operario</option>
        </select>
      </div>
      <div class="field">
        <label for="filtroTrabajando">Trabajando (cuadrilleros)</label>
        <select id="filtroTrabajando">
          <option value="">Todos</option>
          <option value="1">Sí</option>
          <option value="0">No</option>
        </select>
      </div>
      <div class="field">
        <label for="filtroInstalacion">Instalación (operarios)</label>
        <select id="filtroInstalacion">
          <option value="">Todas</option>
        </select>
      </div>
      <button type="submit" class="btn btn-accent">Buscar</button>
    </div>
  </form>

  <div class="bloque-titulo">
    <h2>Consulta</h2>
  </div>
  <?php
  $tabla = ['id' => 'tablaEmpleados', 'columnas' => ['ID' => 6, 'Nombre' => 12, 'Email' => 16, 'CI' => 9, 'Rol' => 9, 'Instalación' => 11, 'Trabajando' => 8, 'Carné vence' => 12, 'Estado' => 8, 'Gestión' => ['ancho' => 9, 'orden' => false]]];
  require __DIR__ . '/../../assets/modules/tabla.php';
  ?>
</div>

<script src="empleados.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
