<?php
$perfil = 'administrador';
$vista = 'usuarios';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Búsqueda</h2>
  </div>

  <form class="card-form" id="formFiltroUsuarios">
    <div class="form-row form-row--filtro">
      <div class="field">
        <label for="filtroTexto">ID, nombre o email</label>
        <input type="text" id="filtroTexto" placeholder="Ej: 5, Lucía o lucia@correo.uy" />
      </div>
      <div class="field">
        <label for="filtroRol">Rol</label>
        <select id="filtroRol">
          <option value="">Todos</option>
          <option value="vecino">Solo vecino</option>
          <option value="administrador">Administrador</option>
          <option value="cuadrillero">Cuadrillero</option>
          <option value="operario">Operario</option>
        </select>
      </div>
      <button type="submit" class="btn btn--accent">Buscar</button>
    </div>
  </form>

  <div class="bloque-titulo">
    <h2>Consulta</h2>
  </div>
  <?php
  $tabla = ['id' => 'tablaUsuarios', 'columnas' => ['ID', 'Nombre', 'Email', 'Rol', 'Estado', 'Alta', 'Baja', 'Gestión']];
  require __DIR__ . '/../../assets/modules/tabla.php';
  ?>
</div>

<script src="usuarios.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
