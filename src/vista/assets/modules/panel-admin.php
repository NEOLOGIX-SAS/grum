<?php
require_once __DIR__ . '/../../../controlador/scripts/sesion.php';
require_once __DIR__ . '/../../../controlador/scripts/database_connection.php';
require_once __DIR__ . '/../../../controlador/scripts/modelos/Usuario.php';

// las páginas de gestion/ están un nivel más abajo que admin.php
$prefijo = $vista === 'dashboard' ? '' : '../';

// el rol de sesión es 'vecino' (RF-USR-03): el rol de administrador se comprueba en la base
if (!sesionActiva('vecino')) {
  header("Location: {$prefijo}../inicio/signin.php");
  exit();
}
$idSesion = (int) $_SESSION['usr_id'];
if (Usuario::rolGestion($bd, $idSesion) !== 'administrador') {
  header("Location: {$prefijo}../vecino/perfil.php");
  exit();
}
$esRaiz = Usuario::esRaiz($bd, $idSesion);

// marca el enlace de la página actual en el panel lateral
$activa = fn(string $v) => $v === $vista ? ' is-active' : '';
?>
<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de administración — GRUM</title>
  <meta name="description" content="Administrá usuarios, cuadrillas, camiones, rutas e incidencias de GRUM." />
  <link rel="icon" type="image/png" href="<?= $prefijo ?>../assets/images/grum_logos/imagotipo.png" />
  <link rel="stylesheet" href="<?= $prefijo ?>../assets/styles/global.css" />
  <link rel="stylesheet" href="<?= $prefijo ?>../assets/styles/dashboard.css" />
  <link rel="stylesheet" href="<?= $prefijo ?>../assets/styles/dashboard-panel.css" />
</head>

<body class="sin-encabezado" data-es-raiz="<?= $esRaiz ? '1' : '0' ?>">

  <main id="top">
    <section class="dash-hero">
      <div class="container">
        <div class="eyebrow">Panel de administración</div>
        <h1 class="dash-hero__title">Hola, <span id="greetName">Administrador</span></h1>
        <p class="dash-hero__lead">Desde acá gestionás usuarios, flota, rutas e incidencias de GRUM.</p>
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

        <!-- panel lateral -->
        <aside class="dash__sidebar" id="dashSidebar">
          <div class="dash__user">
            <span class="avatar" id="sidebarAvatar">AG</span>
            <div class="dash__user-text">
              <div class="dash__user-name" id="sidebarName">Administrador GRUM</div>
              <div class="dash__user-meta">Acceso total</div>
            </div>
            <button type="button" class="dash__collapse-btn" id="sidebarCollapseBtn" aria-label="Colapsar menú" aria-expanded="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m14 6-6 6 6 6" />
              </svg>
            </button>
          </div>

          <nav class="dash__nav" id="dashNav">
            <a href="<?= $prefijo ?>admin.php" class="dash__nav-item<?= $activa('dashboard') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="3" y="3" width="8" height="8" rx="1.5" />
                <rect x="13" y="3" width="8" height="5" rx="1.5" />
                <rect x="13" y="10" width="8" height="11" rx="1.5" />
                <rect x="3" y="13" width="8" height="8" rx="1.5" />
              </svg>
              <span class="dash__nav-label">Dashboard</span>
            </a>
            <a href="<?= $prefijo ?>gestion/usuarios.php" class="dash__nav-item<?= $activa('usuarios') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="9" cy="8" r="3.2" />
                <path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" />
                <circle cx="17.5" cy="8.5" r="2.3" />
                <path d="M15.8 15.4c1.9.3 3.5 1.7 4.4 4.2" />
              </svg>
              <span class="dash__nav-label">Usuarios</span>
              <span class="dash__nav-badge" id="usersBadge">0</span>
            </a>
            <a href="<?= $prefijo ?>gestion/contenedores.php" class="dash__nav-item<?= $activa('contenedores') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 7h16" />
                <path d="M9 7V4h6v3" />
                <path d="M6 7l1 13h10l1-13" />
              </svg>
              <span class="dash__nav-label">Contenedores</span>
            </a>
            <a href="<?= $prefijo ?>gestion/instalaciones.php" class="dash__nav-item<?= $activa('instalaciones') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 21h18" />
                <path d="M5 21V10l7-5 7 5v11" />
                <path d="M9 21v-6h6v6" />
              </svg>
              <span class="dash__nav-label">Instalaciones</span>
            </a>
            <a href="<?= $prefijo ?>gestion/flota.php" class="dash__nav-item<?= $activa('flota') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="2" y="8" width="12" height="8" rx="1.2" />
                <path d="M14 11h4l3 3v2h-7z" />
                <circle cx="7" cy="18" r="1.6" />
                <circle cx="17.5" cy="18" r="1.6" />
              </svg>
              <span class="dash__nav-label">Rutas y flota</span>
            </a>
            <a href="<?= $prefijo ?>gestion/incidencias.php" class="dash__nav-item<?= $activa('incidencias') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 3 2 21h20L12 3Z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span class="dash__nav-label">Incidencias</span>
              <span class="dash__nav-badge" id="navBadge">0</span>
            </a>
            <a href="<?= $prefijo ?>gestion/mapa.php" class="dash__nav-item<?= $activa('mapa') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z" />
                <circle cx="12" cy="9.5" r="2.5" />
              </svg>
              <span class="dash__nav-label">Mapa</span>
            </a>
          </nav>

          <div class="dash__acciones">
            <a href="<?= $prefijo ?>../vecino/perfil.php" class="dash__nav-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M7 4 3 8l4 4" />
                <path d="M3 8h13" />
                <path d="m17 12 4 4-4 4" />
                <path d="M21 16H8" />
              </svg>
              <span class="dash__nav-label">Cambiar a vecino</span>
            </a>
            <a href="<?= $prefijo ?>../../controlador/vecino/logout.php" class="dash__nav-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <path d="m16 17 5-5-5-5" />
                <path d="M21 12H9" />
              </svg>
              <span class="dash__nav-label">Cerrar sesión</span>
            </a>
          </div>
        </aside>

        <!-- se carga antes del contenido para aplicar el modo oscuro y el menú colapsado sin parpadeo -->
        <script src="<?= $prefijo ?>panel.js"></script>

        <div class="dash__panel">
