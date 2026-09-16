<?php
// vista/perfil.php
session_start();
if (empty($_SESSION['usr_id']) || ($_SESSION['usr_rol'] ?? '') !== 'vecino') {
  header('Location: ../controlador/signin.php');
  exit();
}
?>
<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mi cuenta — GRUM</title>
  <meta name="description" content="Gestioná tus datos, tus preferencias de notificación y reportá incidencias de recolección con GRUM." />
  <link rel="icon" type="image/png" href=../../assets/images/grum_logos/imagotipo.png />
  <link rel="stylesheet" href="../../assets/styles/global.css" />
  <link rel="stylesheet" href="../../assets/styles/dashboard.css" />
  <link rel="stylesheet" href="../../assets/styles/perfil.css" />
</head>

<body>

  <!-- ===================== HEADER ===================== -->
  <header class="header is-scrolled" id="header">
    <div class="container header__bar">
      <a href="../../inicio/vista/index.html" class="brand">
        <img src="../../assets/images/grum_logos/imagotipo.png" alt="GRUM" class="brand__icon" />
        <span class="brand__name"></span>
      </a>

      <nav class="nav" id="nav">
        <div class="nav__links">
          <a href="../../inicio/vista/index.html">Servicios</a>
          <a href="../../inicio/vista/index.html">Cobertura</a>
        </div>

        <div class="account-menu" id="accountMenu">
          <button class="account-menu__trigger" id="accountTrigger" aria-expanded="false">
            <span class="avatar avatar--sm" id="headerAvatar">Vp</span>
            <span class="account-menu__name" id="headerName">Vecino1 perez</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="account-menu__drop" id="accountDrop">
            <a href="../../inicio/vista/index.html">Volver al sitio</a>
            <a href="../controlador/logout.php" id="logoutLink">Cerrar sesión</a>
          </div>
        </div>

        <button id="toggle-theme" class="btn btn--ghost" style="margin-right:0.3rem;">Modo oscuro</button>

        <button class="nav__toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false">
          <span></span>
        </button>
      </nav>
  </header>

  <main id="top">
    <section class="dash-hero">
      <div class="container">
        <div class="eyebrow">Mi cuenta</div>
        <h1 class="dash-hero__title">Hola, <span id="greetName">Vecino1</span></h1>
        <p class="dash-hero__lead">Desde acá administrás tus datos, tus preferencias y tus incidencias con GRUM.</p>
      </div>
    </section>

    <section class="dash">
      <div class="container dash__layout">

        <!--SIDEBAR-->
        <aside class="dash__sidebar">
          <div class="dash__user">
            <span class="avatar" id="sidebarAvatar">MV</span>
            <div>
              <div class="dash__user-name" id="sidebarName">Vecino perez</div>
              <div class="dash__user-meta" id="sidebarBarrio">Pocitos</div>
            </div>
          </div>

          <nav class="dash__nav" id="dashNav">
            <button type="button" class="dash__nav-item is-active" data-view="perfil">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 20c1.6-3.6 5-5.5 8-5.5s6.4 1.9 8 5.5" />
              </svg>
              Mi perfil
            </button>
            <button type="button" class="dash__nav-item" data-view="preferencias">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="12" r="3" />
                <path d="M19.4 13.5a7.6 7.6 0 0 0 0-3l2-1.4-2-3.4-2.3.9a7.6 7.6 0 0 0-2.6-1.5L14 2h-4l-.5 2.6a7.6 7.6 0 0 0-2.6 1.5l-2.3-.9-2 3.4 2 1.4a7.6 7.6 0 0 0 0 3l-2 1.4 2 3.4 2.3-.9c.8.7 1.7 1.2 2.6 1.5L10 22h4l.5-2.6c.9-.3 1.8-.8 2.6-1.5l2.3.9 2-3.4-2-1.4Z" />
              </svg>
              Preferencias
            </button>
            <button type="button" class="dash__nav-item" data-view="reportar">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 3 2 21h20L12 3Z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              Reportar incidencia
            </button>
            <button type="button" class="dash__nav-item" data-view="incidencias">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 5h16M4 12h16M4 19h10" />
                <circle cx="20" cy="19" r="1.6" />
              </svg>
              Mis incidencias
              <span class="dash__nav-badge" id="navBadge">1</span>
            </button>
          </nav>
        </aside>

        <!-- ===================== PANEL ===================== -->
        <div class="dash__panel">

          <!-- ---------- VISTA: PERFIL ---------- -->
          <div class="view is-active" data-view="perfil">
            <div class="view-head">
              <h2>Mi perfil</h2>
              <p>Estos son tus datos de contacto. Mantenelos actualizados para que GRUM pueda avisarte novedades de tu
                zona.</p>
            </div>

            <form class="card-form" id="profileForm">
              <div class="form-row">
                <div class="field">
                  <label for="p-name">Nombre</label>
                  <input type="text" id="p-name" name="name" required />
                </div>
                <div class="field">
                  <label for="p-email">Email</label>
                  <input type="email" id="p-email" name="email" required />
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label for="p-phone">Teléfono / WhatsApp</label>
                  <input type="tel" id="p-phone" name="phone" placeholder="+598 00 000 000" />
                </div>
                <div class="field">
                  <label for="p-barrio">Barrio</label>
                  <select id="p-barrio" name="barrio">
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
              <div class="field">
                <label for="p-address">Dirección</label>
                <input type="text" id="p-address" name="address" placeholder="Calle y número" />
              </div>
              <button type="submit" class="btn btn--accent">Guardar cambios</button>
              <div class="form-success" id="profileSuccess">✓ Tus datos se actualizaron correctamente.</div>
            </form>
          </div>

          <!-- ---------- VISTA: PREFERENCIAS ---------- -->
          <div class="view" data-view="preferencias">
            <div class="view-head">
              <h2>Preferencias</h2>
              <p>Elegí cómo y cuándo querés que GRUM se comunique con vos.</p>
            </div>

            <form class="card-form" id="prefsForm">
              <div class="toggle-row">
                <div>
                  <h4>Notificaciones por email</h4>
                  <p>Avisos sobre cambios en tu cronograma de recolección.</p>
                </div>
                <label class="switch">
                  <input type="checkbox" id="pref-email" checked />
                  <span class="switch__track"></span>
                </label>
              </div>

              <div class="toggle-row">
                <div>
                  <h4>Notificaciones por WhatsApp</h4>
                  <p>Recordatorios y novedades directo a tu teléfono.</p>
                </div>
                <label class="switch">
                  <input type="checkbox" id="pref-whatsapp" checked />
                  <span class="switch__track"></span>
                </label>
              </div>

              <div class="toggle-row">
                <div>
                  <h4>Recordatorio la noche anterior</h4>
                  <p>Un aviso el día previo a tu recolección para que saques los residuos a tiempo.</p>
                </div>
                <label class="switch">
                  <input type="checkbox" id="pref-reminder" />
                  <span class="switch__track"></span>
                </label>
              </div>

              <div class="toggle-row">
                <div>
                  <h4>Boletín ambiental</h4>
                  <p>Novedades sobre reciclaje y educación ambiental en tu barrio.</p>
                </div>
                <label class="switch">
                  <input type="checkbox" id="pref-newsletter" />
                  <span class="switch__track"></span>
                </label>
              </div>

              <button type="submit" class="btn btn--accent">Guardar preferencias</button>
              <div class="form-success" id="prefsSuccess">✓ Preferencias guardadas.</div>
            </form>
          </div>

          <!-- ---------- VISTA: REPORTAR INCIDENCIA ---------- -->
          <div class="view" data-view="reportar">
            <div class="view-head">
              <h2>Reportar una incidencia</h2>
              <p>Contanos qué pasó y lo derivamos al equipo de tu zona.</p>
            </div>

            <form class="card-form" id="incidentForm">
              <div class="form-row">
                <div class="field">
                  <label for="i-type">Tipo de incidencia</label>
                  <select id="i-type" name="type" required>
                    <option value="" disabled selected>Elegí una opción</option>
                    <option>Recolección no realizada</option>
                    <option>Contenedor dañado</option>
                    <option>Residuos en la vía pública</option>
                    <option>Punto limpio lleno</option>
                    <option>Otro</option>
                  </select>
                </div>
                <div class="field">
                  <label for="i-barrio">Barrio</label>
                  <input type="text" id="i-barrio" name="barrio" placeholder="¿En qué barrio ocurrió?" required />
                </div>
              </div>
              <div class="field">
                <label for="i-address">Dirección aproximada</label>
                <input type="text" id="i-address" name="address" placeholder="Calle y esquina" />
              </div>
              <div class="field">
                <label for="i-description">Descripción</label>
                <textarea id="i-description" name="description" placeholder="Contanos con el mayor detalle posible" required></textarea>
              </div>
              <div class="field">
                <label for="i-photo">Foto (opcional)</label>
                <input type="file" id="i-photo" name="photo" accept="image/*" />
              </div>
              <button type="submit" class="btn btn--accent">Enviar reporte</button>
              <div class="form-success" id="incidentSuccess">✓ Reporte enviado. Lo vas a ver en "Mis incidencias".</div>
            </form>
          </div>

          <!-- ---------- VISTA: MIS INCIDENCIAS ---------- -->
          <div class="view" data-view="incidencias">
            <div class="view-head">
              <h2>Mis incidencias</h2>
              <p>Seguimiento de los reportes que enviaste a GRUM.</p>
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

  <!-- ===================== FOOTER ===================== -->
  <footer class="footer">
    <div class="container footer__bottom" style="border-top:none; padding-top:0;">
      <span>© 2026 GRUM — Gestión de Residuos Urbanos de Montevideo.</span>
      <a href="../../inicio/vista/index.html">Contacto</a>
    </div>
  </footer>

  <script src="perfil.js"></script>
</body>

</html>
