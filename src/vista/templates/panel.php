<?php
require_once __DIR__ . '/../../controlador/core/sesion.php';
require_once __DIR__ . '/../../controlador/core/conexion-bd.php';
require_once __DIR__ . '/../../controlador/modelos/Usuario.php';

require_once __DIR__ . '/raiz.php';

// el rol de gestión del usuario tiene que ser el $perfil de la página
$usuarioPanel = exigirRolPagina($bd, $perfil, $raiz);
$esRaiz = $perfil === 'administrador' && Usuario::esRaiz($bd, $usuarioPanel['id_usuario']);

$configuracionPanel = (require __DIR__ . '/menus.php')[$perfil];
$textoRol = $esRaiz ? 'Administrador raíz' : $configuracionPanel['rol'];
$titulo = $configuracionPanel['opciones'][$vista]['etiqueta'];
$descripcion = 'Panel de gestión de GRUM.';
// estilos del panel y, después, los propios que haya definido la página
$estilos = ['assets/styles/global.css', 'assets/styles/dashboard.css', 'assets/styles/dashboard-panel.css', ...($estilos ?? [])];

// el logo del panel lateral lleva a la primera página del menú del perfil, su dashboard
$inicioPanel = reset($configuracionPanel['opciones']);
$nombreUsuario = htmlspecialchars($usuarioPanel['nombre']);
?>
<!DOCTYPE html>
<html lang="es-UY">

<?php require __DIR__ . '/cabecera.php'; ?>

<body class="panel-gestion" data-es-raiz="<?= $esRaiz ? '1' : '0' ?>">

  <!-- encabezado: colapsar el panel lateral (en celular, abrirlo), modo oscuro y cerrar sesión -->
  <header class="panel-encabezado">
    <button type="button" class="panel-encabezado-btn solo-escritorio" id="sidebarCollapseBtn"
      aria-label="Colapsar menú lateral" title="Colapsar menú lateral" aria-expanded="true">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="4" width="18" height="16" rx="2" />
        <path d="M9 4v16" />
      </svg>
    </button>
    <button type="button" class="panel-encabezado-btn solo-movil" id="sidebarMobileToggle"
      aria-label="Abrir menú lateral" aria-expanded="false">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M4 6h16M4 12h16M4 18h16" />
      </svg>
      Menú
    </button>
    <h1 class="panel-encabezado-titulo"><?= $titulo ?></h1>
    <!-- muestra el modo actual: el sol en el claro y la luna en el oscuro -->
    <button type="button" class="panel-encabezado-btn" id="btnModoOscuro" aria-label="Modo oscuro" aria-pressed="false">
      <svg class="icono-sol" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
      </svg>
      <svg class="icono-luna" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
      </svg>
    </button>
    <a href="<?= $raiz ?>../controlador/inicio/api/logout.php" class="panel-encabezado-btn">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
        <path d="m16 17 5-5-5-5" />
        <path d="M21 12H9" />
      </svg>
      Cerrar sesión
    </a>
  </header>

  <main id="top">
    <section class="dash">
      <div class="dash-overlay" id="dashOverlay"></div>

      <div class="container dash-layout" id="dashLayout">

        <!-- panel lateral -->
        <aside class="dash-sidebar" id="dashSidebar">
          <div class="dash-user">
            <a href="<?= $raiz . $inicioPanel['ruta'] ?>" class="dash-logo"
              title="Ir a <?= $inicioPanel['etiqueta'] ?>">
              <img src="<?= $raiz ?>assets/images/grum_logos/isotipo.png"
                alt="GRUM, ir a <?= $inicioPanel['etiqueta'] ?>" />
            </a>
            <div class="dash-user-text">
              <div class="dash-user-name" title="<?= $nombreUsuario ?>"><?= $nombreUsuario ?></div>
              <div class="dash-user-meta"><?= $textoRol ?></div>
            </div>
          </div>

          <hr class="dash-separador" />

          <nav class="dash-nav" id="dashNav">
            <?php foreach ($configuracionPanel['opciones'] as $clave => $opcion): ?>
              <a href="<?= $raiz . $opcion['ruta'] ?>" class="dash-nav-item<?= $clave === $vista ? ' is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                  stroke-width="1.6"><?= $opcion['icono'] ?></svg>
                <span class="dash-nav-label"><?= $opcion['etiqueta'] ?></span>
              </a>
            <?php endforeach; ?>
          </nav>

          <hr class="dash-separador" />

          <div class="dash-acciones">
            <a href="<?= $raiz ?>vecino/perfil.php" class="dash-nav-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M7 4 3 8l4 4" />
                <path d="M3 8h13" />
                <path d="m17 12 4 4-4 4" />
                <path d="M21 16H8" />
              </svg>
              <span class="dash-nav-label">Cambiar a vecino</span>
            </a>
          </div>
        </aside>

        <!-- se cargan antes del contenido para aplicar el modo oscuro y el menú colapsado sin parpadeo -->
        <script src="<?= $raiz ?>assets/js/api.js"></script>
        <script src="<?= $raiz ?>assets/js/panel.js"></script>
        <?php if (isset($configuracionPanel['script'])): ?>
          <script src="<?= $raiz . $configuracionPanel['script'] ?>"></script>
        <?php endif; ?>

        <div class="dash-panel">