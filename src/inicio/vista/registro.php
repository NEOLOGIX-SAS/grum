<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Neologix — Crear cuenta</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" />
  <link rel="stylesheet" href="registro.css" />
  <link rel="stylesheet" href="../../assets/styles/footer.css" />
</head>
<body>

  <div class="body-bg"></div>

  <!-- HEADER -->
  <header class="header">
    <div class="header-inner">
      </a>
      <div class="brand">
        <div class="brand-isotipo">
          <img src="../../assets/images/grum_logos/isotipo_monocromatico_invertido.png" alt="Neologix isotipo" class="brand-isotipo" />
       
        </div>
      
        <span class="brand-name">GRUM</span>
      
      </div>
      <div class="header-right">
        ¿Ya tenés cuenta? <a href="signin.php">Iniciá sesión</a>
      </div>
    </div>
  </header>

  <!-- CONTENIDO -->
  <main class="main">
    <div class="card">

      <div class="card-header">
        <p class="card-title">Crear cuenta</p>
        <p class="card-sub">Registrate para acceder al sistema GRUM como vecino.</p>
      </div>

      <form id="form_registro" method="POST">

        <div class="field">
          <label for="usr_nombre">
            <i class="ti ti-user" aria-hidden="true"></i>
            Nombre
          </label>
          <input
            type="text"
            id="usr_nombre"
            name="usr_nombre"
            placeholder="Tu nombre"
            maxlength="100"
            required
          />
        </div>

        <div class="field">
          <label for="usr_email">
            <i class="ti ti-mail" aria-hidden="true"></i>
            Correo electrónico
          </label>
          <input
            type="email"
            id="usr_email"
            name="usr_email"
            placeholder="Tucorreo@gmail.com"
            autocomplete="email"
            required
          />
        </div>

        <div class="field">
          <div class="field-row">
            <label for="usr_pass">
              <i class="ti ti-lock" aria-hidden="true"></i>
              Contraseña
            </label>
          </div>
          <input
            type="password"
            id="usr_pass"
            name="usr_pass"
            placeholder="Mínimo 12 caracteres"
            minlength="12"
<<<<<<< HEAD:src/inicio/vista/registro.html
=======
            autocomplete="new-password"
            title="Al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial"
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b:src/inicio/vista/registro.php
            required
          />
        </div>

        <div class="field">
          <label for="usr_pass_confirm">
            <i class="ti ti-lock-check" aria-hidden="true"></i>
            Confirmar contraseña
          </label>
          <input
            type="password"
            id="usr_pass_confirm"
            name="usr_pass_confirm"
            placeholder="Repetí tu contraseña"
            minlength="12"
<<<<<<< HEAD:src/inicio/vista/registro.html
=======
            autocomplete="new-password"
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b:src/inicio/vista/registro.php
            required
          />
        </div>

        <div class="terminos">
          <input type="checkbox" id="terminos" name="terminos" required />
          <label for="terminos">
            Acepto los <a href="#">términos y condiciones</a> y la <a href="#">política de privacidad</a>
          </label>
        </div>

        <p class="form-error" id="errorMsg" role="alert"></p>

        <button type="submit" class="btn">
          <i class="ti ti-user-plus" aria-hidden="true"></i>
          Crear cuenta
        </button>

      </form>

      <div class="secure">
        <i class="ti ti-shield-check" aria-hidden="true"></i>
        Tus datos están protegidos — SSL/TLS encriptado
      </div>

    </div>
  </main>

  <?php include __DIR__ . '/../../modules/footer.php'; ?>

<script src="../controlador/registro.js"></script>

</body>
</html>
