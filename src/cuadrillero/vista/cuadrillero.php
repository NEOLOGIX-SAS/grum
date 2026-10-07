<?php
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/modelos/Usuario.php';

// el rol de sesión es 'vecino' (RF-USR-03): el rol de cuadrillero se comprueba en la base
if (!sesionActiva('vecino')) {
  header('Location: ../../inicio/vista/signin.php');
  exit();
}
if (Usuario::rolGestion($bd, (int) $_SESSION['usr_id']) !== 'cuadrillero') {
  header('Location: ../../vecinos/vista/perfil.php');
  exit();
}
?>
<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de cuadrillero — GRUM</title>
  <meta name="description" content="Rutas de recolección, incidencias asignadas y recogida de contenedores de la cuadrilla." />
  <link rel="icon" type="image/png" href="../../assets/images/grum_logos/imagotipo.png" />
  <link rel="stylesheet" href="../../assets/styles/global.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard-panel.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
            <span class="avatar avatar--sm" id="headerAvatar">CU</span>
            <span class="account-menu__name" id="headerName">Cuadrillero</span>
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
        <div class="eyebrow">Panel de cuadrillero</div>
        <h1 class="dash-hero__title">Hola, <span id="greetName">Cuadrillero</span></h1>
        <p class="dash-hero__lead">Consultá tus rutas, iniciá el recorrido como coordinador, resolvé incidencias y registrá la recogida de contenedores.</p>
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
            <span class="avatar" id="sidebarAvatar">CU</span>
            <div class="dash__user-text">
              <div class="dash__user-name" id="sidebarName">Cuadrillero</div>
              <div class="dash__user-meta">Cuadrillero</div>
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
            <button type="button" class="dash__nav-item" data-view="rutas">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 17l6-6 4 4 8-8" />
                <path d="M17 7h4v4" />
              </svg>
              <span class="dash__nav-label">Mis rutas</span>
              <span class="dash__nav-badge" id="rutasBadge">0</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="incidencias">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 3 2 21h20L12 3Z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span class="dash__nav-label">Incidencias asignadas</span>
              <span class="dash__nav-badge" id="incidenciasBadge">0</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="recogida">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 7h16" />
                <path d="M9 7V4h6v3" />
                <path d="M6 7l1 13h10l1-13" />
              </svg>
              <span class="dash__nav-label">Recogida de contenedores</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="instalaciones">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 21h18" />
                <path d="M5 21V10l7-5 7 5v11" />
                <path d="M9 21v-6h6v6" />
              </svg>
              <span class="dash__nav-label">Instalaciones</span>
            </button>
          </nav>
        </aside>

        <div class="dash__panel">

          <!-- Vista: resumen -->
          <div class="view is-active" data-view="dashboard">
            <div class="view-head">
              <h2>Estado de trabajo</h2>
              <p>Tus rutas e incidencias asignadas.</p>
            </div>
            <div class="stats-grid" id="statsGrid"></div>
            <div id="avisosResumen"></div>

            <div class="view-head">
              <h2>Próximas rutas</h2>
              <p>Rutas en curso y programadas en las que participás.</p>
            </div>
            <div class="incident-list" id="rutasPreview"></div>
          </div>

          <!-- Vista: rutas (RF-RUT-02, RF-RUT-03, RF-RUT-04, RF-MAP-04) -->
          <div class="view" data-view="rutas">
            <div class="view-head">
              <h2>Mis rutas</h2>
              <p>El coordinador de la cuadrilla puede iniciar la ruta desde 10 minutos antes de su hora de inicio, o después.</p>
            </div>
            <div class="incident-list" id="listaRutas"></div>
            <div class="empty-state" id="rutasVacio">
              <p>No tenés rutas asignadas.</p>
            </div>

            <div class="view-head" style="margin-top:var(--space-4);">
              <h2 id="mapaTitulo">Recorrido</h2>
              <p id="mapaResumen">Elegí "Ver en el mapa" en una ruta para ver sus contenedores en orden de visita y la instalación de destino.</p>
            </div>
            <p class="mapa-aviso" id="mapaAviso" hidden></p>
            <div class="mapa" id="mapaRuta" hidden></div>
          </div>

          <!-- Vista: incidencias (RF-INC-02, RF-INC-04) -->
          <div class="view" data-view="incidencias">
            <div class="view-head">
              <h2>Incidencias asignadas</h2>
              <p>Cuando la ruta de resolución esté en curso, podés marcar la incidencia como resuelta.</p>
            </div>
            <div class="incident-list" id="listaIncidencias"></div>
            <div class="empty-state" id="incidenciasVacio">
              <p>No tenés incidencias asignadas.</p>
            </div>
          </div>

          <!-- Vista: recogida de contenedores (RF-CON-02) -->
          <div class="view" data-view="recogida">
            <div class="view-head">
              <h2>Recogida de contenedores</h2>
              <p>Registrá la fecha y hora de recogida de los contenedores de tus rutas en curso.</p>
            </div>
            <div class="form-success" id="recogidaExito"></div>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Ruta</th>
                    <th>Orden</th>
                    <th>Contenedor</th>
                    <th>Ubicación</th>
                    <th>Última recogida</th>
                    <th>Fecha de recogida</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="tablaRecogida"></tbody>
              </table>
            </div>
          </div>

          <!-- Vista: instalaciones (RF-INS-02) -->
          <div class="view" data-view="instalaciones">
            <div class="view-head">
              <h2>Instalaciones</h2>
              <p>Ubicación, residuos que reciben y capacidad de los vertederos y centros de acopio.</p>
            </div>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Instalación</th>
                    <th>Ubicación</th>
                    <th>Residuos</th>
                    <th>Capacidad total</th>
                    <th>Capacidad ocupada</th>
                    <th>Tolerancia</th>
                  </tr>
                </thead>
                <tbody id="tablaInstalaciones"></tbody>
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

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="../controlador/cuadrillero.js"></script>
  <script src="../controlador/mapa.js"></script>
</body>

</html>
