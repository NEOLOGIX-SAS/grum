(function () {
  'use strict';

  const apiUsuarios = '../../scripts/apis/usuarios.php';
  const apiRutas = '../../scripts/apis/rutas.php';
  const apiIncidencias = '../../scripts/apis/incidencias.php';
  const apiContenedores = '../../scripts/apis/contenedores.php';
  const apiInstalaciones = '../../scripts/apis/instalaciones.php';
  const urlLogin = '../../inicio/vista/signin.php';

  const state = { rutas: [], incidencias: [], instalaciones: [] };

  // clases del chip según el estado de la ruta o de la incidencia
  const claseEstado = {
    Programada: 'recibido',
    'En curso': 'revision',
    Finalizada: 'resuelto',
    Abierta: 'recibido',
    Resuelta: 'resuelto',
    Cancelada: '',
  };
  const pasoEstado = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };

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

  function formatoTiempo(minutos) {
    if (minutos === null) return '';
    if (minutos < 60) return `${minutos} min`;
    if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
    return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
  }

  // fecha y hora local actual en el formato de los campos datetime-local
  function ahoraLocal() {
    const ahora = new Date();
    return new Date(ahora.getTime() - ahora.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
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

  // Resumen
  function avisosRutas() {
    const avisos = [];
    state.rutas.forEach((r) => {
      // RF-INS-03: la ruta no puede iniciarse si su destino no está activo
      if (r.estado === 'Programada' && r.estadoInstalacion !== 'Activa') {
        avisos.push(`${r.codigo} no puede iniciarse: la instalación de destino está "${r.estadoInstalacion}".`);
      } else if (r.atrasada) {
        avisos.push(`${r.codigo} no se inició y su hora de inicio (${r.proximoInicio}) ya pasó.`);
      }
      if (r.puedeLiberarCamion) {
        avisos.push(`${r.codigo} terminó: cuando dejen de usar el camión ${r.matricula}, cambialo a "Disponible".`);
      }
    });
    return avisos;
  }

  function renderResumen() {
    const enCurso = state.rutas.filter((r) => r.estado === 'En curso').length;
    const programadas = state.rutas.filter((r) => r.estado === 'Programada').length;
    const pendientes = state.incidencias.filter((i) => i.estado === 'Abierta' || i.estado === 'En curso').length;
    const resueltas = state.incidencias.filter((i) => i.estado === 'Resuelta').length;

    const tarjetas = [
      { label: 'Rutas en curso', value: enCurso, accent: enCurso > 0 },
      { label: 'Rutas programadas', value: programadas },
      { label: 'Incidencias pendientes', value: pendientes, accent: pendientes > 0 },
      { label: 'Incidencias resueltas', value: resueltas },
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

    document.getElementById('avisosResumen').innerHTML = avisosRutas()
      .map((a) => `<p class="mapa-aviso">${escapeHtml(a)}</p>`)
      .join('');

    const proximas = state.rutas.filter((r) => r.estado !== 'Finalizada').slice(0, 3);
    document.getElementById('rutasPreview').innerHTML = proximas.length
      ? proximas.map((r) => rutaHtml(r, false)).join('')
      : '<p>No tenés rutas en curso ni programadas.</p>';

    document.getElementById('rutasBadge').textContent = enCurso + programadas;
    document.getElementById('incidenciasBadge').textContent = pendientes;
  }

  // Rutas (RF-RUT-02: datos necesarios y opcionales de la ruta)
  function rutaHtml(r, conAcciones) {
    const cuadrilla = r.cuadrilleros
      .map((c) => `${escapeHtml(c.nombre)}${c.esCoordinador ? ' (coordinador)' : ''}`)
      .join(', ');
    const asignacion =
      r.idIncidencia !== null
        ? `<b>Incidencia:</b> #${r.idIncidencia} · ${escapeHtml(r.motivoIncidencia)} (${escapeHtml(r.estadoIncidencia)}) en el contenedor #${r.contenedores[0]?.id ?? '—'}`
        : `<b>Contenedores en orden de visita (${r.contenedores.length}):</b> ${r.contenedores.map((c) => `#${c.id}`).join(' → ')}`;
    const inicio =
      r.estado === 'Programada' && r.proximoInicio !== r.fechaInicio
        ? `${escapeHtml(r.fechaInicio)} · <b>Próximo inicio:</b> ${escapeHtml(r.proximoInicio)}`
        : escapeHtml(r.fechaInicio);
    const fin = r.ultimaFinalizacion ? ` · <b>Última finalización:</b> ${escapeHtml(r.ultimaFinalizacion)}` : '';
    const bloqueo =
      conAcciones && r.estado === 'Programada' && r.bloqueoInicio
        ? `<p class="incident-card__meta">${escapeHtml(r.bloqueoInicio)}</p>`
        : '';

    let acciones = '';
    if (conAcciones) {
      const botones = [`<button type="button" class="btn btn--ghost" data-mapa="${r.id}">Ver en el mapa</button>`];
      if (r.esCoordinador && r.estado === 'Programada') {
        const atributos = r.bloqueoInicio ? `disabled title="${escapeHtml(r.bloqueoInicio)}"` : '';
        botones.push(`<button type="button" class="btn btn--accent" data-iniciar="${r.id}" ${atributos}>Iniciar ruta</button>`);
      }
      if (r.puedeLiberarCamion) {
        botones.push(`<button type="button" class="btn btn--ghost" data-liberar="${r.id}">Dejar camión disponible</button>`);
      }
      acciones = `<div class="incident-card__admin-actions">${botones.join('')}</div>`;
    }

    return `
      <article class="incident-card">
        <div class="incident-card__top">
          <div>
            <div class="incident-card__type">${escapeHtml(r.codigo)} · ${escapeHtml(r.tipo)}</div>
            <div class="incident-card__meta">${escapeHtml(r.tipoResiduo)} · Camión ${escapeHtml(r.matricula)} (${escapeHtml(r.estadoCamion)}) · Destino: ${escapeHtml(r.instalacion)}</div>
          </div>
          <span class="status-chip status-chip--${claseEstado[r.estado] ?? ''}">${escapeHtml(r.atrasada ? 'Atrasada' : r.estado)}</span>
        </div>
        <p class="incident-card__desc">
          <b>Inicio:</b> ${inicio} · <b>Frecuencia:</b> ${escapeHtml(r.dias || 'Sin frecuencia')}${fin}<br />
          <b>Cuadrilla:</b> ${cuadrilla}<br />
          ${asignacion}
        </p>
        ${bloqueo}
        ${acciones}
      </article>`;
  }

  function renderRutas() {
    const lista = document.getElementById('listaRutas');
    document.getElementById('rutasVacio').classList.toggle('is-visible', !state.rutas.length);
    lista.innerHTML = state.rutas.map((r) => rutaHtml(r, true)).join('');
  }

  async function cargarRutas() {
    try {
      state.rutas = await llamarApi(`${apiRutas}?accion=asignadas`);
    } catch (err) {
      console.error(err);
      state.rutas = [];
    }
    renderRutas();
    renderRecogida();
  }

  function initRutas() {
    document.getElementById('listaRutas').addEventListener('click', async (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;

      if (btn.dataset.mapa) {
        const ruta = state.rutas.find((r) => r.id === Number(btn.dataset.mapa));
        document.dispatchEvent(new CustomEvent('ruta:ver', { detail: ruta }));
        document.getElementById('mapaRuta').scrollIntoView({ behavior: 'smooth' });
        return;
      }

      const idRuta = Number(btn.dataset.iniciar || btn.dataset.liberar);
      const ruta = state.rutas.find((r) => r.id === idRuta);
      try {
        if (btn.dataset.iniciar) {
          if (!confirm(`¿Iniciar ${ruta.codigo}? La cuadrilla pasa a estar trabajando y el camión ${ruta.matricula} en circulación.`)) return;
          await enviarJson(`${apiRutas}?accion=iniciar`, { idRuta });
        } else {
          if (!confirm(`¿Cambiar el camión ${ruta.matricula} a "Disponible"?`)) return;
          await enviarJson(`${apiRutas}?accion=liberar-camion`, { idRuta });
        }
        cargarTodo();
      } catch (err) {
        alert('No se pudo completar la acción: ' + err.message);
      }
    });
  }

  // Incidencias (RF-INC-02, RF-INC-04)
  function incidenciaHtml(inc) {
    const paso = pasoEstado[inc.estado] || 0;
    const ruta = state.rutas.find((r) => r.idIncidencia === inc.id);
    const tiempo =
      inc.minutos === null ? '' : ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${formatoTiempo(inc.minutos)}`;
    const resolucion = inc.fechaResolucion ? ` · resuelta el ${escapeHtml(inc.fechaResolucion)}` : '';
    const rutaTexto = ruta ? ` · ${escapeHtml(ruta.codigo)} (${escapeHtml(ruta.estado)})` : '';
    // solo se resuelve con la ruta de resolución en curso
    const acciones =
      inc.estado === 'En curso' && ruta?.iniciada
        ? `<div class="incident-card__admin-actions">
             <button type="button" class="btn btn--accent" data-resolver="${inc.id}">Marcar como resuelta</button>
           </div>`
        : '';

    return `
      <article class="incident-card">
        <div class="incident-card__top">
          <div>
            <div class="incident-card__type">${escapeHtml(inc.motivo)}</div>
            <div class="incident-card__meta">#${inc.id} · Contenedor ${inc.idContenedor} · ${escapeHtml(inc.fecha)}${resolucion}${tiempo}${rutaTexto}</div>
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

  function renderIncidencias() {
    document.getElementById('incidenciasVacio').classList.toggle('is-visible', !state.incidencias.length);
    document.getElementById('listaIncidencias').innerHTML = state.incidencias.map(incidenciaHtml).join('');
  }

  async function cargarIncidencias() {
    try {
      state.incidencias = await llamarApi(`${apiIncidencias}?accion=asignadas`);
    } catch (err) {
      console.error(err);
      state.incidencias = [];
    }
    renderIncidencias();
  }

  function initIncidencias() {
    document.getElementById('listaIncidencias').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-resolver]');
      if (!btn || !confirm(`¿Marcar la incidencia #${btn.dataset.resolver} como resuelta?`)) return;
      try {
        await enviarJson(`${apiIncidencias}?accion=resolver`, { idIncidencia: Number(btn.dataset.resolver) });
        cargarTodo();
      } catch (err) {
        alert('No se pudo resolver la incidencia: ' + err.message);
      }
    });
  }

  // Recogida de contenedores (RF-CON-02): solo los de las rutas en curso
  function renderRecogida() {
    const tabla = document.getElementById('tablaRecogida');
    const enCurso = state.rutas.filter((r) => r.iniciada);
    const ahora = ahoraLocal();
    const filas = enCurso.flatMap((r) =>
      r.contenedores.map(
        (c) => `
        <tr>
          <td>${escapeHtml(r.codigo)}</td>
          <td>${c.orden}</td>
          <td><strong>#${c.id}</strong></td>
          <td>${escapeHtml(c.latitud)}, ${escapeHtml(c.longitud)}</td>
          <td>${c.ultimaRecogida ? escapeHtml(c.ultimaRecogida) : 'Sin registrar'}</td>
          <td><input type="datetime-local" data-fecha="${c.id}" value="${ahora}" max="${ahora}" aria-label="Fecha de recogida del contenedor ${c.id}" /></td>
          <td><button type="button" class="btn btn--ghost" data-recoger="${c.id}">Registrar</button></td>
        </tr>`
      )
    );
    tabla.innerHTML = filas.length ? filas.join('') : '<tr><td colspan="7">No tenés rutas en curso.</td></tr>';
  }

  function initRecogida() {
    document.getElementById('tablaRecogida').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-recoger]');
      if (!btn) return;
      const idContenedor = Number(btn.dataset.recoger);
      const fecha = btn.closest('tr').querySelector('[data-fecha]').value;
      if (!fecha) {
        alert('Indicá la fecha y hora de recogida.');
        return;
      }
      if (fecha > ahoraLocal()) {
        alert('La fecha de recogida no puede ser futura.');
        return;
      }
      try {
        const resultado = await enviarJson(`${apiContenedores}?accion=recogida`, { idContenedor, fecha });
        mostrarExito(document.getElementById('recogidaExito'), `✓ Recogida del contenedor #${idContenedor} registrada (${resultado.ultimaRecogida}).`);
        cargarRutas();
      } catch (err) {
        alert('No se pudo registrar la recogida: ' + err.message);
      }
    });
  }

  // Instalaciones (RF-INS-02)
  async function cargarInstalaciones() {
    const tabla = document.getElementById('tablaInstalaciones');
    try {
      state.instalaciones = await llamarApi(`${apiInstalaciones}?accion=consulta`);
      tabla.innerHTML = state.instalaciones.length
        ? state.instalaciones
            .map((i) => {
              const porcentaje = Math.round((Number(i.capacidadOcupada) / Number(i.capacidadTotal)) * 100);
              return `
        <tr>
          <td>${escapeHtml(i.nombre)}</td>
          <td>${escapeHtml(i.latitud)}, ${escapeHtml(i.longitud)}</td>
          <td>${escapeHtml(i.tiposResiduo || '—')}</td>
          <td>${escapeHtml(i.capacidadTotal)}</td>
          <td>${escapeHtml(i.capacidadOcupada)} (${porcentaje}%)</td>
          <td>${escapeHtml(i.tolerancia)}</td>
        </tr>`;
            })
            .join('')
        : '<tr><td colspan="6">No hay instalaciones registradas.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="6">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  async function cargarTodo() {
    await Promise.all([cargarRutas(), cargarIncidencias()]);
    // las incidencias muestran su ruta, así que se vuelven a pintar con las rutas ya cargadas
    renderIncidencias();
    renderResumen();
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
    initRutas();
    initIncidencias();
    initRecogida();
    cargarPerfil();
    cargarTodo();
    cargarInstalaciones();
  });
})();
