<?php
require_once __DIR__ . '/../../controlador/core/sesion.php';
require_once __DIR__ . '/../../controlador/core/conexion-bd.php';
require_once __DIR__ . '/../../controlador/modelos/Usuario.php';

require_once __DIR__ . '/raiz.php';

// opciones del menú lateral de cada perfil: la clave es la carpeta de sus páginas, la ruta va desde src/vista/ y el ícono es el interior de un svg 24x24; la primera es la de inicio
const OPCIONES_MENU = [
  'administrador' => [
    'dashboard' => [
      'etiqueta' => 'Dashboard',
      'ruta' => 'administrador/dashboard/index.php',
      'icono' => '<rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" />'
        . '<rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" />',
    ],
    'usuarios' => [
      'etiqueta' => 'Usuarios',
      'ruta' => 'administrador/usuarios/index.php',
      'icono' => '<circle cx="9" cy="8" r="3.2" /><path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" />'
        . '<circle cx="17.5" cy="8.5" r="2.3" /><path d="M15.8 15.4c1.9.3 3.5 1.7 4.4 4.2" />',
    ],
    'empleados' => [
      'etiqueta' => 'Empleados',
      'ruta' => 'administrador/empleados/index.php',
      'icono' => '<rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="11" r="2.5" />'
        . '<path d="M5.5 17c.8-1.8 2-2.6 3.5-2.6s2.7.8 3.5 2.6" /><path d="M15 10h3M15 14h3" />',
    ],
    'administradores' => [
      'etiqueta' => 'Administradores',
      'ruta' => 'administrador/administradores/index.php',
      'icono' => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z" /><path d="m9 12 2 2 4-4" />',
    ],
    'contenedores' => [
      'etiqueta' => 'Contenedores',
      'ruta' => 'administrador/contenedores/index.php',
      'icono' => '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
    ],
    'camiones' => [
      'etiqueta' => 'Camiones',
      'ruta' => 'administrador/camiones/index.php',
      'icono' => '<rect x="2" y="8" width="12" height="8" rx="1.2" /><path d="M14 11h4l3 3v2h-7z" />'
        . '<circle cx="7" cy="18" r="1.6" /><circle cx="17.5" cy="18" r="1.6" />',
    ],
    'instalaciones' => [
      'etiqueta' => 'Instalaciones',
      'ruta' => 'administrador/instalaciones/index.php',
      'icono' => '<path d="M3 21h18" /><path d="M5 21V10l7-5 7 5v11" /><path d="M9 21v-6h6v6" />',
    ],
    'rutas' => [
      'etiqueta' => 'Rutas',
      'ruta' => 'administrador/rutas/index.php',
      'icono' => '<circle cx="6" cy="19" r="2" /><circle cx="18" cy="5" r="2" />'
        . '<path d="M8 19h8.5a3.5 3.5 0 0 0 0-7h-9a3.5 3.5 0 0 1 0-7H16" />',
    ],
    'incidencias' => [
      'etiqueta' => 'Incidencias',
      'ruta' => 'administrador/incidencias/index.php',
      'icono' => '<path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" />',
    ],
    'mapa' => [
      'etiqueta' => 'Mapa',
      'ruta' => 'administrador/mapa/index.php',
      'icono' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" />',
    ],
    'reportes' => [
      'etiqueta' => 'Reportes',
      'ruta' => 'administrador/reportes/index.php',
      'icono' => '<path d="M3 21h18" /><path d="M7 17v-6M12 17V7M17 17v-3" />',
    ],
  ],
  'cuadrillero' => [
    'dashboard' => [
      'etiqueta' => 'Dashboard',
      'ruta' => 'cuadrillero/dashboard/index.php',
      'icono' => '<rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" />'
        . '<rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" />',
    ],
    'rutas' => [
      'etiqueta' => 'Rutas',
      'ruta' => 'cuadrillero/rutas/index.php',
      'icono' => '<circle cx="6" cy="19" r="2" /><circle cx="18" cy="5" r="2" />'
        . '<path d="M8 19h8.5a3.5 3.5 0 0 0 0-7h-9a3.5 3.5 0 0 1 0-7H16" />',
    ],
    'incidencias' => [
      'etiqueta' => 'Incidencias',
      'ruta' => 'cuadrillero/incidencias/index.php',
      'icono' => '<path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" />',
    ],
    'instalaciones' => [
      'etiqueta' => 'Instalaciones',
      'ruta' => 'cuadrillero/instalaciones/index.php',
      'icono' => '<path d="M3 21h18" /><path d="M5 21V10l7-5 7 5v11" /><path d="M9 21v-6h6v6" />',
    ],
  ],
  'operario' => [
    'dashboard' => [
      'etiqueta' => 'Dashboard',
      'ruta' => 'operario/dashboard/index.php',
      'icono' => '<rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" />'
        . '<rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" />',
    ],
    'rutas' => [
      'etiqueta' => 'Rutas',
      'ruta' => 'operario/rutas/index.php',
      'icono' => '<circle cx="6" cy="19" r="2" /><circle cx="18" cy="5" r="2" />'
        . '<path d="M8 19h8.5a3.5 3.5 0 0 0 0-7h-9a3.5 3.5 0 0 1 0-7H16" />',
    ],
    'instalacion' => [
      'etiqueta' => 'Mi instalación',
      'ruta' => 'operario/instalacion/index.php',
      'icono' => '<path d="M3 21h18" /><path d="M5 21V10l7-5 7 5v11" /><path d="M9 21v-6h6v6" />',
    ],
    'camiones' => [
      'etiqueta' => 'Camiones',
      'ruta' => 'operario/camiones/index.php',
      'icono' => '<rect x="2" y="8" width="12" height="8" rx="1.2" /><path d="M14 11h4l3 3v2h-7z" />'
        . '<circle cx="7" cy="18" r="1.6" /><circle cx="17.5" cy="18" r="1.6" />',
    ],
  ],
  'vecino' => [
    'incidencias' => [
      'etiqueta' => 'Mis incidencias',
      'ruta' => 'vecino/incidencias/index.php',
      'icono' => '<path d="M4 5h16M4 12h16M4 19h10" /><circle cx="20" cy="19" r="1.6" />',
    ],
    'reportar' => [
      'etiqueta' => 'Reportar incidencia',
      'ruta' => 'vecino/reportar/index.php',
      'icono' => '<path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" />',
    ],
    'perfil' => [
      'etiqueta' => 'Mi perfil',
      'ruta' => 'vecino/perfil/index.php',
      'icono' => '<circle cx="12" cy="8" r="4" /><path d="M4 20c1.6-3.6 5-5.5 8-5.5s6.4 1.9 8 5.5" />',
    ],
  ],
];

