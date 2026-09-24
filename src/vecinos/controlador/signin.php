<?php
session_start();
require_once __DIR__ . '/conexion.php';

// Todo usuario registrado inicia sesión en la interfaz de Vecino
if (isset($_SESSION['usr_id']) && ($_SESSION['usr_rol'] ?? '') === 'vecino') {
  header('Location: ../vista/perfil.php');
  exit();
}

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['usr_email'] ?? '');
  $pass  = $_POST['usr_pass'] ?? '';

  if ($email === '' || $pass === '') {
    $errorMsg = 'Completá todos los campos para continuar.';
  } else {
    $stmt = $pdo->prepare("
      SELECT id_usuario, nombre, email, contrasenia_hash, salt, estado
      FROM usuario
      WHERE email = ?
      LIMIT 1
    ");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    $hashCalculado = $usuario ? hash('sha256', $pass . $usuario['salt']) : '';

    if (!$usuario || !hash_equals($usuario['contrasenia_hash'], $hashCalculado)) {
      $errorMsg = 'Email o contraseña incorrectos.';
    } elseif ($usuario['estado'] !== 'Activo') {
      $errorMsg = 'La cuenta no está activa.';
    } else {
      session_regenerate_id(true);
      $_SESSION['usr_id']     = (int) $usuario['id_usuario'];
      $_SESSION['usr_email']  = $usuario['email'];
      $_SESSION['usr_nombre'] = $usuario['nombre'];
      $_SESSION['usr_rol']    = 'vecino';

      header('Location: ../vista/perfil.php');
      exit();
    }
  }

  if ($errorMsg !== '') {
    header('Location: signin.php?msg=' . urlencode($errorMsg));
    exit();
  }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Neologix — Iniciar sesión</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" />
  <link rel="stylesheet" href="../../assets/styles/signin.css" />
</head>

<body>

  <div class="layout">

    <!-- PANEL IZQUIERDO -->
    <div class="left-panel">
      <div class="left-bg"></div>
      <div class="left-overlay"></div>
      <div class="left-content">
        <div>
          <div class="brand">
            <div class="brand-icon">
              <img src="isotipotransparente.png" alt="Neologix isotipo" class="brand-isotipo" />
            </div>
            <span class="brand-name">Gestion de Residuos Urbanos de Montevideo</span>
          </div>
          <h2 class="left-headline">Gestión inteligente de residuos urbanos</h2>
          <p class="left-desc">Plataforma tecnológica para municipios, intendencias y los residentes de Montevideo.
            Trazabilidad, control y análisis en tiempo real.</p>
        </div>
        <div class="stats">
          <div class="stat-card">
            <div class="stat-value">+8</div>
            <div class="stat-label">Municipios conectados</div>
          </div>
          <div class="stat-card">
            <div class="stat-value">98%</div>
            <div class="stat-label">Uptime del sistema</div>
          </div>
          <div class="stat-card">
            <div class="stat-value">4.800</div>
            <div class="stat-label">Contenedores monitoreados</div>
          </div>
          <div class="stat-card">
            <div class="stat-value">24/7</div>
            <div class="stat-label">Soporte técnico</div>
          </div>
        </div>
      </div>
    </div>

    <!-- PANEL DERECHO -->
    <div class="right-panel">
      <div class="form-header">
        <p class="form-title">Iniciá sesión</p>
        <p class="footer-text">
          ¿No tenés cuenta? <a href="../../inicio/vista/registro.html">Crear cuenta</a>
        </p>
      </div>

      <!--
      Formulario POST hacia este mismo controlador (signin.php),
      que valida contra la base de datos y abre la sesión del vecino.
    -->
      <form id="form_login" action="signin.php" method="POST">

        <div class="field">
          <label for="usr_email">
            <i class="ti ti-mail"></i>
            Correo electronico
          </label>
          <input type="email" id="usr_email" name="usr_email" placeholder="usuario@gmail.com" autocomplete="email"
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
            minlength="1" required />
        </div>




        <button type="submit" class="btn-main">
          <i class="ti ti-login"></i>
          Iniciar sesión
        </button>

      </form>


      <div class="secure-badge">
        <i class="ti ti-shield-check"></i>
        Conexión segura — SSL/TLS encriptado
      </div>
    </div>

  </div>

  <script src="signin.js"></script>

</body>

</html>
