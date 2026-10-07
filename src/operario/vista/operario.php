<?php
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/modelos/Usuario.php';

// el rol de sesión es 'vecino' (RF-USR-03): el rol de operario se comprueba en la base
if (!sesionActiva('vecino')) {
  header('Location: ../../inicio/vista/signin.php');
  exit();
}
if (Usuario::rolGestion($bd, (int) $_SESSION['usr_id']) !== 'operario') {
  header('Location: ../../vecinos/vista/perfil.php');
  exit();
}
?>
<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de operario — GRUM</title>
  <meta name="description" content="Capacidad, maquinaria y recepción de camiones de la instalación del operario." />
  <link rel="icon" type="image/png" href="../../assets/images/grum_logos/imagotipo.png" />
  <link rel="stylesheet" href="../../assets/styles/global.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard-panel.css" />
</head>

<body>

  <header class="header is-scrolled" id="header">
    <div class="container header__bar">
      <a href="../../inicio/vista/index.php" class="brand">
        <img src="../../assets/images/grum_logos/imagotipo.png" alt="GRUM" class="brand__icon" />
        <span class="brand__name">GRUM</span>
      </a>

      <nav class="nav" id="nav">
        <div class="nav__links">
          <a href="../../inicio/vista/index.php">Servicios</a>
          <a href="../../inicio/vista/index.php#cobertura">Cobertura</a>
          <a href="../../inicio/vista/index.php#contacto">Contacto</a>
        </div>

        <div class="account-menu" id="accountMenu">
          <button class="account-menu__trigger" id="accountTrigger" aria-expanded="false">
            <span class="avatar avatar--sm" id="headerAvatar">OP</span>
            <span class="account-menu__name" id="headerName">Operario</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="account-menu__drop" id="accountDrop">
            <a href="../../vecinos/vista/perfil.php">Mi cuenta</a>
            <a href="../../inicio/vista/index.php">Volver al sitio</a>
            <a href="../../vecinos/controlador/logout.php" id="logoutLink">Cerrar sesión</a>
          </div>
        </div>
      </nav>

      <div class="header__actions">
        <button id="toggle-theme" class="btn btn--ghost" style="margin-right:0.3rem;">Modo oscuro</button>
        <button class="nav__toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false">
          <span></span>
        </button>
      </div>
    </div>
  </header>

  <main id="top">
    <section class="dash-hero">
      <div class="container">
        <div class="eyebrow">Panel de operario</div>
        <h1 class="dash-hero__title">Hola, <span id="greetName">Operario</span></h1>
        <p class="dash-hero__lead">Controlá la capacidad y la maquinaria de tu instalación y recibí los camiones de las rutas.</p>
      </div>
    </section>

    <section class="dash">
      <div class="container">
        <button type="button" class="dash__mobile-toggle" id="sidebarMobileToggle" aria-label="Abrir menú del panel" aria-expanded="false">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          Menú
        </button>
      </div>

      <div class="dash__overlay" id="dashOverlay"></div>

      <div class="container dash__layout" id="dashLayout">

        <aside class="dash__sidebar" id="dashSidebar">
          <div class="dash__user">
            <span class="avatar" id="sidebarAvatar">OP</span>
            <div class="dash__user-text">
              <div class="dash__user-name" id="sidebarName">Operario</div>
              <div class="dash__user-meta" id="sidebarInstalacion">Operario</div>
            </div>
            <button type="button" class="dash__collapse-btn" id="sidebarCollapseBtn" aria-label="Colapsar menú" aria-expanded="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m14 6-6 6 6 6" />
              </svg>
            </button>
          </div>

          <nav class="dash__nav" id="dashNav">
            <button type="button" class="dash__nav-item is-active" data-view="dashboard">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="3" y="3" width="8" height="8" rx="1.5" />
                <rect x="13" y="3" width="8" height="5" rx="1.5" />
                <rect x="13" y="10" width="8" height="11" rx="1.5" />
                <rect x="3" y="13" width="8" height="8" rx="1.5" />
              </svg>
              <span class="dash__nav-label">Resumen</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="instalacion">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 21h18" />
                <path d="M5 21V10l7-5 7 5v11" />
                <path d="M9 21v-6h6v6" />
              </svg>
              <span class="dash__nav-label">Mi instalación</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="maquinaria">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="12" r="3" />
                <path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1" />
              </svg>
              <span class="dash__nav-label">Maquinaria</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="recepcion">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 17l6-6 4 4 8-8" />
                <path d="M17 7h4v4" />
              </svg>
              <span class="dash__nav-label">Recepción de camiones</span>
              <span class="dash__nav-badge" id="recepcionBadge">0</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="camiones">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="2" y="8" width="12" height="8" rx="1.2" />
                <path d="M14 11h4l3 3v2h-7z" />
                <circle cx="7" cy="18" r="1.6" />
                <circle cx="17.5" cy="18" r="1.6" />
              </svg>
              <span class="dash__nav-label">Camiones</span>
            </button>
          </nav>
        </aside>

        <div class="dash__panel">

          <!-- Vista: resumen (RF-INS-03) -->
          <div class="view is-active" data-view="dashboard">
            <div class="view-head">
              <h2>Estado de la instalación</h2>
              <p id="resumenInstalacion">Capacidad y recepciones pendientes de tu instalación.</p>
            </div>
            <div id="avisosResumen"></div>
            <div class="stats-grid" id="statsGrid"></div>
          </div>

          <!-- Vista: mi instalación (RF-INS-02) -->
          <div class="view" data-view="instalacion">
            <div class="view-head">
              <h2>Mi instalación</h2>
              <p>Toda la información registrada de la instalación a la que pertenecés.</p>
            </div>
            <div class="data-table-wrap">
              <table class="data-table">
                <tbody id="tablaInstalacion"></tbody>
              </table>
            </div>

            <div class="view-head" style="margin-top:var(--space-4);">
              <h2>Capacidad ocupada</h2>
              <p>Al llegar al 80% se muestra una advertencia y al 100% la instalación queda cerrada como destino de rutas.</p>
            </div>
            <form class="card-form" id="formOcupacion">
              <div class="field">
                <label for="ocupacion">Capacidad ocupada</label>
                <input type="number" id="ocupacion" step="0.01" min="0" required />
              </div>
              <button type="submit" class="btn btn--accent">Actualizar capacidad</button>
              <div class="form-success" id="ocupacionExito"></div>
            </form>
          </div>

          <!-- Vista: maquinaria (RF-INS-06) -->
          <div class="view" data-view="maquinaria">
            <div class="view-head">
              <h2>Maquinaria</h2>
              <p>Cantidad de unidades de cada tipo de maquinaria de tu instalación.</p>
            </div>
            <form class="card-form" id="formMaquinaria">
              <div class="data-table-wrap">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>Tipo de maquinaria</th>
                      <th>Cantidad</th>
                    </tr>
                  </thead>
                  <tbody id="tablaMaquinaria"></tbody>
                </table>
              </div>
              <button type="submit" class="btn btn--accent">Guardar maquinaria</button>
              <div class="form-success" id="maquinariaExito"></div>
            </form>
          </div>

          <!-- Vista: recepción de camiones (RF-INS-04, RF-RUT-02, RF-RUT-04) -->
          <div class="view" data-view="recepcion">
            <div class="view-head">
              <h2>Recepción de camiones</h2>
              <p>Identificá la ruta del camión recibido, registrá la nueva capacidad ocupada y finalizá la ruta.</p>
            </div>
            <div class="card-form">
              <div class="field">
                <label for="filtroMatricula">Filtrar por matrícula del camión</label>
                <input type="text" id="filtroMatricula" maxlength="8" placeholder="Ej: SBA1234" />
              </div>
            </div>
            <div class="form-success" id="recepcionExito"></div>
            <div class="incident-list" id="listaRecepcion"></div>
            <div class="empty-state" id="recepcionVacio">
              <p>No hay camiones en camino a tu instalación.</p>
            </div>

            <div class="view-head" style="margin-top:var(--space-4);">
              <h2>Rutas con destino a tu instalación</h2>
              <p>Rutas programadas y finalizadas.</p>
            </div>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Ruta</th>
                    <th>Tipo</th>
                    <th>Residuo</th>
                    <th>Camión</th>
                    <th>Cuadrilla</th>
                    <th>Inicio</th>
                    <th>Iniciada</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody id="tablaRutas"></tbody>
              </table>
            </div>
          </div>

          <!-- Vista: camiones (RF-CAM-02) -->
          <div class="view" data-view="camiones">
            <div class="view-head">
              <h2>Consulta de camiones</h2>
              <p>Buscá un camión por su matrícula.</p>
            </div>
            <form class="card-form" id="formCamion">
              <div class="field">
                <label for="buscarMatricula">Matrícula</label>
                <input type="text" id="buscarMatricula" maxlength="8" placeholder="Ej: SBA1234" required />
              </div>
              <button type="submit" class="btn btn--accent">Buscar</button>
            </form>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Matrícula</th>
                    <th>Estado</th>
                    <th>Tipo de carga</th>
                    <th>Capacidad de carga</th>
                    <th>Tripulación</th>
                    <th>Combustible</th>
                    <th>Marca y modelo</th>
                    <th>Año</th>
                    <th>Última ruta</th>
                  </tr>
                </thead>
                <tbody id="tablaCamiones">
                  <tr><td colspan="9">Buscá un camión para ver sus datos.</td></tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container footer__bottom" style="border-top:none; padding-top:0;">
      <span>© 2026 GRUM — Gestión de Residuos Urbanos de Montevideo.</span>
      <a href="../../inicio/vista/index.php">Contacto</a>
    </div>
  </footer>

  <script src="../controlador/operario.js"></script>
</body>

</html>
