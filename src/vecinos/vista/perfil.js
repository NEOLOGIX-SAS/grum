(function () {
  'use strict';

  const API = {
    perfil: '../../scripts/apis/usuarios.php',
    clave: '../../scripts/apis/usuarios.php?accion=clave',
    incidencias: '../../scripts/apis/incidencias.php',
  };
  const URL_LOGIN = '../../inicio/vista/signin.php';

  // estados de la incidencia: clase del chip y paso de la barra de avance
  const CLASE_ESTADO = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: '' };
  const PASO_ESTADO = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };

  let datosPerfil = {};
  let listaIncidencias = [];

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

  const enviarJson = (url, datos) =>
    llamarApi(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    });

  // ---------- Utilidades ----------
  const iniciales = (nombre) =>
    nombre
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((palabra) => palabra[0].toUpperCase())
      .join('');

  // los textos vienen de la base y se muestran dentro de HTML: se escapan para evitar XSS
  const escapar = (texto) =>
    String(texto).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

  function mostrarExito(el) {
    el.classList.add('is-visible');
    window.clearTimeout(el._temporizador);
    el._temporizador = window.setTimeout(() => el.classList.remove('is-visible'), 3200);
  }

  function formatoTiempo(minutos) {
    if (minutos === null) return '';
    if (minutos < 60) return `${minutos} min`;
    if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
    return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
  }

  // mismas reglas que el registro: 12 caracteres o más, con minúscula, mayúscula, número y carácter especial
  const claveValida = (clave) =>
    clave.length >= 12 && /\p{Ll}/u.test(clave) && /\p{Lu}/u.test(clave) && /[0-9]/.test(clave) && /[^\p{L}\p{N}]/u.test(clave);

  // ---------- Header / sidebar ----------
  function pintarResumenUsuario() {
    const nombre = datosPerfil.nombre || '';
    document.getElementById('headerAvatar').textContent = iniciales(nombre);
    document.getElementById('sidebarAvatar').textContent = iniciales(nombre);
    document.getElementById('headerName').textContent = nombre;
    document.getElementById('sidebarName').textContent = nombre;
    document.getElementById('sidebarEmail').textContent = datosPerfil.email || '';
    document.getElementById('greetName').textContent = nombre.split(' ')[0];

    // RF-USR-06: acceso al dashboard del rol de gestión asignado
    const menuCuenta = document.getElementById('accountDrop');
    const paneles = {
      administrador: { href: '../../administracion/vista/admin.php', texto: 'Panel de administración' },
      cuadrillero: { href: '../../cuadrillero/vista/cuadrillero.php', texto: 'Panel de cuadrillero' },
      operario: { href: '../../operario/vista/operario.php', texto: 'Panel de operario' },
    };
    const panel = paneles[datosPerfil.rolGestion];
    if (panel && !document.getElementById('linkPanelGestion')) {
      const linkPanelGestion = document.createElement('a');
      linkPanelGestion.id = 'linkPanelGestion';
      linkPanelGestion.href = panel.href;
      linkPanelGestion.textContent = panel.texto;
      menuCuenta.prepend(linkPanelGestion);
    }
  }

  // ---------- Navegación entre vistas ----------
  function iniciarNavegacion() {
    const botones = document.querySelectorAll('.dash__nav-item');
    const vistas = document.querySelectorAll('.view');

    function activarVista(nombre) {
      botones.forEach((b) => b.classList.toggle('is-active', b.dataset.view === nombre));
      vistas.forEach((v) => v.classList.toggle('is-active', v.dataset.view === nombre));
    }

    botones.forEach((btn) => btn.addEventListener('click', () => activarVista(btn.dataset.view)));
    window.__activarVista = activarVista;
  }

  // ---------- Perfil ----------
  function llenarFormPerfil() {
    const inputNombre = document.getElementById('p-nombre');
    inputNombre.value = datosPerfil.nombre;
    // el empleado no puede cambiar su nombre
    inputNombre.readOnly = datosPerfil.esEmpleado;
    document.getElementById('p-email').value = datosPerfil.email;
    document.getElementById('employeeData').hidden = !datosPerfil.esEmpleado;
    document.getElementById('p-ci').value = datosPerfil.ci || '';
    document.getElementById('p-carne').value = datosPerfil.vencimientoCarne || '';
  }

  function iniciarFormPerfil() {
    const form = document.getElementById('profileForm');
    const exito = document.getElementById('profileSuccess');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      try {
        datosPerfil = await enviarJson(API.perfil, {
          nombre: document.getElementById('p-nombre').value.trim(),
          email: document.getElementById('p-email').value.trim(),
        });
        pintarResumenUsuario();
        llenarFormPerfil();
        mostrarExito(exito);
      } catch (err) {
        alert('No se pudieron guardar los cambios: ' + err.message);
      }
    });
  }

  function iniciarFormClave() {
    const form = document.getElementById('passwordForm');
    const exito = document.getElementById('passwordSuccess');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const actual = document.getElementById('c-actual').value;
      const nueva = document.getElementById('c-nueva').value;
      const confirmar = document.getElementById('c-confirmar').value;

      if (!claveValida(nueva)) {
        alert('La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.');
        return;
      }
      if (nueva !== confirmar) {
        alert('Las contraseñas no coinciden.');
        return;
      }

      try {
        await enviarJson(API.clave, { actual, nueva, confirmar });
        form.reset();
        mostrarExito(exito);
      } catch (err) {
        alert('No se pudo cambiar la contraseña: ' + err.message);
      }
    });
  }

  function alternarModoOscuro() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('darkMode') === 'true') {
      document.body.classList.add('dark-mode');
    }
    document.getElementById('toggle-theme').addEventListener('click', alternarModoOscuro);
  });

  // ---------- Incidencias ----------
  function pintarIncidencias(resumen) {
    const lista = document.getElementById('incidentList');
    const vacio = document.getElementById('incidentEmpty');

    document.getElementById('navBadge').textContent = listaIncidencias.length;
    document.getElementById('incidentSummary').textContent =
      `En los últimos 7 días se reportaron ${resumen.reportadas7d} incidencias y se resolvieron ${resumen.resueltas7d}. ` +
      `En total hay ${resumen.total} registradas en el sistema.`;

    if (!listaIncidencias.length) {
      lista.innerHTML = '';
      vacio.classList.add('is-visible');
      return;
    }

    vacio.classList.remove('is-visible');

    lista.innerHTML = listaIncidencias
      .map((inc) => {
        const paso = PASO_ESTADO[inc.estado] || 0;
        const tiempo = formatoTiempo(inc.minutos);
        const etiquetaTiempo = tiempo ? ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${tiempo}` : '';
        return `
        <article class="incident-card">
          <div class="incident-card__top">
            <div>
              <div class="incident-card__type">${escapar(inc.motivo)}</div>
              <div class="incident-card__meta">Contenedor ${inc.idContenedor} · ${escapar(inc.fecha)} · #${inc.id}${etiquetaTiempo}</div>
            </div>
            <span class="status-chip status-chip--${CLASE_ESTADO[inc.estado]}">${escapar(inc.estado)}</span>
          </div>
          <p class="incident-card__desc">${escapar(inc.descripcion)}</p>
          <div class="status-track" aria-hidden="true">
            <span class="status-track__step ${paso >= 1 ? 'is-done' : ''}"></span>
            <span class="status-track__step ${paso >= 2 ? 'is-done' : ''}"></span>
            <span class="status-track__step ${paso >= 3 ? 'is-done' : ''}"></span>
          </div>
        </article>`;
      })
      .join('');
  }

  async function cargarIncidencias() {
    const datos = await llamarApi(API.incidencias);
    listaIncidencias = datos.incidencias;
    pintarIncidencias(datos.resumen);
  }

  function iniciarFormIncidencia() {
    const form = document.getElementById('incidentForm');
    const exito = document.getElementById('incidentSuccess');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      try {
        await enviarJson(API.incidencias, {
          motivo: document.getElementById('i-motivo').value,
          idContenedor: document.getElementById('i-contenedor').value,
          descripcion: document.getElementById('i-descripcion').value.trim(),
        });
        await cargarIncidencias();
        mostrarExito(exito);
        form.reset();

        window.setTimeout(() => window.__activarVista('incidencias'), 900);
      } catch (err) {
        alert('No se pudo enviar el reporte: ' + err.message);
      }
    });
  }

  // ---------- Menú de cuenta ----------
  function iniciarMenuCuenta() {
    const menu = document.getElementById('accountMenu');
    const disparador = document.getElementById('accountTrigger');

    disparador.addEventListener('click', () => {
      const abierto = menu.classList.toggle('is-open');
      disparador.setAttribute('aria-expanded', String(abierto));
    });

    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target)) {
        menu.classList.remove('is-open');
        disparador.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // ---------- Menú móvil (reutiliza el header de la landing) ----------
  function iniciarMenuMovil() {
    const boton = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    if (!boton || !nav) return;

    boton.addEventListener('click', () => {
      const abierto = nav.classList.toggle('is-open');
      boton.setAttribute('aria-expanded', String(abierto));
    });
  }

  // ---------- Init ----------
  document.addEventListener('DOMContentLoaded', async () => {
    iniciarNavegacion();
    iniciarFormPerfil();
    iniciarFormClave();
    iniciarFormIncidencia();
    iniciarMenuCuenta();
    iniciarMenuMovil();

    try {
      datosPerfil = await llamarApi(API.perfil);
      pintarResumenUsuario();
      llenarFormPerfil();
      await cargarIncidencias();
    } catch (err) {
      console.error('No se pudieron cargar los datos de la cuenta:', err);
    }
  });
})();
