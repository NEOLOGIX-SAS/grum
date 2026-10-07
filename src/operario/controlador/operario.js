(function () {
  'use strict';

  const apiUsuarios = '../../scripts/apis/usuarios.php';
  const apiInstalaciones = '../../scripts/apis/instalaciones.php';
  const apiRutas = '../../scripts/apis/rutas.php';
  const apiCamiones = '../../scripts/apis/camiones.php';
  const urlLogin = '../../inicio/vista/signin.php';

  const state = { instalacion: null, rutas: [] };

  const claseEstado = { Programada: 'recibido', 'En curso': 'revision', Finalizada: 'resuelto' };

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function iniciales(nombre) {
    return nombre
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((p) => p[0].toUpperCase())
      .join('');
  }

  function mostrarExito(el, texto) {
    el.textContent = texto;
    el.classList.add('is-visible');
    window.clearTimeout(el._timer);
    el._timer = window.setTimeout(() => el.classList.remove('is-visible'), 3200);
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

  const enviarJson = (url, datos) =>
    llamarApi(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    });

  const porcentaje = (ins) => Math.round((Number(ins.capacidadOcupada) / Number(ins.capacidadTotal)) * 100);
  // la ocupación admite hasta la capacidad total más la tolerancia aceptada
  const ocupacionMaxima = (ins) => Number(ins.capacidadTotal) + Number(ins.tolerancia);

  // Header y sidebar
  async function cargarPerfil() {
    try {
      const perfil = await llamarApi(apiUsuarios);
      const ini = iniciales(perfil.nombre);
      document.getElementById('headerAvatar').textContent = ini;
      document.getElementById('sidebarAvatar').textContent = ini;
      document.getElementById('headerName').textContent = perfil.nombre;
      document.getElementById('sidebarName').textContent = perfil.nombre;
      document.getElementById('greetName').textContent = perfil.nombre.split(' ')[0];
    } catch (err) {
      console.error(err);
    }
  }

  // Resumen (RF-INS-03)
  function renderResumen() {
    const ins = state.instalacion;
    if (!ins) return;
    const enCurso = state.rutas.filter((r) => r.estado === 'En curso').length;
    const programadas = state.rutas.filter((r) => r.estado === 'Programada').length;
    const pct = porcentaje(ins);

    document.getElementById('resumenInstalacion').textContent = `${ins.nombre} · ${ins.tipo}`;
    document.getElementById('sidebarInstalacion').textContent = ins.nombre;
    document.getElementById('avisosResumen').innerHTML = ins.advertencia
      ? `<p class="mapa-aviso">${escapeHtml(ins.advertencia)}</p>`
      : '';

    const tarjetas = [
      { label: 'Ocupación', value: `${pct}%`, accent: pct >= 80 },
      { label: 'Estado operativo', value: escapeHtml(ins.estado), accent: ins.estado !== 'Activa' },
      { label: 'Recepciones pendientes', value: enCurso, accent: enCurso > 0 },
      { label: 'Rutas programadas', value: programadas },
    ];
    document.getElementById('statsGrid').innerHTML = tarjetas
      .map(
        (t) => `
        <div class="stat-card">
          <div class="stat-card__label">${t.label}</div>
          <div class="stat-card__value${t.accent ? ' is-accent' : ''}">${t.value}</div>
        </div>`
      )
      .join('');
    document.getElementById('recepcionBadge').textContent = enCurso;
  }

  // Mi instalación (RF-INS-02)
  function renderInstalacion() {
    const ins = state.instalacion;
    const filas = [
      ['ID', ins.id],
      ['Nombre', ins.nombre],
      ['Tipo', ins.tipo],
      ['Estado operativo', ins.estado],
      ['Ubicación', `${ins.latitud}, ${ins.longitud}`],
      ['Tipos de residuo', ins.tiposResiduo || '—'],
      ['Capacidad total', ins.capacidadTotal],
      ['Capacidad ocupada', `${ins.capacidadOcupada} (${porcentaje(ins)}%)`],
      ['Tolerancia de capacidad', ins.tolerancia],
      ['Maquinaria (unidades)', ins.maquinaria],
      ['Razón social', ins.razonSocial || '—'],
      ['RUT', ins.rut || '—'],
      ['Ingreso al sistema', ins.fechaIngreso],
    ];
    document.getElementById('tablaInstalacion').innerHTML = filas
      .map(([campo, valor]) => `<tr><th>${campo}</th><td>${escapeHtml(String(valor))}</td></tr>`)
      .join('');

    const input = document.getElementById('ocupacion');
    input.value = ins.capacidadOcupada;
    input.max = ocupacionMaxima(ins);
  }

  // Maquinaria (RF-INS-06)
  function renderMaquinaria() {
    document.getElementById('tablaMaquinaria').innerHTML = state.instalacion.detalleMaquinaria
      .map(
        (m) => `
        <tr>
          <td><label for="maq-${m.id}">${escapeHtml(m.nombre)}</label></td>
          <td><input type="number" id="maq-${m.id}" data-maquinaria="${m.id}" min="0" step="1" value="${m.cantidad}" required /></td>
        </tr>`
      )
      .join('');
  }

  function aplicarInstalacion(instalacion) {
    state.instalacion = instalacion;
    renderInstalacion();
    renderMaquinaria();
    renderResumen();
    renderRecepcion();
  }

  async function cargarInstalacion() {
    try {
      aplicarInstalacion(await llamarApi(`${apiInstalaciones}?accion=propia`));
    } catch (err) {
      document.getElementById('avisosResumen').innerHTML = `<p class="mapa-aviso">${escapeHtml(err.message)}</p>`;
    }
  }

  function initOcupacion() {
    document.getElementById('formOcupacion').addEventListener('submit', async (e) => {
      e.preventDefault();
      const valor = Number(document.getElementById('ocupacion').value);
      const maximo = ocupacionMaxima(state.instalacion);
      if (valor < 0 || valor > maximo) {
        alert(`La capacidad ocupada debe estar entre 0 y ${maximo} (capacidad total más la tolerancia).`);
        return;
      }
      try {
        aplicarInstalacion(await enviarJson(`${apiInstalaciones}?accion=ocupacion`, { capacidadOcupada: valor }));
        mostrarExito(document.getElementById('ocupacionExito'), `✓ Capacidad actualizada. Estado: ${state.instalacion.estado}.`);
        if (state.instalacion.advertencia) alert(state.instalacion.advertencia);
      } catch (err) {
        alert('No se pudo actualizar la capacidad: ' + err.message);
      }
    });
  }

  function initMaquinaria() {
    document.getElementById('formMaquinaria').addEventListener('submit', async (e) => {
      e.preventDefault();
      const cantidades = {};
      for (const input of document.querySelectorAll('[data-maquinaria]')) {
        const cantidad = Number(input.value);
        if (!Number.isInteger(cantidad) || cantidad < 0) {
          alert('Las cantidades de maquinaria deben ser números enteros positivos.');
          return;
        }
        cantidades[input.dataset.maquinaria] = cantidad;
      }
      try {
        state.instalacion.detalleMaquinaria = await enviarJson(`${apiInstalaciones}?accion=maquinaria`, { cantidades });
        state.instalacion.maquinaria = state.instalacion.detalleMaquinaria.reduce((total, m) => total + m.cantidad, 0);
        renderMaquinaria();
        renderInstalacion();
        mostrarExito(document.getElementById('maquinariaExito'), '✓ Maquinaria actualizada.');
      } catch (err) {
        alert('No se pudo guardar la maquinaria: ' + err.message);
      }
    });
  }

  // Recepción de camiones (RF-INS-04): rutas en curso hacia la instalación, filtrables por matrícula
  function datosRuta(r) {
    const cuadrilla = r.cuadrilleros.map((c) => `${escapeHtml(c.nombre)}${c.esCoordinador ? ' (coordinador)' : ''}`).join(', ');
    const asignacion =
      r.idIncidencia !== null
        ? `<b>Incidencia:</b> #${r.idIncidencia} · ${escapeHtml(r.motivoIncidencia)} (${escapeHtml(r.estadoIncidencia)})`
        : `<b>Contenedores (${r.contenedores.length}):</b> ${r.contenedores.map((c) => `#${c.id}`).join(' → ')}`;
    return `<b>Inicio:</b> ${escapeHtml(r.fechaInicio)} · <b>Frecuencia:</b> ${escapeHtml(r.dias || 'Sin frecuencia')}<br />
            <b>Cuadrilla:</b> ${cuadrilla}<br />${asignacion}`;
  }

  function renderRecepcion() {
    if (!state.instalacion) return;
    const filtro = document.getElementById('filtroMatricula').value.replace(/[\s-]/g, '').toUpperCase();
    const coincide = (r) => r.matricula.includes(filtro);
    const enCurso = state.rutas.filter((r) => r.iniciada && coincide(r));
    const resto = state.rutas.filter((r) => !r.iniciada && coincide(r));
    const ins = state.instalacion;

    document.getElementById('recepcionVacio').classList.toggle('is-visible', !enCurso.length);
    document.getElementById('listaRecepcion').innerHTML = enCurso
      .map(
        (r) => `
      <article class="incident-card">
        <div class="incident-card__top">
          <div>
            <div class="incident-card__type">Camión ${escapeHtml(r.matricula)} · ${escapeHtml(r.codigo)}</div>
            <div class="incident-card__meta">${escapeHtml(r.tipo)} · ${escapeHtml(r.tipoResiduo)}</div>
          </div>
          <span class="status-chip status-chip--revision">En curso</span>
        </div>
        <p class="incident-card__desc">${datosRuta(r)}</p>
        <form class="incident-card__admin-actions" data-finalizar="${r.id}">
          <label for="cap-${r.id}">Nueva capacidad ocupada</label>
          <input type="number" id="cap-${r.id}" step="0.01" min="0" max="${ocupacionMaxima(ins)}" value="${escapeHtml(ins.capacidadOcupada)}" required />
          <button type="submit" class="btn btn--accent">Finalizar ruta</button>
        </form>
      </article>`
      )
      .join('');

    document.getElementById('tablaRutas').innerHTML = resto.length
      ? resto
          .map(
            (r) => `
        <tr>
          <td>${escapeHtml(r.codigo)}</td>
          <td>${escapeHtml(r.tipo)}</td>
          <td>${escapeHtml(r.tipoResiduo)}</td>
          <td>${escapeHtml(r.matricula)}</td>
          <td>${r.cuadrilleros.map((c) => escapeHtml(c.nombre)).join(', ')}</td>
          <td>${escapeHtml(r.estado === 'Programada' ? r.proximoInicio : r.fechaInicio)}</td>
          <td>No</td>
          <td><span class="status-chip status-chip--${claseEstado[r.estado] ?? ''}">${escapeHtml(r.estado)}</span></td>
        </tr>`
          )
          .join('')
      : '<tr><td colspan="8">No hay otras rutas con destino a tu instalación.</td></tr>';
  }

  async function cargarRutas() {
    try {
      state.rutas = await llamarApi(`${apiRutas}?accion=recepcion`);
    } catch (err) {
      console.error(err);
      state.rutas = [];
    }
    renderRecepcion();
    renderResumen();
  }

  function initRecepcion() {
    document.getElementById('filtroMatricula').addEventListener('input', renderRecepcion);

    document.getElementById('listaRecepcion').addEventListener('submit', async (e) => {
      const form = e.target.closest('[data-finalizar]');
      if (!form) return;
      e.preventDefault();
      const idRuta = Number(form.dataset.finalizar);
      const ruta = state.rutas.find((r) => r.id === idRuta);
      const capacidadOcupada = Number(form.querySelector('input').value);
      const maximo = ocupacionMaxima(state.instalacion);
      if (capacidadOcupada < 0 || capacidadOcupada > maximo) {
        alert(`La capacidad ocupada debe estar entre 0 y ${maximo} (capacidad total más la tolerancia).`);
        return;
      }
      if (!confirm(`¿Finalizar ${ruta.codigo} del camión ${ruta.matricula} y registrar ${capacidadOcupada} como capacidad ocupada?`)) return;
      try {
        aplicarInstalacion(await enviarJson(`${apiRutas}?accion=finalizar`, { idRuta, capacidadOcupada }));
        mostrarExito(document.getElementById('recepcionExito'), `✓ ${ruta.codigo} finalizada. El camión ${ruta.matricula} quedó "No disponible".`);
        if (state.instalacion.advertencia) alert(state.instalacion.advertencia);
        cargarRutas();
      } catch (err) {
        alert('No se pudo finalizar la ruta: ' + err.message);
      }
    });
  }

  // Camiones (RF-CAM-02): consulta por matrícula
  function initCamiones() {
    document.getElementById('formCamion').addEventListener('submit', async (e) => {
      e.preventDefault();
      const matricula = document.getElementById('buscarMatricula').value.replace(/[\s-]/g, '').toUpperCase();
      const tabla = document.getElementById('tablaCamiones');
      try {
        const camiones = await llamarApi(`${apiCamiones}?matricula=${encodeURIComponent(matricula)}`);
        tabla.innerHTML = camiones.length
          ? camiones
              .map(
                (c) => `
          <tr>
            <td><strong>${escapeHtml(c.matricula)}</strong></td>
            <td>${escapeHtml(c.estado)}</td>
            <td>${escapeHtml(c.tipoCarga)}</td>
            <td>${escapeHtml(c.capacidadCarga)}</td>
            <td>${c.capacidadTripulacion}</td>
            <td>${escapeHtml(c.capacidadCombustible ?? '—')}</td>
            <td>${escapeHtml([c.marca, c.modelo].filter(Boolean).join(' ') || '—')}</td>
            <td>${c.anio ?? '—'}</td>
            <td>${c.idRutaUltima ? `RUTA-${String(c.idRutaUltima).padStart(2, '0')}` : '—'}</td>
          </tr>`
              )
              .join('')
          : '<tr><td colspan="9">No se encontró ningún camión con esa matrícula.</td></tr>';
      } catch (err) {
        tabla.innerHTML = `<tr><td colspan="9">${escapeHtml(err.message)}</td></tr>`;
      }
    });
  }

  // Navegación entre vistas
  function initNav() {
    const botones = document.querySelectorAll('.dash__nav-item');
    const vistas = document.querySelectorAll('.view');
    botones.forEach((btn) => {
      btn.addEventListener('click', () => {
        botones.forEach((b) => b.classList.toggle('is-active', b === btn));
        vistas.forEach((v) => v.classList.toggle('is-active', v.dataset.view === btn.dataset.view));
      });
    });
  }

  // Menú de cuenta
  function initMenuCuenta() {
    const menu = document.getElementById('accountMenu');
    const trigger = document.getElementById('accountTrigger');
    trigger.addEventListener('click', () => {
      const abierto = menu.classList.toggle('is-open');
      trigger.setAttribute('aria-expanded', String(abierto));
    });
    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target)) {
        menu.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Sidebar: colapso a íconos en escritorio y panel deslizante en móvil
  function initSidebar() {
    const layout = document.getElementById('dashLayout');
    const sidebar = document.getElementById('dashSidebar');
    const btnColapsar = document.getElementById('sidebarCollapseBtn');
    const toggle = document.getElementById('sidebarMobileToggle');
    const overlay = document.getElementById('dashOverlay');

    function colapsar(colapsado) {
      sidebar.classList.toggle('is-collapsed', colapsado);
      layout.classList.toggle('is-sidebar-collapsed', colapsado);
      document.body.classList.toggle('sidebar-collapsed', colapsado);
      btnColapsar.setAttribute('aria-expanded', String(!colapsado));
    }
    colapsar(localStorage.getItem('sidebarCollapsed') === 'true');
    btnColapsar.addEventListener('click', () => {
      const colapsado = !sidebar.classList.contains('is-collapsed');
      colapsar(colapsado);
      localStorage.setItem('sidebarCollapsed', colapsado);
    });

    function cerrar() {
      sidebar.classList.remove('is-open');
      overlay.classList.remove('is-visible');
      toggle.setAttribute('aria-expanded', 'false');
    }
    toggle.addEventListener('click', () => {
      const abierto = sidebar.classList.toggle('is-open');
      overlay.classList.toggle('is-visible', abierto);
      toggle.setAttribute('aria-expanded', String(abierto));
    });
    overlay.addEventListener('click', cerrar);
    sidebar.querySelectorAll('.dash__nav-item').forEach((btn) => btn.addEventListener('click', cerrar));
  }

  // Menú móvil del header
  function initNavMovil() {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    toggle.addEventListener('click', () => {
      const abierto = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(abierto));
    });
  }

  // Modo oscuro, compartido con el resto del sitio
  function initModoOscuro() {
    const btn = document.getElementById('toggle-theme');
    const actualizar = () => {
      btn.textContent = document.body.classList.contains('dark-mode') ? 'Modo claro' : 'Modo oscuro';
    };
    if (localStorage.getItem('darkMode') === 'true') document.body.classList.add('dark-mode');
    actualizar();
    btn.addEventListener('click', () => {
      document.body.classList.toggle('dark-mode');
      localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
      actualizar();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initModoOscuro();
    initNav();
    initMenuCuenta();
    initSidebar();
    initNavMovil();
    initOcupacion();
    initMaquinaria();
    initRecepcion();
    initCamiones();
    cargarPerfil();
    cargarInstalacion();
    cargarRutas();
  });
})();
