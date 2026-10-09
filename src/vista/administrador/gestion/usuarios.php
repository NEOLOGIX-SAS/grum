<?php
$perfil = 'administrador';
$vista = 'usuarios';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="view-head view-head--accion">
    <div>
      <h2>Usuarios</h2>
      <p>Todos los usuarios registrados en el sistema. Filtrá por ID, nombre, email o rol.</p>
    </div>
    <a href="usuarios/modificar.php" class="btn btn--accent">Nuevo empleado</a>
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

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Rol</th>
          <th>Estado</th>
          <th>Alta</th>
          <th>Baja</th>
          <th>Gestión</th>
        </tr>
      </thead>
      <tbody id="tablaUsuarios"></tbody>
    </table>
  </div>
</div>

<!-- pop-up de confirmación de las acciones de gestión -->
<dialog class="dialogo" id="dlgConfirmar" aria-labelledby="dlgTitulo">
  <form method="dialog">
    <h3 id="dlgTitulo"></h3>
    <p id="dlgMensaje"></p>
    <div class="dialogo__acciones">
      <button type="submit" value="cancelar" class="btn btn--ghost">Cancelar</button>
      <button type="submit" value="confirmar" class="btn" id="dlgBoton"></button>
    </div>
  </form>
</dialog>

<script src="usuarios.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
