<?php
$perfil = 'administrador';
$titulo = 'Registrar usuario empleado';
// el alta de un empleado se abre desde empleados y vuelve ahí
$menuActivo = 'empleados';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/administrador/instalaciones.php';

// RF-OPE-01: un operario nuevo solo va a una instalación que no esté fuera de servicio
$instalaciones = array_filter(buscarInstalaciones($bd, $usuarioPanel['id_usuario'], []), fn($instalacion) => $instalacion['estado'] !== 'Fuera de servicio');
?>
<!-- RF-USR-02: alta de un empleado que todavía no tiene cuenta, con una contraseña generada -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Registrar empleado</h2>
    <a href="../empleados/index.php" class="btn btn-ghost">Volver a empleados</a>
  </div>

  <form class="card-form form-usuario" id="formUsuario">
    <h3>Datos personales</h3>
    <div class="form-row">
      <div class="field">
        <label for="usrNombre">Nombre</label>
        <input type="text" id="usrNombre" maxlength="100" pattern="[\p{L} ]+" title="Solo letras y espacios" required />
      </div>
      <div class="field">
        <label for="usrEmail">Email</label>
        <input type="email" id="usrEmail" maxlength="254" required />
      </div>
    </div>

    <h3>Datos de empleado</h3>
    <div class="form-row">
      <div class="field">
        <label for="usrCi">CI</label>
        <input type="text" id="usrCi" inputmode="numeric" maxlength="11" placeholder="Ej: 4.567.890-5" required />
      </div>
      <div class="field">
        <label for="usrCarne">Vencimiento del carné de salud</label>
        <input type="date" id="usrCarne" required />
      </div>
    </div>

    <h3>Rol de gestión</h3>
    <div class="form-row">
      <div class="field">
        <label for="usrRol">Rol</label>
        <select id="usrRol">
          <option value="cuadrillero">Cuadrillero</option>
          <option value="operario">Operario</option>
        </select>
      </div>
      <!-- RF-OPE-01: solo el operario pertenece a una instalación -->
      <div class="field" id="campoInstalacion" hidden>
        <label for="usrInstalacion">Instalación</label>
        <select id="usrInstalacion">
          <?php foreach ($instalaciones as $instalacion): ?>
            <option value="<?= $instalacion['id'] ?>">#<?= $instalacion['id'] ?> · <?= htmlspecialchars($instalacion['nombre']) ?></option>
          <?php endforeach; ?>
          <?php if (!$instalaciones): ?>
            <option value="">No hay instalaciones disponibles</option>
          <?php endif; ?>
        </select>
      </div>
    </div>

    <button type="submit" class="btn btn-accent" id="usrGuardar">Crear empleado</button>
    <div class="form-success" id="usrExito"></div>
  </form>
</div>

<script src="nuevo.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
