<?php
$perfil = 'vecino';
$titulo = 'Mi perfil';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-USR-04: datos personales, los de empleado si lo es, y cambio de contraseña -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Mis datos</h2>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <form class="card-form" id="formPerfil">
    <div class="form-row">
      <div class="field">
        <label for="perfilNombre">Nombre</label>
        <!-- el empleado no puede cambiar su nombre -->
        <input type="text" id="perfilNombre" maxlength="100" value="<?= $nombreUsuario ?>" required<?= $usuarioPanel['esEmpleado'] ? ' readonly' : '' ?> />
      </div>
      <div class="field">
        <label for="perfilEmail">Email</label>
        <input type="email" id="perfilEmail" maxlength="254" value="<?= htmlspecialchars($usuarioPanel['email']) ?>" required />
      </div>
    </div>

    <?php if ($usuarioPanel['esEmpleado']): ?>
      <div class="form-row">
        <div class="field">
          <label for="perfilCi">Cédula de identidad</label>
          <input type="text" id="perfilCi" value="<?= $usuarioPanel['ci'] ?>" readonly />
        </div>
        <div class="field">
          <label for="perfilCarne">Vencimiento del carné de salud</label>
          <input type="text" id="perfilCarne" value="<?= $usuarioPanel['vencimientoCarne'] ?>" readonly />
        </div>
      </div>
      <p class="form-usuario-aviso">Tu nombre y tus datos de empleado solo los puede modificar un administrador.</p>
    <?php endif; ?>

    <button type="submit" class="btn btn-accent">Guardar cambios</button>
  </form>

  <div class="bloque-titulo">
    <h2>Cambiar contraseña</h2>
  </div>

  <form class="card-form" id="formClave">
    <p class="form-usuario-aviso">Al menos 8 caracteres, con una minúscula, una mayúscula y un número.</p>
    <div class="field">
      <label for="claveActual">Contraseña actual</label>
      <input type="password" id="claveActual" autocomplete="current-password" required />
    </div>
    <div class="form-row">
      <div class="field">
        <label for="claveNueva">Nueva contraseña</label>
        <input type="password" id="claveNueva" minlength="8" autocomplete="new-password" required />
      </div>
      <div class="field">
        <label for="claveConfirmar">Confirmar nueva contraseña</label>
        <input type="password" id="claveConfirmar" minlength="8" autocomplete="new-password" required />
      </div>
    </div>
    <button type="submit" class="btn btn-accent">Cambiar contraseña</button>
  </form>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
