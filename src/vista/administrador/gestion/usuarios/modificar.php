<?php
// sin id es el alta de un empleado nuevo; con id, la modificación de ese usuario
$idUsuario = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
// la página vuelve a la tabla desde la que se abrió: el alta siempre es de empleados
$origen = !$idUsuario || ($_GET['desde'] ?? '') === 'empleados' ? 'empleados' : 'usuarios';

$perfil = 'administrador';
$vista = $origen;
require __DIR__ . '/../../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="view-head view-head--accion">
    <div>
      <h2><?= $idUsuario ? "Modificar usuario #$idUsuario" : 'Nuevo usuario empleado' ?></h2>
      <p id="usrResumen">
        <?= $idUsuario
          ? 'Los cambios quedan registrados a tu nombre.'
          : 'Se crea una cuenta nueva con una contraseña generada, que el empleado cambia en su primer inicio de sesión.' ?>
      </p>
    </div>
    <a href="../<?= $origen ?>.php" class="btn btn--ghost">Volver a <?= $origen ?></a>
  </div>

  <form class="card-form form-usuario" id="formUsuario" data-id="<?= $idUsuario ?? '' ?>"
    data-volver="../<?= $origen ?>.php">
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

    <div id="bloqueEmpleado">
      <h3>Datos de empleado</h3>
      <div class="form-row">
        <div class="field">
          <label for="usrCi">CI</label>
          <input type="text" id="usrCi" inputmode="numeric" maxlength="11" placeholder="Ej: 4.567.890-5" />
        </div>
        <div class="field">
          <label for="usrCarne">Vencimiento del carné de salud</label>
          <input type="date" id="usrCarne" />
        </div>
      </div>
      <p class="form-usuario__aviso" id="usrAvisoCarne" hidden></p>
    </div>

    <h3>Rol de gestión</h3>
    <div class="form-row">
      <div class="field">
        <label for="usrRol">Rol</label>
        <select id="usrRol"></select>
      </div>
      <div class="field" id="campoInstalacion" hidden>
        <label for="usrInstalacion">Instalación</label>
        <select id="usrInstalacion"></select>
      </div>
    </div>
    <p class="form-usuario__aviso" id="usrAvisoRol" hidden>Para cambiar el rol, primero revocalo desde la tabla de
      usuarios.</p>

    <button type="submit" class="btn btn--accent"
      id="usrGuardar"><?= $idUsuario ? 'Guardar cambios' : 'Crear empleado' ?></button>
    <div class="form-success" id="usrExito"></div>
  </form>
</div>

<script src="modificar.js"></script>
<?php require __DIR__ . '/../../../assets/modules/panel-pie.php'; ?>