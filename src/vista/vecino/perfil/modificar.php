<?php
$perfil = 'vecino';
$titulo = 'Editar datos';
require __DIR__ . '/../../templates/panel.php';
$esEmpleado = $usuarioPanel['esEmpleado'];
?>
<!-- RF-USR-04: el vecino cambia su nombre y su email; el empleado, solo su email. Los dos cambian su contraseña, con la actual como confirmación -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Mis datos</h2>
    <a href="index.php" class="btn btn-ghost">Volver a mi perfil</a>
  </div>

  <form class="card-form" id="formPerfil">
    <div class="form-row">
      <div class="field">
        <label for="perfilNombre">Nombre</label>
        <input type="text" id="perfilNombre" maxlength="100" value="<?= $nombreUsuario ?>" <?= $esEmpleado ? 'disabled' : 'required' ?> />
      </div>
      <div class="field">
        <label for="perfilEmail">Email</label>
        <input type="email" id="perfilEmail" maxlength="254" value="<?= htmlspecialchars($usuarioPanel['email']) ?>" required />
      </div>
    </div>

    <?php if ($esEmpleado): ?>
      <div class="form-row">
        <div class="field">
          <label for="perfilCi">Cédula de identidad</label>
          <input type="text" id="perfilCi" value="<?= $usuarioPanel['ci'] ?>" disabled />
        </div>
        <div class="field">
          <label for="perfilCarne">Vencimiento del carné de salud</label>
          <input type="text" id="perfilCarne" value="<?= $usuarioPanel['vencimientoCarne'] ?>" disabled />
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

<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
