'use strict';

// las rutas se resuelven desde este archivo, así sirven igual para admin.php y para las páginas de gestion/
const urlApis = new URL('../../controlador/scripts/apis/', document.currentScript.src).href;
const urlLogin = new URL('../inicio/signin.php', document.currentScript.src).href;

// datos de prueba de cuadrillas y rutas, todavía sin conexión a la base
const datosPrueba = {
  crews: [
    { id: 'CU-01', name: 'Cuadrilla Centro 1', members: 3, active: true },
    { id: 'CU-02', name: 'Cuadrilla Pocitos 1', members: 4, active: true },
  ],
  routes: [
    {
      id: 'RT-01',
      name: 'Ruta Pocitos Norte',
      barrio: 'Pocitos',
      crewId: 'CU-02',
      truckId: 'CA-02',
      days: 'Lunes, Miércoles, Viernes',
      active: true,
    },
  ],
};

// utilidades
function initials(name) {
  return name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join('');
}

function showSuccess(el) {
  el.classList.add('is-visible');
  window.clearTimeout(el._hideTimer);
  el._hideTimer = window.setTimeout(() => el.classList.remove('is-visible'), 3200);
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

async function llamarApi(url, opciones) {
  const res = await fetch(url, opciones);
  const cuerpo = await res.json().catch(() => ({}));
  if (res.status === 401) {
    window.location.href = urlLogin;
  }
  if (!res.ok || cuerpo.success === false) {
    throw new Error(cuerpo.message || 'Error de red');
  }
  return cuerpo.data;
}

const enviarJson = (url, metodo, datos) =>
  llamarApi(url, {
    method: metodo,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(datos),
  });

// estados de la incidencia: clase del chip y paso de la barra de avance
const claseEstado = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: '' };
const pasoEstado = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };
const estaPendiente = (inc) => inc.estado === 'Abierta' || inc.estado === 'En curso';

function formatoTiempo(minutos) {
  if (minutos === null) return '';
  if (minutos < 60) return `${minutos} min`;
  if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
  return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
}

