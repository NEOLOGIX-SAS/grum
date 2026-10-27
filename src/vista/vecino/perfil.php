<?php
require_once __DIR__ . '/../../controlador/core/sesion.php';
if (!tieneSesionActiva('vecino')) {
  header('Location: ' . (tieneClavePendiente() ? 'primer-ingreso.php' : '../inicio/signin.php'));
  exit();
}
?>
<!DOCTYPE html>
<html lang="es-UY">

<?php
$titulo = 'Mi cuenta';
$descripcion = 'Gestioná tus datos y reportá incidencias de recolección con GRUM.';
$estilos = ['assets/styles/global.css', 'assets/styles/encabezado.css', 'assets/styles/estilos-obsoletos.css'];
require __DIR__ . '/../templates/cabecera.php';
?>

<body>

  <!-- encabezado -->
  <header class="header is-scrolled" id="header">
    <div class="container header-bar">
      <a href="../inicio/index.php" class="brand">
        <img src="../assets/images/grum_logos/imagotipo.png" alt="GRUM" class="brand-icon" />
        <span class="brand-name"></span>
      </a>

      <nav class="nav" id="nav">
        <div class="nav-links">
          <a href="../inicio/index.php">Servicios</a>
          <a href="../inicio/index.php">Cobertura</a>
        </div>

        <div class="account-menu" id="accountMenu">
          <button class="account-menu-trigger" id="accountTrigger" aria-expanded="false">
            <span class="avatar avatar-sm" id="headerAvatar"></span>
            <span class="account-menu-name" id="headerName"></span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="account-menu-drop" id="accountDrop">
            <a href="../inicio/index.php">Volver al sitio</a>
            <a href="../../controlador/inicio/api/logout.php" id="logoutLink">Cerrar sesión</a>
          </div>
        </div>

        <button id="toggle-theme" class="btn btn-ghost" style="margin-right:0.3rem;">Modo oscuro</button>

        <button class="nav-toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false">
          <span></span>
        </button>
      </nav>
  </header>

  <main id="top">
    <section class="dash-hero">
      <div class="container">
        <div class="eyebrow">Mi cuenta</div>
        <h1 class="dash-hero-title">Hola, <span id="greetName"></span></h1>
        <p class="dash-hero-lead">Desde acá administrás tus datos y tus incidencias con GRUM.</p>
      </div>
    </section>

    <section class="dash">
      <div class="container dash-layout">

        <!-- panel lateral -->
        <aside class="dash-sidebar">
          <div class="dash-user">
            <span class="avatar" id="sidebarAvatar"></span>
            <div>
              <div class="dash-user-name" id="sidebarName"></div>
              <div class="dash-user-meta" id="sidebarEmail"></div>
            </div>
          </div>

          <nav class="dash-nav" id="dashNav">
            <button type="button" class="dash-nav-item is-active" data-vista="perfil">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 20c1.6-3.6 5-5.5 8-5.5s6.4 1.9 8 5.5" />
              </svg>
              Mi perfil
            </button>
            <button type="button" class="dash-nav-item" data-vista="reportar">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 3 2 21h20L12 3Z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              Reportar incidencia
            </button>
            <button type="button" class="dash-nav-item" data-vista="incidencias">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 5h16M4 12h16M4 19h10" />
                <circle cx="20" cy="19" r="1.6" />
              </svg>
              Mis incidencias
              <span class="dash-nav-badge" id="navBadge">0</span>
            </button>
          </nav>
        </aside>

        <!-- panel -->
        <div class="dash-panel">

          <!-- vista: perfil -->
          <div class="view is-active" data-vista="perfil">
            <div class="view-head">
              <h2>Mi perfil</h2>
              <p>Estos son tus datos personales.</p>
            </div>

            <form class="card-form" id="profileForm">
              <div class="form-row">
                <div class="field">
                  <label for="p-nombre">Nombre</label>
                  <input type="text" id="p-nombre" name="nombre" maxlength="100" required />
                </div>
                <div class="field">
                  <label for="p-email">Email</label>
                  <input type="email" id="p-email" name="email" maxlength="254" required />
                </div>
              </div>

              <div id="employeeData" hidden>
                <div class="form-row">
                  <div class="field">
                    <label for="p-ci">Cédula de identidad</label>
                    <input type="text" id="p-ci" readonly />
                  </div>
                  <div class="field">
                    <label for="p-carne">Vencimiento del carné de salud</label>
                    <input type="text" id="p-carne" readonly />
                  </div>
                </div>
                <p class="view-head" style="margin-bottom:1rem;">Tu nombre y tus datos de empleado solo los puede modificar un administrador.</p>
              </div>

              <button type="submit" class="btn btn-accent">Guardar cambios</button>
              <div class="form-success" id="profileSuccess">✓ Tus datos se actualizaron correctamente.</div>
            </form>

            <div class="view-head" style="margin-top:2rem;">
              <h2>Cambiar contraseña</h2>
              <p>Al menos 8 caracteres, con una minúscula, una mayúscula y un número.</p>
            </div>

            <form class="card-form" id="passwordForm">
              <div class="field">
                <label for="c-actual">Contraseña actual</label>
                <input type="password" id="c-actual" autocomplete="current-password" required />
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="c-nueva">Nueva contraseña</label>
                  <input type="password" id="c-nueva" minlength="8" autocomplete="new-password" required />
                </div>
                <div class="field">
                  <label for="c-confirmar">Confirmar nueva contraseña</label>
                  <input type="password" id="c-confirmar" minlength="8" autocomplete="new-password" required />
                </div>
              </div>
              <button type="submit" class="btn btn-accent">Cambiar contraseña</button>
              <div class="form-success" id="passwordSuccess">✓ Tu contraseña se cambió correctamente.</div>
            </form>
          </div>

          <!-- vista: reportar incidencia -->
          <div class="view" data-vista="reportar">
            <div class="view-head">
              <h2>Reportar una incidencia</h2>
              <p>Contanos qué pasó con un contenedor y lo derivamos al equipo de GRUM.</p>
            </div>

            <form class="card-form" id="incidentForm">
              <div class="form-row">
                <div class="field">
                  <label for="i-motivo">Motivo</label>
                  <select id="i-motivo" name="motivo" required>
                    <option value="" disabled selected>Elegí una opción</option>
                    <option>Rotura</option>
                    <option>Desborde</option>
                    <option>Basura fuera de lugar</option>
                    <option>Vandalizado</option>
                    <option>Otro</option>
                  </select>
                </div>
                <div class="field">
                  <label for="i-contenedor">ID del contenedor</label>
                  <input type="number" id="i-contenedor" name="idContenedor" min="1" step="1" placeholder="Número del contenedor" required />
                </div>
              </div>
              <div class="field">
                <label for="i-descripcion">Descripción</label>
                <textarea id="i-descripcion" name="descripcion" maxlength="2000" placeholder="Contanos con el mayor detalle posible" required></textarea>
              </div>
              <button type="submit" class="btn btn-accent">Enviar reporte</button>
              <div class="form-success" id="incidentSuccess">✓ Reporte enviado. Lo vas a ver en "Mis incidencias".</div>
            </form>
          </div>

          <!-- vista: mis incidencias -->
          <div class="view" data-vista="incidencias">
            <div class="view-head">
              <h2>Mis incidencias</h2>
              <p>Seguimiento de los reportes que enviaste a GRUM.</p>
              <p id="incidentSummary"></p>
            </div>

            <div class="incident-list" id="incidentList"></div>
            <div class="empty-state" id="incidentEmpty">
              <p>Todavía no reportaste ninguna incidencia.</p>
            </div>
          </div>

        </div>
      </div>
    </section>
  </main>

  <!-- pie de página -->
  <footer class="footer">
    <div class="container footer-bottom" style="border-top:none; padding-top:0;">
      <span>© 2026 GRUM — Gestión de Residuos Urbanos de Montevideo.</span>
      <a href="../inicio/index.php">Contacto</a>
    </div>
  </footer>

  <script src="../assets/js/api.js"></script>
  <script src="perfil.js"></script>
</body>

</html>
