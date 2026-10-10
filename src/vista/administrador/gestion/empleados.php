<?php
$perfil = 'administrador';
$vista = 'empleados';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="view-head view-head--accion">
    <div>
      <h2>Empleados</h2>
      <p>Usuarios con rol de cuadrillero u operario. Filtrá por ID, nombre o CI, por rol, por si el cuadrillero está trabajando o por la instalación del operario.</p>
    </div>
    <a href="usuarios/modificar.php" class="btn btn--accent">Nuevo empleado</a>
  </div>

  <form class="card-form" id="formFiltroEmpleados">
    <div class="form-row form-row--filtro">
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
      <button type="submit" class="btn btn--accent">Buscar</button>
    </div>
  </form>

  <?php
  $tabla = ['id' => 'tablaEmpleados', 'columnas' => ['ID', 'Nombre', 'Email', 'CI', 'Rol', 'Instalación', 'Trabajando', 'Carné vence', 'Estado', 'Gestión']];
  require __DIR__ . '/../../assets/modules/tabla.php';
  ?>
</div>

<script src="empleados.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
