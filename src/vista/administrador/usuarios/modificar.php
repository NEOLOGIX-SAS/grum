<?php
// sin id es el alta de un empleado nuevo; con id, la modificación de ese usuario
$idUsuario = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
// la página vuelve a la tabla desde la que se abrió: el alta siempre es de empleados
$desde = $_GET['desde'] ?? '';
$origen = !$idUsuario ? 'empleados' : (in_array($desde, ['empleados', 'administradores'], true) ? $desde : 'usuarios');
// rol de gestión ya elegido al llegar, por ejemplo desde el alta de administradores
$rolSugerido = in_array($_GET['rol'] ?? '', ['cuadrillero', 'operario', 'administrador'], true) ? $_GET['rol'] : '';

$perfil = 'administrador';
$titulo = $idUsuario ? "Modificar usuario $idUsuario" : 'Registrar usuario empleado';
$menuActivo = $origen;
require __DIR__ . '/../../templates/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2><?= $idUsuario ? 'Modificación' : 'Alta' ?></h2>
    <a href="../<?= $origen ?>/index.php" class="btn btn-ghost">Volver a <?= $origen ?></a>
  </div>
  <p class="form-usuario-aviso" id="usrResumen"></p>

  <form class="card-form form-usuario" id="formUsuario" data-id="<?= $idUsuario ?? '' ?>"
    data-volver="../<?= $origen ?>/index.php" data-rol="<?= $rolSugerido ?>">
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
      <p class="form-usuario-aviso" id="usrAvisoCarne" hidden></p>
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
    <p class="form-usuario-aviso" id="usrAvisoRol" hidden>Para cambiar el rol, primero revocalo desde la tabla de
      usuarios.</p>

    <button type="submit" class="btn btn-accent"
      id="usrGuardar"><?= $idUsuario ? 'Guardar cambios' : 'Crear empleado' ?></button>
    <div class="form-success" id="usrExito"></div>
  </form>
</div>

<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>