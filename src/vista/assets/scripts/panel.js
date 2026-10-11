'use strict';

// las rutas se resuelven desde este archivo, así sirven igual para cualquier página del panel, esté en la carpeta que esté
const URL_APIS = new URL('../../../controlador/administrador/api/', document.currentScript.src).href;
const URL_LOGIN = new URL('../../inicio/signin.php', document.currentScript.src).href;

// utilidades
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
    window.location.href = URL_LOGIN;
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

// llena una tabla de tabla.php: una fila por elemento y una celda por función, en el orden de las columnas
function llenarTabla(id, filas, celdas, mensajeVacio) {
  document.getElementById(id).innerHTML = filas.length
    ? filas.map((fila) => `<tr>${celdas.map((celda) => `<td>${celda(fila)}</td>`).join('')}</tr>`).join('')
    : `<tr><td colspan="${celdas.length}">${mensajeVacio}</td></tr>`;
}

// pide las filas a la api y llena la tabla; si falla, muestra el error en la tabla. devuelve las filas
async function cargarTabla(id, url, celdas, mensajeVacio) {
  try {
    const filas = await llamarApi(url);
    llenarTabla(id, filas, celdas, mensajeVacio);
    return filas;
  } catch (err) {
    llenarTabla(id, [], celdas, escapeHtml(err.message));
    return [];
  }
}

// pop-up de confirmación del pie del panel: resuelve true solo si se eligió el botón de confirmar
function confirmar({ titulo, boton, peligro }, mensaje) {
  const dialogo = document.getElementById('dlgConfirmar');
  const btnConfirmar = document.getElementById('dlgBoton');
  document.getElementById('dlgTitulo').textContent = titulo;
  document.getElementById('dlgMensaje').textContent = mensaje;
  btnConfirmar.textContent = boton;
  btnConfirmar.className = `btn ${peligro ? 'btn--peligro' : 'btn--accent'}`;
  dialogo.returnValue = '';
  dialogo.showModal();
  return new Promise((resolve) => {
    dialogo.addEventListener('close', () => resolve(dialogo.returnValue === 'confirmar'), { once: true });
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

    // colapsado solo se ven los íconos, así que el nombre de cada botón aparece como tooltip
    sidebar.querySelectorAll('.dash__nav-item').forEach((item) => {
      if (isCollapsed) item.title = item.querySelector('.dash__nav-label').textContent;
      else item.removeAttribute('title');
    });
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

// el modo oscuro elegido en el resto del sitio también se aplica acá
document.body.classList.toggle('dark-mode', localStorage.getItem('darkMode') === 'true');

// este archivo se carga después del panel lateral, así que sus elementos ya existen
initSidebarCollapse();
initSidebarMobile();
