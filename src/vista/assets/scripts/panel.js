'use strict';

// las rutas se resuelven desde este archivo, así sirven igual para cualquier página del panel, esté en la carpeta que esté
const URL_APIS = new URL('../../../controlador/administrador/api/', document.currentScript.src).href;
const URL_LOGIN = new URL('../../inicio/signin.php', document.currentScript.src).href;

// utilidades
function mostrarExito(elemento) {
  elemento.classList.add('is-visible');
  window.clearTimeout(elemento.temporizadorOcultar);
  elemento.temporizadorOcultar = window.setTimeout(() => elemento.classList.remove('is-visible'), 3200);
}

function escaparHtml(texto) {
  const elemento = document.createElement('div');
  elemento.textContent = texto;
  return elemento.innerHTML;
}

async function llamarApi(url, opciones) {
  const respuesta = await fetch(url, opciones);
  const cuerpo = await respuesta.json().catch(() => ({}));
  if (respuesta.status === 401) {
    window.location.href = URL_LOGIN;
  }
  if (!respuesta.ok || cuerpo.success === false) {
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

// llena una tabla de tabla.php: una fila por elemento y una celda por función, en el orden de las columnas; mantiene el orden elegido
function llenarTabla(id, filas, celdas, mensajeVacio) {
  const tbody = document.getElementById(id);
  tbody.innerHTML = filas.length
    ? filas.map((fila) => `<tr>${celdas.map((celda) => `<td>${celda(fila)}</td>`).join('')}</tr>`).join('')
    : `<tr><td colspan="${celdas.length}">${mensajeVacio}</td></tr>`;
  ordenarFilas(tbody);
}

// valor de una celda para ordenar: fecha dd/mm/aaaa (con hora opcional), número o texto; null si la celda no tiene dato
function obtenerValorOrden(celda) {
  const texto = celda.textContent.trim();
  if (texto === '' || texto === '—' || texto === 'Sin datos') return null;
  const fecha = texto.match(/^(\d{2})\/(\d{2})\/(\d{4})(?: (\d{2}):(\d{2}))?/);
  if (fecha) return new Date(fecha[3], fecha[2] - 1, fecha[1], fecha[4] ?? 0, fecha[5] ?? 0).getTime();
  if (/^-?\d/.test(texto)) return parseFloat(texto);
  return texto;
}

// reordena las filas según el título que tiene la flecha; las celdas sin dato quedan al final en los dos sentidos
function ordenarFilas(tbody) {
  const titulo = tbody.closest('table').querySelector('th[aria-sort="ascending"], th[aria-sort="descending"]');
  const filas = [...tbody.rows].filter((fila) => fila.cells.length > 1);
  if (!titulo || filas.length < 2) return;
  const sentido = titulo.getAttribute('aria-sort') === 'ascending' ? 1 : -1;
  filas
    .sort((filaA, filaB) => {
      const a = obtenerValorOrden(filaA.cells[titulo.cellIndex]);
      const b = obtenerValorOrden(filaB.cells[titulo.cellIndex]);
      if (a === null || b === null) return (a === null) - (b === null);
      const diferencia = typeof a === 'number' && typeof b === 'number' ? a - b : String(a).localeCompare(String(b), 'es', { numeric: true });
      return sentido * diferencia;
    })
    .forEach((fila) => tbody.append(fila));
}

// tocar un título lo ordena de menor a mayor; volver a tocarlo invierte el sentido
document.addEventListener('click', (evento) => {
  const boton = evento.target.closest('.tabla-orden');
  if (!boton) return;
  const titulo = boton.closest('th');
  const tabla = titulo.closest('table');
  const sentido = titulo.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
  tabla.querySelectorAll('th[aria-sort]').forEach((th) => th.setAttribute('aria-sort', 'none'));
  titulo.setAttribute('aria-sort', sentido);
  ordenarFilas(tabla.tBodies[0]);
});

// pide las filas a la api y llena la tabla; si falla, muestra el error en la tabla. devuelve las filas
async function cargarTabla(id, url, celdas, mensajeVacio) {
  try {
    const filas = await llamarApi(url);
    llenarTabla(id, filas, celdas, mensajeVacio);
    return filas;
  } catch (error) {
    llenarTabla(id, [], celdas, escaparHtml(error.message));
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
  btnConfirmar.className = `btn ${peligro ? 'btn-peligro' : 'btn-accent'}`;
  dialogo.returnValue = '';
  dialogo.showModal();
  return new Promise((resolver) => {
    dialogo.addEventListener('close', () => resolver(dialogo.returnValue === 'confirmar'), { once: true });
  });
}

// colapso del panel lateral a íconos (desktop)
function iniciarColapsoSidebar() {
  const layout = document.getElementById('dashLayout');
  const sidebar = document.getElementById('dashSidebar');
  const btnColapsar = document.getElementById('sidebarCollapseBtn');

  function aplicarColapso(estaColapsado) {
    sidebar.classList.toggle('is-collapsed', estaColapsado);
    layout.classList.toggle('is-sidebar-collapsed', estaColapsado);
    document.body.classList.toggle('sidebar-collapsed', estaColapsado);
    btnColapsar.setAttribute('aria-expanded', String(!estaColapsado));

    // colapsado solo se ven los íconos, así que el nombre de cada botón aparece como tooltip
    sidebar.querySelectorAll('.dash-nav-item').forEach((opcion) => {
      if (estaColapsado) opcion.title = opcion.querySelector('.dash-nav-label').textContent;
      else opcion.removeAttribute('title');
    });
  }

  aplicarColapso(localStorage.getItem('sidebarCollapsed') === 'true');

  btnColapsar.addEventListener('click', () => {
    const estaColapsado = !sidebar.classList.contains('is-collapsed');
    aplicarColapso(estaColapsado);
    localStorage.setItem('sidebarCollapsed', estaColapsado);
  });
}

// panel lateral deslizante con overlay (mobile)
function iniciarSidebarMovil() {
  const sidebar = document.getElementById('dashSidebar');
  const btnMenuMovil = document.getElementById('sidebarMobileToggle');
  const overlay = document.getElementById('dashOverlay');

  function cerrarSidebar() {
    sidebar.classList.remove('is-open');
    overlay.classList.remove('is-visible');
    btnMenuMovil.setAttribute('aria-expanded', 'false');
  }

  btnMenuMovil.addEventListener('click', () => {
    const estaAbierto = sidebar.classList.toggle('is-open');
    overlay.classList.toggle('is-visible', estaAbierto);
    btnMenuMovil.setAttribute('aria-expanded', String(estaAbierto));
  });

  overlay.addEventListener('click', cerrarSidebar);
}

// el modo oscuro elegido en el resto del sitio también se aplica acá
document.body.classList.toggle('dark-mode', localStorage.getItem('darkMode') === 'true');

// este archivo se carga después del panel lateral, así que sus elementos ya existen
iniciarColapsoSidebar();
iniciarSidebarMovil();
