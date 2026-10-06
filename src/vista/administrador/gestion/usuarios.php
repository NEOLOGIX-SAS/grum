<?php
$vista = 'usuarios';
require __DIR__ . '/../../assets/modules/panel-admin.php';
?>
<div class="view is-active">
  <div class="view-head">
    <h2>Usuarios y empleados</h2>
    <p>Buscá usuarios, dales de alta como empleados y gestioná sus roles.</p>
  </div>

  <form class="card-form" id="formBuscar">
    <div class="field">
      <label for="buscarTexto">Buscar por ID, nombre o email</label>
      <input type="text" id="buscarTexto" minlength="2" placeholder="Ej: 5, Lucía o lucia@correo.uy" required />
    </div>
    <button type="submit" class="btn btn--accent">Buscar</button>
  </form>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Estado</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="tablaBusqueda">
        <tr><td colspan="5">Buscá un usuario para ver sus datos.</td></tr>
      </tbody>
    </table>
  </div>

  <div class="view-head">
    <h2>Alta de empleado</h2>
    <p>Sin ID de usuario se crea una cuenta nueva con contraseña generada. Con ID se asigna el rol a una cuenta existente.</p>
  </div>

  <form class="card-form" id="formEmpleado">
    <div class="form-row">
      <div class="field">
        <label for="empId">ID de usuario existente (opcional)</label>
        <input type="number" id="empId" min="1" placeholder="Vacío = cuenta nueva" />
      </div>
      <div class="field">
        <label for="empRol">Rol</label>
        <select id="empRol">
          <option value="Cuadrillero">Cuadrillero</option>
          <option value="Operario">Operario</option>
          <?php if ($esRaiz): ?>
          <option value="Administrador">Administrador (solo cuenta existente)</option>
          <?php endif; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="empNombre">Nombre</label>
        <input type="text" id="empNombre" maxlength="100" />
      </div>
      <div class="field">
        <label for="empEmail">Email</label>
        <input type="email" id="empEmail" maxlength="254" />
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="empCi">CI</label>
        <input type="text" id="empCi" inputmode="numeric" maxlength="11" placeholder="Ej: 4.567.890-5" />
      </div>
      <div class="field">
        <label for="empCarne">Vencimiento del carné de salud</label>
        <input type="date" id="empCarne" />
      </div>
    </div>
    <div class="field" id="campoInstalacion" hidden>
      <label for="empInstalacion">Instalación</label>
      <select id="empInstalacion"></select>
    </div>
    <button type="submit" class="btn btn--accent">Dar de alta</button>
    <div class="form-success" id="empExito"></div>
  </form>

  <div class="view-head">
    <h2>Empleados actuales</h2>
    <p>Usuarios con un rol de gestión activo.</p>
  </div>

  <div class="subtabs" id="rolSubtabs">
    <button type="button" class="subtab is-active" data-rol="cuadrillero">Cuadrilleros</button>
    <button type="button" class="subtab" data-rol="operario">Operarios</button>
    <button type="button" class="subtab" data-rol="administrador">Administradores</button>
  </div>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>CI</th>
          <th>Carné vence</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="tablaEmpleados"></tbody>
    </table>
  </div>
</div>

<script src="usuarios.js"></script>
<?php require __DIR__ . '/../../assets/modules/pie-admin.php'; ?>
