<?php
require_once __DIR__ . '/../../controlador/core/sesion.php';
// RF-USR-03: solo la abre quien entró con la contraseña que le generó el administrador y todavía no la cambió
if (!tieneClavePendiente()) {
  header('Location: incidencias/index.php');
  exit();
}
?>
<!DOCTYPE html>
<html lang="es-UY">

<?php
$titulo = 'Cambiá tu contraseña';
$estilos = ['assets/styles/global.css'];
require __DIR__ . '/../templates/cabecera.php';
?>

<body>

  <main class="pantalla-centrada">
    <div>
      <img src="../assets/images/grum_logos/imagotipo.png" alt="GRUM" class="pantalla-centrada-logo" draggable="false" />

      <div class="view-head">
        <h2>Cambiá tu contraseña</h2>
        <p>
          Hola, <?= htmlspecialchars($_SESSION['usr_nombre']) ?>. Tu cuenta la creó un administrador con una contraseña provisoria.
          Antes de continuar, elegí una nueva que solo sepas vos: al menos 8 caracteres, con una minúscula, una mayúscula y un número.
        </p>
      </div>

      <form id="formClave">
        <div class="field">
          <label for="usr_pass">Nueva contraseña</label>
          <input type="password" id="usr_pass" name="usr_pass" minlength="8" autocomplete="new-password"
            title="Al menos 8 caracteres, con una minúscula, una mayúscula y un número" required />
        </div>
        <div class="field">
          <label for="usr_pass_confirm">Confirmar contraseña</label>
          <input type="password" id="usr_pass_confirm" name="usr_pass_confirm" minlength="8" autocomplete="new-password" required />
        </div>

        <div class="form-row">
          <a href="../../controlador/inicio/api/logout.php" class="btn btn-ghost">Cerrar sesión</a>
          <button type="submit" class="btn btn-accent">Guardar y continuar</button>
        </div>
      </form>
    </div>
  </main>

  <script src="../assets/js/api.js"></script>
  <script src="primer-ingreso.js"></script>

</body>

</html>
