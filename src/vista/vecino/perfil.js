(function () {
  'use strict';

  const API = {
    perfil: '../../controlador/administrador/api/usuarios.php',
    clave: '../../controlador/administrador/api/usuarios.php?accion=clave',
    incidencias: '../../controlador/administrador/api/incidencias.php',
  };
  const URL_LOGIN = '../inicio/signin.php';

  // estados de la incidencia: clase del chip y paso de la barra de avance
  const CLASE_ESTADO = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: '' };
  const PASO_ESTADO = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };

  let datosPerfil = {};
  let listaIncidencias = [];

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

  const enviarJson = (url, datos) =>
    llamarApi(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    });

  // utilidades
  const obtenerIniciales = (nombre) =>
    nombre
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((palabra) => palabra[0].toUpperCase())
      .join('');

  // los textos vienen de la base y se muestran dentro de HTML: se escapan para evitar XSS
  const escapar = (texto) =>
    String(texto).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

  function mostrarExito(elemento) {
    elemento.classList.add('is-visible');
    window.clearTimeout(elemento.temporizadorOcultar);
    elemento.temporizadorOcultar = window.setTimeout(() => elemento.classList.remove('is-visible'), 3200);
  }

  function formatearTiempo(minutos) {
    if (minutos === null) return '';
    if (minutos < 60) return `${minutos} min`;
    if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
    return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
  }

  // mismas reglas que el registro: 12 caracteres o más, con minúscula, mayúscula, número y carácter especial
  const esClaveValida = (clave) =>
    clave.length >= 12 && /\p{Ll}/u.test(clave) && /\p{Lu}/u.test(clave) && /[0-9]/.test(clave) && /[^\p{L}\p{N}]/u.test(clave);

  // encabezado y panel lateral
  function mostrarResumenUsuario() {
    const nombre = datosPerfil.nombre || '';
    document.getElementById('headerAvatar').textContent = obtenerIniciales(nombre);
    document.getElementById('sidebarAvatar').textContent = obtenerIniciales(nombre);
    document.getElementById('headerName').textContent = nombre;
    document.getElementById('sidebarName').textContent = nombre;
    document.getElementById('sidebarEmail').textContent = datosPerfil.email || '';
    document.getElementById('greetName').textContent = nombre.split(' ')[0];

    // RF-USR-06: acceso al dashboard del rol de gestión asignado
    const menuCuenta = document.getElementById('accountDrop');
    if (datosPerfil.rolGestion === 'administrador' && !document.getElementById('linkPanelAdmin')) {
      const enlacePanelAdmin = document.createElement('a');
      enlacePanelAdmin.id = 'linkPanelAdmin';
      enlacePanelAdmin.href = '../administrador/dashboard.php';
      enlacePanelAdmin.textContent = 'Panel de administración';
      menuCuenta.prepend(enlacePanelAdmin);
    }
  }

  // navegación entre vistas
  function iniciarNavegacion() {
    const botones = document.querySelectorAll('.dash__nav-item');
    const vistas = document.querySelectorAll('.view');

    function activarVista(nombre) {
      botones.forEach((b) => b.classList.toggle('is-active', b.dataset.view === nombre));
      vistas.forEach((v) => v.classList.toggle('is-active', v.dataset.view === nombre));
    }

    botones.forEach((btn) => btn.addEventListener('click', () => activarVista(btn.dataset.view)));
    window.activarVista = activarVista;
  }

  // perfil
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
        mostrarResumenUsuario();
        llenarFormPerfil();
        mostrarExito(exito);
      } catch (error) {
        alert('No se pudieron guardar los cambios: ' + error.message);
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

      if (!esClaveValida(nueva)) {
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
      } catch (error) {
        alert('No se pudo cambiar la contraseña: ' + error.message);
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

  // incidencias
  function mostrarIncidencias(resumen) {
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
        const tiempo = formatearTiempo(inc.minutos);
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
    mostrarIncidencias(datos.resumen);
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

        window.setTimeout(() => window.activarVista('incidencias'), 900);
      } catch (error) {
        alert('No se pudo enviar el reporte: ' + error.message);
      }
    });
  }

  // menú de cuenta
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

  // menú móvil, reutiliza el encabezado de la landing
  function iniciarMenuMovil() {
    const boton = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    if (!boton || !nav) return;

    boton.addEventListener('click', () => {
      const abierto = nav.classList.toggle('is-open');
      boton.setAttribute('aria-expanded', String(abierto));
    });
  }

  // inicio
  document.addEventListener('DOMContentLoaded', async () => {
    iniciarNavegacion();
    iniciarFormPerfil();
    iniciarFormClave();
    iniciarFormIncidencia();
    iniciarMenuCuenta();
    iniciarMenuMovil();

    try {
      datosPerfil = await llamarApi(API.perfil);
      mostrarResumenUsuario();
      llenarFormPerfil();
      await cargarIncidencias();
    } catch (error) {
      console.error('No se pudieron cargar los datos de la cuenta:', error);
    }
  });
})();
