<?php
require_once __DIR__ . '/../../scripts/sesion.php';
require_once __DIR__ . '/../../scripts/database_connection.php';
require_once __DIR__ . '/../../scripts/modelos/Usuario.php';

// el rol de sesión es 'vecino' (RF-USR-03): el rol de administrador se comprueba en la base
if (!sesionActiva('vecino')) {
  header('Location: ../../inicio/vista/signin.php');
  exit();
}
$idSesion = (int) $_SESSION['usr_id'];
if (Usuario::rolGestion($bd, $idSesion) !== 'administrador') {
  header('Location: ../../vecinos/vista/perfil.php');
  exit();
}
$esRaiz = Usuario::esRaiz($bd, $idSesion);
?>
<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de administración — GRUM</title>
  <meta name="description" content="Administrá usuarios, cuadrillas, camiones, rutas e incidencias de GRUM." />
  <link rel="icon" type="image/png" href="../../assets/images/grum_logos/imagotipo.png" />
  <link rel="stylesheet" href="../../assets/styles/global.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard-panel.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>

<body data-es-raiz="<?= $esRaiz ? '1' : '0' ?>">

  <!-- ===================== HEADER ===================== -->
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
            <span class="avatar avatar--sm" id="headerAvatar">Ad</span>
            <span class="account-menu__name" id="headerName">Administrador GRUM</span>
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

        <!--SIDEBAR-->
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
            <button type="button" class="dash__nav-item is-active" data-view="dashboard">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="3" y="3" width="8" height="8" rx="1.5" />
                <rect x="13" y="3" width="8" height="5" rx="1.5" />
                <rect x="13" y="10" width="8" height="11" rx="1.5" />
                <rect x="3" y="13" width="8" height="8" rx="1.5" />
              </svg>
              <span class="dash__nav-label">Dashboard</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="usuarios">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="9" cy="8" r="3.2" />
                <path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" />
                <circle cx="17.5" cy="8.5" r="2.3" />
                <path d="M15.8 15.4c1.9.3 3.5 1.7 4.4 4.2" />
              </svg>
              <span class="dash__nav-label">Usuarios</span>
              <span class="dash__nav-badge" id="usersBadge">0</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="contenedores">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 7h16" />
                <path d="M9 7V4h6v3" />
                <path d="M6 7l1 13h10l1-13" />
              </svg>
              <span class="dash__nav-label">Contenedores</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="instalaciones">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 21h18" />
                <path d="M5 21V10l7-5 7 5v11" />
                <path d="M9 21v-6h6v6" />
              </svg>
              <span class="dash__nav-label">Instalaciones</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="flota">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="2" y="8" width="12" height="8" rx="1.2" />
                <path d="M14 11h4l3 3v2h-7z" />
                <circle cx="7" cy="18" r="1.6" />
                <circle cx="17.5" cy="18" r="1.6" />
              </svg>
              <span class="dash__nav-label">Rutas y flota</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="incidencias">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 3 2 21h20L12 3Z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span class="dash__nav-label">Incidencias</span>
              <span class="dash__nav-badge" id="navBadge">0</span>
            </button>
            <button type="button" class="dash__nav-item" data-view="mapa">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z" />
                <circle cx="12" cy="9.5" r="2.5" />
              </svg>
              <span class="dash__nav-label">Mapa</span>
            </button>
          </nav>
        </aside>

        <!-- ===================== PANEL ===================== -->
        <div class="dash__panel">

          <!-- ---------- VISTA: DASHBOARD ---------- -->
          <div class="view is-active" data-view="dashboard">
            <div class="view-head">
              <h2>Resumen general</h2>
              <p>Estado actual del servicio en toda la ciudad.</p>
            </div>

            <div class="stats-grid" id="statsGrid"></div>

            <div class="view-head">
              <h2>Últimas incidencias</h2>
              <p>Los reportes más recientes de los vecinos.</p>
            </div>
            <div class="incident-list" id="dashboardIncidentPreview"></div>
          </div>

          <!-- ---------- VISTA: USUARIOS ---------- -->
          <div class="view" data-view="usuarios">
            <div class="view-head">
              <h2>Usuarios y empleados</h2>
              <p>Buscá usuarios, dales de alta como empleados y gestioná sus roles.</p>
            </div>

            <form class="card-form" id="formBuscar">
              <div class="field">
                <label for="buscarTexto">Buscar por ID, nombre o email</label>
                <input type="text" id="buscarTexto" minlength="2" placeholder="Ej: 5, Lucía o lucia@correo.uy" required />
              </div>
              <button type="submit" class="btn btn--accent">Buscar</button>
            </form>

            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Estado</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="tablaBusqueda">
                  <tr><td colspan="5">Buscá un usuario para ver sus datos.</td></tr>
                </tbody>
              </table>
            </div>

            <div class="view-head">
              <h2>Alta de empleado</h2>
              <p>Sin ID de usuario se crea una cuenta nueva con contraseña generada. Con ID se asigna el rol a una cuenta existente.</p>
            </div>

            <form class="card-form" id="formEmpleado">
              <div class="form-row">
                <div class="field">
                  <label for="empId">ID de usuario existente (opcional)</label>
                  <input type="number" id="empId" min="1" placeholder="Vacío = cuenta nueva" />
                </div>
                <div class="field">
                  <label for="empRol">Rol</label>
                  <select id="empRol">
                    <option value="Cuadrillero">Cuadrillero</option>
                    <option value="Operario">Operario</option>
                    <?php if ($esRaiz): ?>
                    <option value="Administrador">Administrador (solo cuenta existente)</option>
                    <?php endif; ?>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="empNombre">Nombre</label>
                  <input type="text" id="empNombre" maxlength="100" />
                </div>
                <div class="field">
                  <label for="empEmail">Email</label>
                  <input type="email" id="empEmail" maxlength="254" />
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="empCi">CI</label>
                  <input type="text" id="empCi" inputmode="numeric" maxlength="11" placeholder="Ej: 4.567.890-5" />
                </div>
                <div class="field">
                  <label for="empCarne">Vencimiento del carné de salud</label>
                  <input type="date" id="empCarne" />
                </div>
              </div>
              <div class="field" id="campoInstalacion" hidden>
                <label for="empInstalacion">Instalación</label>
                <select id="empInstalacion"></select>
              </div>
              <button type="submit" class="btn btn--accent">Dar de alta</button>
              <div class="form-success" id="empExito"></div>
            </form>

            <div class="view-head">
              <h2>Empleados actuales</h2>
              <p>Usuarios con un rol de gestión activo.</p>
            </div>

            <div class="subtabs" id="rolSubtabs">
              <button type="button" class="subtab is-active" data-rol="cuadrillero">Cuadrilleros</button>
              <button type="button" class="subtab" data-rol="operario">Operarios</button>
              <button type="button" class="subtab" data-rol="administrador">Administradores</button>
            </div>

            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>CI</th>
                    <th>Carné vence</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="tablaEmpleados"></tbody>
              </table>
            </div>
          </div>

          <!-- Vista: contenedores (RF-CON-01) -->
          <div class="view" data-view="contenedores">
            <div class="view-head">
              <h2>Alta de contenedor</h2>
              <p>Registrá un contenedor nuevo con su ubicación y estado.</p>
            </div>

            <form class="card-form" id="formContenedor">
              <div class="form-row">
                <div class="field">
                  <label for="contTipo">Tipo de residuo</label>
                  <select id="contTipo" required>
                    <option value="Orgánico">Orgánico</option>
                    <option value="Reciclable">Reciclable</option>
                    <option value="Mezclado">Mezclado</option>
                  </select>
                </div>
                <div class="field">
                  <label for="contEstado">Estado operativo</label>
                  <select id="contEstado" required>
                    <option value="Funcional">Funcional</option>
                    <option value="Mantenimiento">Mantenimiento</option>
                    <option value="Deshabilitado">Deshabilitado</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="contLatitud">Latitud</label>
                  <input type="number" id="contLatitud" step="any" min="-90" max="90" placeholder="Ej: -34.9011" required />
                </div>
                <div class="field">
                  <label for="contLongitud">Longitud</label>
                  <input type="number" id="contLongitud" step="any" min="-180" max="180" placeholder="Ej: -56.1645" required />
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="contCapacidad">Capacidad total</label>
                  <input type="number" id="contCapacidad" step="0.01" min="0.01" required />
                </div>
                <div class="field">
                  <label for="contRepuesto">
                    <input type="checkbox" id="contRepuesto" />
                    Es contenedor de repuesto
                  </label>
                </div>
              </div>
              <button type="submit" class="btn btn--accent">Dar de alta contenedor</button>
              <div class="form-success" id="contExito"></div>
            </form>

            <div class="view-head">
              <h2>Contenedores</h2>
              <p>Buscá por ID, tipo de residuo o estado operativo. Dejá los filtros vacíos para ver todos.</p>
            </div>

            <form class="card-form" id="formFiltroContenedor">
              <div class="form-row">
                <div class="field">
                  <label for="filtroContId">ID</label>
                  <input type="number" id="filtroContId" min="1" />
                </div>
                <div class="field">
                  <label for="filtroContTipo">Tipo de residuo</label>
                  <select id="filtroContTipo">
                    <option value="">Todos</option>
                    <option value="Orgánico">Orgánico</option>
                    <option value="Reciclable">Reciclable</option>
                    <option value="Mezclado">Mezclado</option>
                  </select>
                </div>
                <div class="field">
                  <label for="filtroContEstado">Estado operativo</label>
                  <select id="filtroContEstado">
                    <option value="">Todos</option>
                    <option value="Funcional">Funcional</option>
                    <option value="Mantenimiento">Mantenimiento</option>
                    <option value="Deshabilitado">Deshabilitado</option>
                  </select>
                </div>
              </div>
              <button type="submit" class="btn btn--accent">Buscar</button>
            </form>

            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Tipo</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                    <th>Capacidad</th>
                    <th>Uso</th>
                    <th>Alta</th>
                    <th>Última recogida</th>
                  </tr>
                </thead>
                <tbody id="tablaContenedores"></tbody>
              </table>
            </div>
          </div>

          <!-- Vista: instalaciones (RF-INS-01, RF-INS-02) -->
          <div class="view" data-view="instalaciones">
            <div class="view-head">
              <h2>Alta de instalación</h2>
              <p>Registrá un vertedero o centro de acopio. Arranca con 0 unidades de cada tipo de maquinaria.</p>
            </div>

            <form class="card-form" id="formInstalacion">
              <div class="form-row">
                <div class="field">
                  <label for="insTipo">Tipo de instalación</label>
                  <select id="insTipo" required>
                    <option value="Vertedero">Vertedero</option>
                    <option value="Centro de acopio">Centro de acopio</option>
                  </select>
                </div>
                <div class="field">
                  <label for="insNombre">Nombre</label>
                  <input type="text" id="insNombre" maxlength="100" required />
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="insLatitud">Latitud</label>
                  <input type="number" id="insLatitud" step="any" min="-90" max="90" placeholder="Ej: -34.8127" required />
                </div>
                <div class="field">
                  <label for="insLongitud">Longitud</label>
                  <input type="number" id="insLongitud" step="any" min="-180" max="180" placeholder="Ej: -56.2305" required />
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="insCapTotal">Capacidad total</label>
                  <input type="number" id="insCapTotal" step="0.01" min="0.01" required />
                </div>
                <div class="field">
                  <label for="insCapOcupada">Capacidad ocupada</label>
                  <input type="number" id="insCapOcupada" step="0.01" min="0" value="0" required />
                </div>
                <div class="field">
                  <label for="insTolerancia">Tolerancia de capacidad</label>
                  <input type="number" id="insTolerancia" step="0.01" min="0" required />
                </div>
              </div>
              <div class="field">
                <label>Tipos de residuo que acepta</label>
                <label><input type="checkbox" name="insResiduo" value="Orgánico" /> Orgánico</label>
                <label><input type="checkbox" name="insResiduo" value="Reciclable" /> Reciclable</label>
                <label><input type="checkbox" name="insResiduo" value="Mezclado" /> Mezclado</label>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="insRazon">Razón social (opcional)</label>
                  <input type="text" id="insRazon" maxlength="150" />
                </div>
                <div class="field">
                  <label for="insRut">RUT (opcional)</label>
                  <input type="text" id="insRut" inputmode="numeric" maxlength="15" placeholder="12 dígitos" />
                </div>
              </div>
              <button type="submit" class="btn btn--accent">Dar de alta instalación</button>
              <div class="form-success" id="insExito"></div>
            </form>

            <div class="view-head">
              <h2>Instalaciones</h2>
              <p>Filtrá por ID, nombre, tipo, estado o tipo de residuo. Dejá los filtros vacíos para ver todas.</p>
            </div>

            <form class="card-form" id="formFiltroInstalacion">
              <div class="form-row">
                <div class="field">
                  <label for="filtroInsId">ID</label>
                  <input type="number" id="filtroInsId" min="1" />
                </div>
                <div class="field">
                  <label for="filtroInsNombre">Nombre</label>
                  <input type="text" id="filtroInsNombre" />
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="filtroInsTipo">Tipo</label>
                  <select id="filtroInsTipo">
                    <option value="">Todos</option>
                    <option value="Vertedero">Vertedero</option>
                    <option value="Centro de acopio">Centro de acopio</option>
                  </select>
                </div>
                <div class="field">
                  <label for="filtroInsEstado">Estado operativo</label>
                  <select id="filtroInsEstado">
                    <option value="">Todos</option>
                    <option value="Activa">Activa</option>
                    <option value="Cerrado por capacidad">Cerrado por capacidad</option>
                    <option value="Fuera de servicio">Fuera de servicio</option>
                  </select>
                </div>
                <div class="field">
                  <label for="filtroInsResiduo">Tipo de residuo</label>
                  <select id="filtroInsResiduo">
                    <option value="">Todos</option>
                    <option value="Orgánico">Orgánico</option>
                    <option value="Reciclable">Reciclable</option>
                    <option value="Mezclado">Mezclado</option>
                  </select>
                </div>
              </div>
              <button type="submit" class="btn btn--accent">Buscar</button>
            </form>

            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th>Estado</th>
                    <th>Ubicación</th>
                    <th>Ocupación</th>
                    <th>Tolerancia</th>
                    <th>Residuos</th>
                    <th>Maquinaria</th>
                    <th>RUT</th>
                  </tr>
                </thead>
                <tbody id="tablaInstalaciones"></tbody>
              </table>
            </div>
          </div>

          <!-- ---------- VISTA: RUTAS Y FLOTA ---------- -->
          <div class="view" data-view="flota">
            <div class="view-head">
              <h2>Rutas y flota</h2>
              <p>Alta y baja de cuadrillas, camiones y rutas de recolección.</p>
            </div>

            <div class="subtabs" id="fleetSubtabs">
              <button type="button" class="subtab is-active" data-subview="cuadrillas">Cuadrillas</button>
              <button type="button" class="subtab" data-subview="camiones">Camiones</button>
              <button type="button" class="subtab" data-subview="rutas">Rutas</button>
            </div>

            <!-- Cuadrillas -->
            <div class="subview is-active" data-subview="cuadrillas">
              <form class="card-form" id="crewForm">
                <div class="form-row">
                  <div class="field">
                    <label for="c-name">Nombre de la cuadrilla</label>
                    <input type="text" id="c-name" name="name" placeholder="Ej: Cuadrilla Centro 1" required />
                  </div>
                  <div class="field">
                    <label for="c-members">Cantidad de integrantes</label>
                    <input type="number" id="c-members" name="members" min="1" value="3" required />
                  </div>
                </div>
                <button type="submit" class="btn btn--accent">Dar de alta cuadrilla</button>
                <div class="form-success" id="crewSuccess">✓ Cuadrilla dada de alta.</div>
              </form>
              <div class="entity-list" id="crewList"></div>
            </div>

            <!-- Camiones -->
            <div class="subview" data-subview="camiones">
              <form class="card-form" id="truckForm">
                <div class="form-row">
                  <div class="field">
                    <label for="t-plate">Matrícula</label>
                    <input type="text" id="t-plate" placeholder="Ej: SBA1234" maxlength="8" required />
                  </div>
                  <div class="field">
                    <label for="t-tipo">Tipo de carga</label>
                    <select id="t-tipo" required>
                      <option value="Lateral">Lateral</option>
                      <option value="Trasera">Trasera</option>
                      <option value="Frontal">Frontal</option>
                    </select>
                  </div>
                </div>
                <div class="form-row">
                  <div class="field">
                    <label for="t-capacity">Capacidad de carga</label>
                    <input type="number" id="t-capacity" step="0.01" min="0.01" required />
                  </div>
                  <div class="field">
                    <label for="t-tripulacion">Capacidad de tripulación</label>
                    <input type="number" id="t-tripulacion" min="1" max="255" required />
                  </div>
                </div>
                <div class="form-row">
                  <div class="field">
                    <label for="t-marca">Marca (opcional)</label>
                    <input type="text" id="t-marca" maxlength="50" />
                  </div>
                  <div class="field">
                    <label for="t-modelo">Modelo (opcional)</label>
                    <input type="text" id="t-modelo" maxlength="50" />
                  </div>
                </div>
                <div class="form-row">
                  <div class="field">
                    <label for="t-anio">Año (opcional)</label>
                    <input type="number" id="t-anio" min="1" />
                  </div>
                  <div class="field">
                    <label for="t-combustible">Capacidad de combustible (opcional)</label>
                    <input type="number" id="t-combustible" step="0.01" min="0.01" />
                  </div>
                </div>
                <button type="submit" class="btn btn--accent">Dar de alta camión</button>
                <div class="form-success" id="truckSuccess"></div>
              </form>
              <div class="entity-list" id="truckList"></div>
            </div>

            <!-- Rutas -->
            <div class="subview" data-subview="rutas">
              <form class="card-form" id="routeForm">
                <div class="form-row">
                  <div class="field">
                    <label for="r-name">Nombre de la ruta</label>
                    <input type="text" id="r-name" name="name" placeholder="Ej: Ruta Pocitos Norte" required />
                  </div>
                  <div class="field">
                    <label for="r-barrio">Barrio</label>
                    <select id="r-barrio" name="barrio">
                      <option>Ciudad Vieja</option>
                      <option>Centro</option>
                      <option>Cordón</option>
                      <option selected>Pocitos</option>
                      <option>Punta Carretas</option>
                      <option>Parque Rodó</option>
                      <option>Tres Cruces</option>
                      <option>Malvín</option>
                      <option>Buceo</option>
                      <option>Carrasco</option>
                      <option>Unión</option>
                      <option>Cerro</option>
                    </select>
                  </div>
                </div>
                <div class="form-row">
                  <div class="field">
                    <label for="r-crew">Cuadrilla asignada</label>
                    <select id="r-crew" name="crew"></select>
                  </div>
                  <div class="field">
                    <label for="r-truck">Camión asignado</label>
                    <select id="r-truck" name="truck"></select>
                  </div>
                </div>
                <div class="field">
                  <label for="r-days">Días de recolección</label>
                  <input type="text" id="r-days" name="days" placeholder="Ej: Lunes, Miércoles, Viernes" required />
                </div>
                <button type="submit" class="btn btn--accent">Crear ruta</button>
                <p style="font-size:0.82rem; color:var(--moss); margin-top:0.5rem;">
                  Necesitás al menos una cuadrilla y un camión activos para crear una ruta.
                </p>
                <div class="form-success" id="routeSuccess">✓ Ruta creada correctamente.</div>
              </form>
              <div class="entity-list" id="routeList"></div>
            </div>
          </div>

          <!-- ---------- VISTA: INCIDENCIAS ---------- -->
          <div class="view" data-view="incidencias">
            <div class="view-head">
              <h2>Incidencias</h2>
              <p>Todos los reportes enviados por los vecinos. Podés cancelar los que estén abiertos o en curso.</p>
            </div>

            <div class="card-form">
              <div class="field">
                <label for="ordenIncidencias">Ordenar por</label>
                <select id="ordenIncidencias">
                  <option value="id">ID</option>
                  <option value="motivo">Motivo</option>
                  <option value="estado">Estado</option>
                  <option value="creacion">Fecha de creación</option>
                  <option value="resolucion">Fecha de resolución</option>
                </select>
              </div>
            </div>

            <div class="incident-list" id="incidentList"></div>
            <div class="empty-state" id="incidentEmpty">
              <p>No hay incidencias reportadas.</p>
            </div>
          </div>

          <!-- vista: mapa -->
          <div class="view" data-view="mapa">
            <div class="view-head">
              <h2>Mapa de Montevideo</h2>
              <p>Contenedores, incidencias abiertas, instalaciones y rutas. Hacé clic en un marcador para ver su detalle.</p>
            </div>

            <form class="card-form mapa-ruta" id="formRuta">
              <h3>Nueva ruta de recolección</h3>
              <div class="form-row">
                <div class="field">
                  <label for="rutaInstalacion">Instalación de partida y destino</label>
                  <select id="rutaInstalacion" required></select>
                </div>
                <div class="field">
                  <label for="rutaResiduo">Tipo de residuo</label>
                  <select id="rutaResiduo" required>
                    <option value="Orgánico">Orgánico</option>
                    <option value="Reciclable">Reciclable</option>
                    <option value="Mezclado">Mezclado</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="rutaCamion">Camión</label>
                  <select id="rutaCamion" required></select>
                </div>
                <div class="field">
                  <label for="rutaInicio">Fecha y hora de inicio</label>
                  <input type="datetime-local" id="rutaInicio" required />
                </div>
              </div>
              <div class="field">
                <span>Frecuencia (opcional)</span>
                <div class="mapa-capas" id="rutaDias">
                  <label><input type="checkbox" value="Lunes" /> Lunes</label>
                  <label><input type="checkbox" value="Martes" /> Martes</label>
                  <label><input type="checkbox" value="Miércoles" /> Miércoles</label>
                  <label><input type="checkbox" value="Jueves" /> Jueves</label>
                  <label><input type="checkbox" value="Viernes" /> Viernes</label>
                  <label><input type="checkbox" value="Sábado" /> Sábado</label>
                  <label><input type="checkbox" value="Domingo" /> Domingo</label>
                </div>
              </div>
              <label class="mapa-ruta__modo"><input type="checkbox" id="rutaModo" checked /> Modo selección: el clic en un contenedor lo agrega o lo quita de la ruta</label>
              <p class="mapa-ruta__ayuda" id="rutaSeleccion">Activá el modo selección y hacé clic en los contenedores del mapa para agregarlos o quitarlos de la ruta.</p>
              <div class="mapa-ruta__acciones">
                <button type="button" class="btn btn--ghost" id="rutaTodos">Seleccionar todos los del tipo</button>
                <button type="button" class="btn btn--ghost" id="rutaLimpiar">Limpiar selección</button>
                <button type="submit" class="btn btn--accent" id="rutaGuardar" disabled>Guardar ruta</button>
              </div>
              <p class="mapa-ruta__resumen" id="rutaResumen" hidden></p>
              <div class="form-success" id="rutaExito"></div>
            </form>

            <div class="mapa-capas" id="mapaCapas">
              <label><input type="checkbox" value="contenedores" checked /> Contenedores</label>
              <label><input type="checkbox" value="incidencias" checked /> Incidencias abiertas</label>
              <label><input type="checkbox" value="instalaciones" checked /> Instalaciones</label>
              <label><input type="checkbox" value="rutas" checked /> Rutas</label>
            </div>
            <p class="mapa-aviso" id="mapaAviso" hidden></p>
            <div class="mapa" id="mapaAdmin"></div>
            <div class="mapa-leyenda" id="mapaLeyenda"></div>
            <div class="mapa-leyenda" id="mapaRutas"></div>
          </div>

        </div>
      </div>
    </section>
  </main>

  <!-- ===================== FOOTER ===================== -->
  <footer class="footer">
    <div class="container footer__bottom" style="border-top:none; padding-top:0;">
      <span>© 2026 GRUM — Gestión de Residuos Urbanos de Montevideo.</span>
      <a href="../../inicio/vista/index.php">Contacto</a>
    </div>
  </footer>

  <script src="../../administracion/controlador/admin.js"></script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="../../administracion/controlador/mapa.js"></script>
</body>

</html>