// el $perfil de la página tiene que ser el rol de gestión del usuario, salvo el vecino, que es el perfil de todos
$usuarioPanel = exigirRolPagina($bd, $perfil, $raiz);
$esRaiz = $perfil === 'administrador' && Usuario::esRaiz($bd, $usuarioPanel['id_usuario']);

$textoRol = $esRaiz ? 'Administrador raíz' : ucfirst($perfil);
// la página define $titulo; la opción activa del menú es la carpeta de la página, salvo que la página elija otra en $menuActivo
$menuActivo ??= basename(dirname($_SERVER['SCRIPT_FILENAME']));
$descripcion = 'Panel de gestión de GRUM.';
// estilos del panel, los del perfil y, después, los propios que haya definido la página
$estilos = ['assets/styles/global.css', 'assets/styles/encabezado.css', 'assets/styles/panel-control.css', "assets/styles/$perfil.css", 'assets/styles/pie.css', ...($estilos ?? [])];

// el logo del panel lateral lleva a la página de inicio del perfil
$inicioPanel = array_values(OPCIONES_MENU[$perfil])[0];
// RF-USR-06: desde un panel de gestión se cambia al vecino y desde el vecino, al panel de su rol de gestión, si ese panel ya tiene páginas
$perfilCambio = $perfil === 'vecino' ? $usuarioPanel['rolGestion'] : 'vecino';
$inicioCambio = isset(OPCIONES_MENU[$perfilCambio]) ? array_values(OPCIONES_MENU[$perfilCambio])[0] : null;
$nombreUsuario = htmlspecialchars($usuarioPanel['nombre']);
// el modo oscuro y el menú colapsado que panel.js guardó en cookies: la página sale ya con ellos, sin mostrar antes el estado por defecto ni animar el cambio
$modoOscuro = ($_COOKIE['darkMode'] ?? '') === 'true';
$menuColapsado = ($_COOKIE['sidebarCollapsed'] ?? '') === 'true';
// RF-USR-02: el empleado (cuadrillero u operario) cuyo carné vence dentro de 30 días lo ve en todas las páginas del panel, también en la primera al ingresar;
// quien ya no tiene el rol conserva su carné guardado, pero no recibe el aviso
$diasCarne = in_array($usuarioPanel['rolGestion'], ['cuadrillero', 'operario'], true) ? $usuarioPanel['diasCarne'] : null;
?>
<!DOCTYPE html>
<html lang="es-UY">

