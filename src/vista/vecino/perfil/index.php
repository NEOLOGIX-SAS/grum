<?php
$perfil = 'vecino';
$titulo = 'Mi perfil';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-USR-04: los datos personales y, si es empleado, los de empleado; se cambian, junto con la contraseña, en modificar.php -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Mis datos</h2>
    <a href="modificar.php" class="btn btn-accent">Editar datos</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <div class="card-form">
    <dl class="datos">
      <div><dt>Nombre</dt><dd><?= $nombreUsuario ?></dd></div>
      <div><dt>Email</dt><dd><?= htmlspecialchars($usuarioPanel['email']) ?></dd></div>
      <?php if ($usuarioPanel['esEmpleado']): ?>
        <div><dt>Cédula de identidad</dt><dd><?= $usuarioPanel['ci'] ?></dd></div>
        <div><dt>Vencimiento del carné de salud</dt><dd><?= $usuarioPanel['vencimientoCarne'] ?></dd></div>
      <?php endif; ?>
    </dl>
  </div>

  <!-- RF-USR-07: el usuario pide su propia baja; RF-ADM-01: el administrador raíz no puede darse de baja, así que no ve la opción -->
  <?php if (!$usuarioPanel['esRaiz']): ?>
    <div class="bloque-titulo">
      <h2>Baja de la cuenta</h2>
    </div>
    <div class="card-form">
      <p class="form-usuario-aviso">Al darte de baja, tu cuenta pasa a estado Eliminado y no se puede reactivar.</p>
      <button type="button" class="btn btn-peligro" id="btnBaja">Dar de baja mi cuenta</button>
    </div>
  <?php endif; ?>
</div>

<!-- RF-USR-07: la baja se confirma con la contraseña -->
<dialog class="dialogo" id="dlgBaja" aria-labelledby="dlgBajaTitulo">
  <form id="formBaja">
    <h3 id="dlgBajaTitulo">Dar de baja mi cuenta</h3>
    <p>Tu cuenta pasa a estado Eliminado: tus datos se conservan, pero no vas a poder volver a iniciar sesión ni reactivarla.</p>
    <div class="field">
      <label for="bajaClave">Contraseña</label>
      <input type="password" id="bajaClave" autocomplete="current-password" required />
    </div>
    <div class="dialogo-acciones">
      <button type="button" class="btn btn-ghost" id="btnCancelarBaja">Cancelar</button>
      <button type="submit" class="btn btn-peligro">Dar de baja</button>
    </div>
  </form>
</dialog>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
