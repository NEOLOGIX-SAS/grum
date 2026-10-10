<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Neologix — Iniciar sesión</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" />
  <link rel="stylesheet" href="signin.css" />
  <link rel="stylesheet" href="../assets/styles/footer.css" />
  <link rel="stylesheet" href="../assets/styles/imagenes.css" />
</head>

<body>

  <main class="signin-main">
    <a href="index.php" class="back-link">
      <i class="ti ti-arrow-left"></i>
      Volver al inicio
    </a>

    <div class="layout">

      <!-- panel izquierdo -->
      <div class="left-panel">
        <div class="left-bg"></div>
        <div class="left-overlay"></div>
        <div class="left-content">
          <div class="brand">
            <img src="../assets/images/grum_logos/isotipo_monocromatico_invertido.png" alt="GRUM isotipo"
              class="brand-isotipo" draggable="false" />
            <span class="brand-name">GRUM</span>
          </div>
          <p class="left-desc">Plataforma tecnológica para municipios, intendencias y los residentes de Montevideo.
            Trazabilidad, control y análisis en tiempo real.</p>
        </div>
      </div>

      <!-- panel derecho -->
      <div class="right-panel">
        <div class="form-header">
          <p class="form-title">Iniciá sesión</p>
          <p class="form-subtitle">Accedé a la plataforma.</p>
        </div>

        <form id="form_login" method="POST">

          <div class="field">
            <label for="usr_email">
              <i class="ti ti-mail"></i>
              Correo electronico
            </label>
            <input type="email" id="usr_email" name="usr_email" placeholder="usuario@dominio.com" autocomplete="email"
              required />
          </div>

          <div class="field">
            <div class="field-row">
              <label for="usr_pass">
                <i class="ti ti-lock"></i>
                Contraseña
              </label>

            </div>
            <input type="password" id="usr_pass" name="usr_pass" placeholder="••••••••" autocomplete="current-password"
              required />
          </div>

          <p class="form-error" id="errorMsg" role="alert"></p>

          <button type="submit" class="btn-main">
            <i class="ti ti-login"></i>
            Iniciar sesión
          </button>

        </form>

        <div class="createaccount">
          <p class="footer-text">

            ¿No tenés cuenta? <a href="registro.php">Crear cuenta</a>
          </p>
        </div>
      </div>

    </div>
  </main>

  <?php include __DIR__ . '/../assets/modules/footer.php'; ?>

  <script src="signin.js"></script>

</body>

</html>