<?php require __DIR__ . '/cabecera.php'; ?>

<body class="panel-gestion<?= $modoOscuro ? ' dark-mode' : '' ?><?= $menuColapsado ? ' sidebar-collapsed' : '' ?>" data-es-raiz="<?= $esRaiz ? '1' : '0' ?>">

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
    <a href="<?= $raiz ?>../controlador/inicio/api/logout.php" class="panel-encabezado-btn" title="Cerrar sesión">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
        <path d="m16 17 5-5-5-5" />
        <path d="M21 12H9" />
      </svg>
    </a>
  </header>

  <main id="top">
    <section class="dash">
      <div class="dash-overlay" id="dashOverlay"></div>

      <div class="container dash-layout<?= $menuColapsado ? ' is-sidebar-collapsed' : '' ?>" id="dashLayout">

        <!-- panel lateral -->
        <aside class="dash-sidebar<?= $menuColapsado ? ' is-collapsed' : '' ?>" id="dashSidebar">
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
            <?php foreach (OPCIONES_MENU[$perfil] as $clave => $opcion): ?>
              <a href="<?= $raiz . $opcion['ruta'] ?>" class="dash-nav-item<?= $clave === $menuActivo ? ' is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                  stroke-width="1.6"><?= $opcion['icono'] ?></svg>
                <span class="dash-nav-label"><?= $opcion['etiqueta'] ?></span>
              </a>
            <?php endforeach; ?>
          </nav>

          <?php if ($inicioCambio): ?>
            <hr class="dash-separador" />

            <div class="dash-acciones">
              <a href="<?= $raiz . $inicioCambio['ruta'] ?>" class="dash-nav-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                  <path d="M7 4 3 8l4 4" />
                  <path d="M3 8h13" />
                  <path d="m17 12 4 4-4 4" />
                  <path d="M21 16H8" />
                </svg>
                <span class="dash-nav-label">Cambiar a <?= $perfilCambio ?></span>
              </a>
            </div>
          <?php endif; ?>
        </aside>

        <!-- se cargan antes del contenido para aplicar el modo oscuro y el menú colapsado sin parpadeo -->
        <script src="<?= $raiz ?>assets/js/api.js"></script>
        <script src="<?= $raiz ?>assets/js/panel.js"></script>
        <?php if ($perfil === 'administrador'): ?>
          <script src="<?= $raiz ?>administrador/panel-admin.js"></script>
        <?php elseif ($perfil === 'cuadrillero'): ?>
          <script src="<?= $raiz ?>cuadrillero/panel-cuadrillero.js"></script>
        <?php endif; ?>

        <div class="dash-panel">
          <?php if ($diasCarne !== null): ?>
            <!-- RF-USR-04: vencido, el carné suspende la cuenta hasta que un administrador lo actualice -->
            <p class="aviso-advertencia" role="status">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 3 2 21h20L12 3Z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span>
                Tu carné de salud vence <?= match ($diasCarne) { 0 => 'hoy', 1 => 'mañana', default => "en $diasCarne días" } ?> (el <?= $usuarioPanel['vencimientoCarne'] ?>).
                Renovalo y pedile a un administrador que actualice la fecha: cuando vence, tu cuenta queda suspendida hasta que lo haga.
              </span>
            </p>
          <?php endif; ?>