function incidentCardHtml(inc, withAdminActions) {
  const paso = pasoEstado[inc.estado] || 0;
  const tiempo = inc.minutos === null ? '' : ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${formatoTiempo(inc.minutos)}`;
  const resolucion = inc.fechaResolucion ? ` · resuelta el ${escapeHtml(inc.fechaResolucion)}` : '';
  // el administrador solo puede cancelar incidencias Abiertas o En curso (RF-INC-02)
  const acciones =
    withAdminActions && estaPendiente(inc)
      ? `<div class="incident-card__admin-actions">
           <button type="button" class="btn btn--ghost" data-cancelar="${inc.id}">Cancelar incidencia</button>
         </div>`
      : '';

  return `
    <article class="incident-card">
      <div class="incident-card__top">
        <div>
          <div class="incident-card__type">${escapeHtml(inc.motivo)}</div>
          <div class="incident-card__meta">#${inc.id} · Contenedor ${inc.idContenedor} · ${escapeHtml(inc.fecha)}${resolucion}${tiempo}</div>
        </div>
        <span class="status-chip status-chip--${claseEstado[inc.estado] ?? ''}">${escapeHtml(inc.estado)}</span>
      </div>
      <p class="incident-card__desc">${escapeHtml(inc.descripcion)}</p>
      <div class="status-track" aria-hidden="true">
        <span class="status-track__step ${paso >= 1 ? 'is-done' : ''}"></span>
        <span class="status-track__step ${paso >= 2 ? 'is-done' : ''}"></span>
        <span class="status-track__step ${paso >= 3 ? 'is-done' : ''}"></span>
      </div>
      ${acciones}
    </article>`;
}

// header y panel lateral
function renderAdminSummary(name) {
  const ini = initials(name);
  document.getElementById('headerAvatar').textContent = ini;
  document.getElementById('sidebarAvatar').textContent = ini;
  document.getElementById('headerName').textContent = name;
  document.getElementById('sidebarName').textContent = name;
  document.getElementById('greetName').textContent = name.split(' ')[0];
}

async function cargarAdmin() {
  try {
    const perfil = await llamarApi(`${urlApis}usuarios.php`);
    renderAdminSummary(perfil.nombre);
  } catch (err) {
    console.error(err);
  }
}

// insignias del panel lateral: total de empleados e incidencias pendientes
async function contarEmpleados() {
  try {
    const listas = await Promise.all(
      ['administrador', 'cuadrillero', 'operario'].map((rol) => llamarApi(`${urlApis}usuarios.php?accion=rol-gestion&rol=${rol}`))
    );
    const total = listas.reduce((suma, lista) => suma + lista.length, 0);
    document.getElementById('usersBadge').textContent = total;
    return total;
  } catch (err) {
    console.error(err);
    return 0;
  }
}

function marcarPendientes(incidencias) {
  document.getElementById('navBadge').textContent = incidencias.filter(estaPendiente).length;
}

async function contarIncidencias() {
  try {
    const incidencias = await llamarApi(`${urlApis}incidencias.php?accion=todas`);
    marcarPendientes(incidencias);
    return incidencias;
  } catch (err) {
    console.error(err);
    return [];
  }
}

// menú de cuenta
function initAccountMenu() {
  const menu = document.getElementById('accountMenu');
  const trigger = document.getElementById('accountTrigger');

  trigger.addEventListener('click', () => {
    const isOpen = menu.classList.toggle('is-open');
    trigger.setAttribute('aria-expanded', String(isOpen));
  });

  document.addEventListener('click', (e) => {
    if (!menu.contains(e.target)) {
      menu.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }
  });
}

// colapso del panel lateral a íconos (desktop)
function initSidebarCollapse() {
  const layout = document.getElementById('dashLayout');
  const sidebar = document.getElementById('dashSidebar');
  const collapseBtn = document.getElementById('sidebarCollapseBtn');

  function applyCollapsed(isCollapsed) {
    sidebar.classList.toggle('is-collapsed', isCollapsed);
    layout.classList.toggle('is-sidebar-collapsed', isCollapsed);
    document.body.classList.toggle('sidebar-collapsed', isCollapsed);
    collapseBtn.setAttribute('aria-expanded', String(!isCollapsed));
  }

  applyCollapsed(localStorage.getItem('sidebarCollapsed') === 'true');

  collapseBtn.addEventListener('click', () => {
    const isCollapsed = !sidebar.classList.contains('is-collapsed');
    applyCollapsed(isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed);
  });
}

// panel lateral deslizante con overlay (mobile)
function initSidebarMobile() {
  const sidebar = document.getElementById('dashSidebar');
  const toggle = document.getElementById('sidebarMobileToggle');
  const overlay = document.getElementById('dashOverlay');

  function closeSidebar() {
    sidebar.classList.remove('is-open');
    overlay.classList.remove('is-visible');
    toggle.setAttribute('aria-expanded', 'false');
  }

  toggle.addEventListener('click', () => {
    const isOpen = sidebar.classList.toggle('is-open');
    overlay.classList.toggle('is-visible', isOpen);
    toggle.setAttribute('aria-expanded', String(isOpen));
  });

  overlay.addEventListener('click', closeSidebar);
}

// menú móvil del header
function initMobileNav() {
  const toggle = document.getElementById('navToggle');
  const nav = document.getElementById('nav');

  toggle.addEventListener('click', () => {
    const isOpen = nav.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
  });
}

// modo oscuro
function initTema() {
  const btn = document.getElementById('toggle-theme');
  const actualizarTexto = () => {
    btn.textContent = document.body.classList.contains('dark-mode') ? 'Modo claro' : 'Modo oscuro';
  };

  document.body.classList.toggle('dark-mode', localStorage.getItem('darkMode') === 'true');
  actualizarTexto();
  btn.addEventListener('click', () => {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
    actualizarTexto();
  });
}

// este archivo se carga después del panel lateral, así que sus elementos ya existen
initTema();
initAccountMenu();
initMobileNav();
initSidebarCollapse();
initSidebarMobile();
cargarAdmin();

// el resumen de admin.js reutiliza estos conteos en vez de volver a pedirlos
const empleadosPanel = contarEmpleados();
const incidenciasPanel = contarIncidencias();
