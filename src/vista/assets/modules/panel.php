<?php
require_once __DIR__ . '/../../../controlador/scripts/sesion.php';
require_once __DIR__ . '/../../../controlador/scripts/database_connection.php';
require_once __DIR__ . '/../../../controlador/scripts/modelos/Usuario.php';

// ruta relativa desde la carpeta de la página hasta src/vista/: '../' en administrador/, '../../' en administrador/gestion/
$dirVista = realpath(__DIR__ . '/../..');
$dirPagina = dirname(realpath($_SERVER['SCRIPT_FILENAME']));
$raiz = str_repeat('../', substr_count(substr($dirPagina, strlen($dirVista)), '/'));

// el rol de sesión es 'vecino' (RF-USR-03): el rol de gestión real se comprueba en la base y tiene que ser el $perfil de la página
if (!sesionActiva('vecino')) {
  header("Location: {$raiz}inicio/signin.php");
  exit();
}
$usuarioPanel = Usuario::porId($bd, (int) $_SESSION['usr_id']);
if (!$usuarioPanel || $usuarioPanel['rolGestion'] !== $perfil) {
  header("Location: {$raiz}vecino/perfil.php");
  exit();
}
$esRaiz = $perfil === 'administrador' && Usuario::esRaiz($bd, $usuarioPanel['id_usuario']);

$configPanel = (require __DIR__ . '/menus.php')[$perfil];
$textoRol = $esRaiz ? 'Administrador raíz' : $configPanel['rol'];
$titulo = $configPanel['items'][$vista]['etiqueta'];

// el logo del panel lateral lleva a la primera página del menú del perfil, su dashboard
$inicioPanel = reset($configPanel['items']);
$nombreUsuario = htmlspecialchars($usuarioPanel['nombre']);
?>
<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $titulo ?> - GRUM</title>
  <meta name="description" content="Panel de gestión de GRUM." />
  <link rel="icon" type="image/png" href="<?= $raiz ?>assets/images/grum_logos/isotipo.png" />
  <link rel="stylesheet" href="<?= $raiz ?>assets/styles/global.css" />
  <link rel="stylesheet" href="<?= $raiz ?>assets/styles/dashboard.css" />
  <link rel="stylesheet" href="<?= $raiz ?>assets/styles/dashboard-panel.css" />
  <link rel="stylesheet" href="<?= $raiz ?>assets/styles/imagenes.css" />
</head>

<body class="panel-gestion" data-es-raiz="<?= $esRaiz ? '1' : '0' ?>">

  <!-- encabezado: colapsar el panel lateral (en celular, abrirlo) y cerrar sesión -->
  <header class="panel-encabezado">
    <button type="button" class="panel-encabezado__btn solo-escritorio" id="sidebarCollapseBtn"
      aria-label="Colapsar menú lateral" title="Colapsar menú lateral" aria-expanded="true">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="4" width="18" height="16" rx="2" />
        <path d="M9 4v16" />
      </svg>
    </button>
    <button type="button" class="panel-encabezado__btn solo-movil" id="sidebarMobileToggle"
      aria-label="Abrir menú lateral" aria-expanded="false">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M4 6h16M4 12h16M4 18h16" />
      </svg>
      Menú
    </button>
    <h1 class="panel-encabezado__titulo"><?= $titulo ?></h1>
    <a href="<?= $raiz ?>../controlador/vecino/logout.php" class="panel-encabezado__btn">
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
      <div class="dash__overlay" id="dashOverlay"></div>

      <div class="container dash__layout" id="dashLayout">

        <!-- panel lateral -->
        <aside class="dash__sidebar" id="dashSidebar">
          <div class="dash__user">
            <a href="<?= $raiz . $inicioPanel['ruta'] ?>" class="dash__logo"
              title="Ir a <?= $inicioPanel['etiqueta'] ?>">
              <img src="<?= $raiz ?>assets/images/grum_logos/isotipo.png"
                alt="GRUM, ir a <?= $inicioPanel['etiqueta'] ?>" />
            </a>
            <div class="dash__user-text">
              <div class="dash__user-name" title="<?= $nombreUsuario ?>"><?= $nombreUsuario ?></div>
              <div class="dash__user-meta"><?= $textoRol ?></div>
            </div>
          </div>

          <nav class="dash__nav" id="dashNav">
            <?php foreach ($configPanel['items'] as $clave => $item): ?>
              <a href="<?= $raiz . $item['ruta'] ?>" class="dash__nav-item<?= $clave === $vista ? ' is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                  stroke-width="1.6"><?= $item['icono'] ?></svg>
                <span class="dash__nav-label"><?= $item['etiqueta'] ?></span>
              </a>
            <?php endforeach; ?>
          </nav>

          <div class="dash__acciones">
            <a href="<?= $raiz ?>vecino/perfil.php" class="dash__nav-item">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M7 4 3 8l4 4" />
                <path d="M3 8h13" />
                <path d="m17 12 4 4-4 4" />
                <path d="M21 16H8" />
              </svg>
              <span class="dash__nav-label">Cambiar a vecino</span>
            </a>
          </div>
        </aside>

        <!-- se cargan antes del contenido para aplicar el modo oscuro y el menú colapsado sin parpadeo -->
        <script src="<?= $raiz ?>assets/scripts/panel.js"></script>
        <?php if (isset($configPanel['script'])): ?>
          <script src="<?= $raiz . $configPanel['script'] ?>"></script>
        <?php endif; ?>

        <div class="dash__panel">