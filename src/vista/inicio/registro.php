<?php
require_once __DIR__ . '/../../controlador/core/sesion.php';
// con la sesión abierta no hace falta crear otra cuenta
redirigirSesionAbierta('../');
?>
<!DOCTYPE html>
<html lang="es-UY">

<?php
$titulo = 'Registrarse';
$estilos = ['https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css', 'assets/styles/inicio.css', 'assets/styles/pie.css'];
require __DIR__ . '/../templates/cabecera.php';
?>

<body>

  <main class="signin-main">
    <a href="index.php" class="back-link">
      <i class="ti ti-arrow-left"></i>
      Volver al inicio
    </a>

    <div class="layout layout-registro">

      <!-- RF-USR-01: nombre, email y contraseña; la cuenta nueva tiene el rol Vecino -->
      <div class="right-panel">
        <div class="form-header">
          <p class="form-title">Registrate</p>
          <p class="form-subtitle">Sumate como vecino: reportá los problemas de los contenedores de tu barrio y seguí
            cómo se resuelven.</p>
        </div>

        <form id="form_registro">

          <div class="field">
            <label for="usr_nombre">
              <i class="ti ti-user"></i>
              Nombre
            </label>
            <input type="text" id="usr_nombre" name="usr_nombre" placeholder="Tu nombre" maxlength="100"
              autocomplete="name" required />
          </div>

          <div class="field">
            <label for="usr_email">
              <i class="ti ti-mail"></i>
              Correo electrónico
            </label>
            <input type="email" id="usr_email" name="usr_email" placeholder="usuario@dominio.com" maxlength="254"
              autocomplete="email" required />
          </div>

          <div class="field">
            <label for="usr_pass">
              <i class="ti ti-lock"></i>
              Contraseña
            </label>
            <input type="password" id="usr_pass" name="usr_pass" placeholder="••••••••" autocomplete="new-password"
              required />
          </div>

          <div class="field">
            <label for="usr_pass_confirm">
              <i class="ti ti-lock-check"></i>
              Confirmar contraseña
            </label>
            <input type="password" id="usr_pass_confirm" name="usr_pass_confirm" placeholder="••••••••"
              autocomplete="new-password" required />
          </div>

          <!-- se abre en otra pestaña para no perder lo que ya se escribió -->
          <label class="casilla-privacidad">
            <input type="checkbox" required />
            <span>Leí y acepto la <a href="privacidad.php" target="_blank">política de privacidad</a></span>
          </label>

          <p class="form-error" id="errorMsg" role="alert"></p>

          <button type="submit" class="btn-main">
            <i class="ti ti-user-plus"></i>
            Crear cuenta
          </button>

        </form>

        <p class="footer-text">¿Ya tenés cuenta? <a href="signin.php">Iniciá sesión</a></p>
      </div>

    </div>
  </main>

  <?php include __DIR__ . '/../templates/footer.php'; ?>

  <script src="registro.js"></script>

</body>

</html>
