<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Neologix — Iniciar sesión</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" />
  <link rel="stylesheet" href="signin.css" />
  <link rel="stylesheet" href="../../assets/styles/footer.css" />
</head>
<body>

<main class="signin-main">
<div class="layout">

  <!-- PANEL IZQUIERDO -->
  <div class="left-panel">
    <div class="left-bg"></div>
    <div class="left-overlay"></div>
    <div class="left-content">
      <div>
        <div class="brand">
          <div class="brand-icon">
            <img src="../../assets/images/grum_logos/isotipotransparente.png" alt="Neologix isotipo" class="brand-isotipo" />
          </div>
          <span class="brand-name">Gestion de Residuos Urbanos de Montevideo</span>
        </div>
        <h2 class="left-headline">Gestión inteligente de residuos urbanos</h2>
        <p class="left-desc">Plataforma tecnológica para municipios, intendencias y los residentes de Montevideo. Trazabilidad, control y análisis en tiempo real.</p>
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
          <div class="stat-value" id="statContenedores">—</div>
          <div class="stat-label">Contenedores en funcionamiento</div>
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
      <p class="form-subtitle">Accedé al panel de gestión de GRUM</p>
      
    </div>

    <form id="form_login" method="POST">

      <div class="field">
        <label for="usr_email">
          <i class="ti ti-mail"></i>
          Correo electronico
        </label>
        <input 
          type="email" 
          id="usr_email" 
          name="usr_email" 
          placeholder="usuario@gmail.com" 
          autocomplete="email"
          required
        />
      </div>

      <div class="field">
        <div class="field-row">
          <label for="usr_pass">
            <i class="ti ti-lock"></i>
            Contraseña
          </label>
          
        </div>
        <input 
          type="password" 
          id="usr_pass" 
          name="usr_pass" 
          placeholder="••••••••" 
          autocomplete="current-password"
          required
        />
      </div>

      <p class="form-error" id="errorMsg" role="alert"></p>

      <button type="submit" class="btn-main">
        <i class="ti ti-login"></i>
        Iniciar sesión
      </button>

    </form>

  
    <div class="secure-badge">
      <i class="ti ti-shield-check"></i>
      Conexión segura — SSL/TLS encriptado
    </div>
    <div class="createaccount">
  <p class="footer-text">
    
  ¿No tenés cuenta? <a href="registro.php">Crear cuenta</a>
</p>
</div>
  </div>

</div>
</main>

<?php include __DIR__ . '/../../modules/footer.php'; ?>

<script src="../controlador/signin.js"></script>

</body>
</html>
