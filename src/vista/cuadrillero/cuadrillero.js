(function () {
  'use strict';

  const API_USUARIOS = '../../scripts/apis/usuarios.php';
  const API_RUTAS = '../../scripts/apis/rutas.php';
  const API_INCIDENCIAS = '../../scripts/apis/incidencias.php';
  const API_CONTENEDORES = '../../scripts/apis/contenedores.php';
  const API_INSTALACIONES = '../../scripts/apis/instalaciones.php';
  const URL_LOGIN = '../../inicio/vista/signin.php';

  const cuadrillero = { rutas: [], incidencias: [], instalaciones: [] };

  // clases del chip según el estado de la ruta o de la incidencia
  const CLASE_ESTADO = {
    Programada: 'recibido',
    'En curso': 'revision',
    Finalizada: 'resuelto',
    Abierta: 'recibido',
    Resuelta: 'resuelto',
    Cancelada: '',
  };
  const PASO_ESTADO = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };

  function escaparHtml(texto) {
    const elemento = document.createElement('div');
    elemento.textContent = texto ?? '';
    return elemento.innerHTML;
  }

  function obtenerIniciales(nombre) {
    return nombre
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((p) => p[0].toUpperCase())
      .join('');
  }

  function formatearTiempo(minutos) {
    if (minutos === null) return '';
    if (minutos < 60) return `${minutos} min`;
    if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
    return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
  }

  // fecha y hora local actual en el formato de los campos datetime-local
  function obtenerAhoraLocal() {
    const ahora = new Date();
    return new Date(ahora.getTime() - ahora.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
  }

  function mostrarExito(elemento, texto) {
    elemento.textContent = texto;
    elemento.classList.add('is-visible');
    window.clearTimeout(elemento.temporizadorOcultar);
    elemento.temporizadorOcultar = window.setTimeout(() => elemento.classList.remove('is-visible'), 3200);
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

  const enviarJson = (url, datos) =>
    llamarApi(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    });

  // encabezado y panel lateral
  async function cargarPerfil() {
    try {
      const perfil = await llamarApi(API_USUARIOS);
      const ini = obtenerIniciales(perfil.nombre);
      document.getElementById('headerAvatar').textContent = ini;
      document.getElementById('sidebarAvatar').textContent = ini;
      document.getElementById('headerName').textContent = perfil.nombre;
      document.getElementById('sidebarName').textContent = perfil.nombre;
      document.getElementById('greetName').textContent = perfil.nombre.split(' ')[0];
    } catch (error) {
      console.error(error);
    }
  }

  // resumen
  function obtenerAvisosRutas() {
    const avisos = [];
    cuadrillero.rutas.forEach((r) => {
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

  function mostrarResumen() {
    const enCurso = cuadrillero.rutas.filter((r) => r.estado === 'En curso').length;
    const programadas = cuadrillero.rutas.filter((r) => r.estado === 'Programada').length;
    const pendientes = cuadrillero.incidencias.filter((i) => i.estado === 'Abierta' || i.estado === 'En curso').length;
    const resueltas = cuadrillero.incidencias.filter((i) => i.estado === 'Resuelta').length;

    const tarjetas = [
      { etiqueta: 'Rutas en curso', valor: enCurso, destacada: enCurso > 0 },
      { etiqueta: 'Rutas programadas', valor: programadas },
      { etiqueta: 'Incidencias pendientes', valor: pendientes, destacada: pendientes > 0 },
      { etiqueta: 'Incidencias resueltas', valor: resueltas },
    ];
    document.getElementById('statsGrid').innerHTML = tarjetas
      .map(
        (t) => `
        <div class="stat-card">
          <div class="stat-card__label">${t.etiqueta}</div>
          <div class="stat-card__value${t.destacada ? ' is-accent' : ''}">${t.valor}</div>
        </div>`
      )
      .join('');

    document.getElementById('avisosResumen').innerHTML = obtenerAvisosRutas()
      .map((a) => `<p class="mapa-aviso">${escaparHtml(a)}</p>`)
      .join('');

    const proximas = cuadrillero.rutas.filter((r) => r.estado !== 'Finalizada').slice(0, 3);
    document.getElementById('rutasPreview').innerHTML = proximas.length
      ? proximas.map((r) => generarTarjetaRuta(r, false)).join('')
      : '<p>No tenés rutas en curso ni programadas.</p>';

    document.getElementById('rutasBadge').textContent = enCurso + programadas;
    document.getElementById('incidenciasBadge').textContent = pendientes;
  }

  // rutas (RF-RUT-02: datos necesarios y opcionales de la ruta)
  function generarTarjetaRuta(r, conAcciones) {
    const cuadrilla = r.cuadrilleros
      .map((c) => `${escaparHtml(c.nombre)}${c.esCoordinador ? ' (coordinador)' : ''}`)
      .join(', ');
    const asignacion =
      r.idIncidencia !== null
        ? `<b>Incidencia:</b> #${r.idIncidencia} · ${escaparHtml(r.motivoIncidencia)} (${escaparHtml(r.estadoIncidencia)}) en el contenedor #${r.contenedores[0]?.id ?? '—'}`
        : `<b>Contenedores en orden de visita (${r.contenedores.length}):</b> ${r.contenedores.map((c) => `#${c.id}`).join(' → ')}`;
    const inicio =
      r.estado === 'Programada' && r.proximoInicio !== r.fechaInicio
        ? `${escaparHtml(r.fechaInicio)} · <b>Próximo inicio:</b> ${escaparHtml(r.proximoInicio)}`
        : escaparHtml(r.fechaInicio);
    const fin = r.ultimaFinalizacion ? ` · <b>Última finalización:</b> ${escaparHtml(r.ultimaFinalizacion)}` : '';
    const bloqueo =
      conAcciones && r.estado === 'Programada' && r.bloqueoInicio
        ? `<p class="incident-card__meta">${escaparHtml(r.bloqueoInicio)}</p>`
        : '';

    let acciones = '';
    if (conAcciones) {
      const botones = [`<button type="button" class="btn btn--ghost" data-mapa="${r.id}">Ver en el mapa</button>`];
      if (r.esCoordinador && r.estado === 'Programada') {
        const atributos = r.bloqueoInicio ? `disabled title="${escaparHtml(r.bloqueoInicio)}"` : '';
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
            <div class="incident-card__type">${escaparHtml(r.codigo)} · ${escaparHtml(r.tipo)}</div>
            <div class="incident-card__meta">${escaparHtml(r.tipoResiduo)} · Camión ${escaparHtml(r.matricula)} (${escaparHtml(r.estadoCamion)}) · Destino: ${escaparHtml(r.instalacion)}</div>
          </div>
          <span class="status-chip status-chip--${CLASE_ESTADO[r.estado] ?? ''}">${escaparHtml(r.atrasada ? 'Atrasada' : r.estado)}</span>
        </div>
        <p class="incident-card__desc">
          <b>Inicio:</b> ${inicio} · <b>Frecuencia:</b> ${escaparHtml(r.dias || 'Sin frecuencia')}${fin}<br />
          <b>Cuadrilla:</b> ${cuadrilla}<br />
          ${asignacion}
        </p>
        ${bloqueo}
        ${acciones}
      </article>`;
  }

  function mostrarRutas() {
    const lista = document.getElementById('listaRutas');
    document.getElementById('rutasVacio').classList.toggle('is-visible', !cuadrillero.rutas.length);
    lista.innerHTML = cuadrillero.rutas.map((r) => generarTarjetaRuta(r, true)).join('');
  }

  async function cargarRutas() {
    try {
      cuadrillero.rutas = await llamarApi(`${API_RUTAS}?accion=asignadas`);
    } catch (error) {
      console.error(error);
      cuadrillero.rutas = [];
    }
    mostrarRutas();
    mostrarRecogida();
  }

  function iniciarRutas() {
    document.getElementById('listaRutas').addEventListener('click', async (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;

      if (btn.dataset.mapa) {
        const ruta = cuadrillero.rutas.find((r) => r.id === Number(btn.dataset.mapa));
        document.dispatchEvent(new CustomEvent('ruta:ver', { detail: ruta }));
        document.getElementById('mapaRuta').scrollIntoView({ behavior: 'smooth' });
        return;
      }

      const idRuta = Number(btn.dataset.iniciar || btn.dataset.liberar);
      const ruta = cuadrillero.rutas.find((r) => r.id === idRuta);
      try {
        if (btn.dataset.iniciar) {
          if (!confirm(`¿Iniciar ${ruta.codigo}? La cuadrilla pasa a estar trabajando y el camión ${ruta.matricula} en circulación.`)) return;
          await enviarJson(`${API_RUTAS}?accion=iniciar`, { idRuta });
        } else {
          if (!confirm(`¿Cambiar el camión ${ruta.matricula} a "Disponible"?`)) return;
          await enviarJson(`${API_RUTAS}?accion=liberar-camion`, { idRuta });
        }
        cargarTodo();
      } catch (error) {
        alert('No se pudo completar la acción: ' + error.message);
      }
    });
  }

  // incidencias (RF-INC-02, RF-INC-04)
  function generarTarjetaIncidencia(inc) {
    const paso = PASO_ESTADO[inc.estado] || 0;
    const ruta = cuadrillero.rutas.find((r) => r.idIncidencia === inc.id);
    const tiempo =
      inc.minutos === null ? '' : ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${formatearTiempo(inc.minutos)}`;
    const resolucion = inc.fechaResolucion ? ` · resuelta el ${escaparHtml(inc.fechaResolucion)}` : '';
    const rutaTexto = ruta ? ` · ${escaparHtml(ruta.codigo)} (${escaparHtml(ruta.estado)})` : '';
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
            <div class="incident-card__type">${escaparHtml(inc.motivo)}</div>
            <div class="incident-card__meta">#${inc.id} · Contenedor ${inc.idContenedor} · ${escaparHtml(inc.fecha)}${resolucion}${tiempo}${rutaTexto}</div>
          </div>
          <span class="status-chip status-chip--${CLASE_ESTADO[inc.estado] ?? ''}">${escaparHtml(inc.estado)}</span>
        </div>
        <p class="incident-card__desc">${escaparHtml(inc.descripcion)}</p>
        <div class="status-track" aria-hidden="true">
          <span class="status-track__step ${paso >= 1 ? 'is-done' : ''}"></span>
          <span class="status-track__step ${paso >= 2 ? 'is-done' : ''}"></span>
          <span class="status-track__step ${paso >= 3 ? 'is-done' : ''}"></span>
        </div>
        ${acciones}
      </article>`;
  }

  function mostrarIncidencias() {
    document.getElementById('incidenciasVacio').classList.toggle('is-visible', !cuadrillero.incidencias.length);
    document.getElementById('listaIncidencias').innerHTML = cuadrillero.incidencias.map(generarTarjetaIncidencia).join('');
  }

  async function cargarIncidencias() {
    try {
      cuadrillero.incidencias = await llamarApi(`${API_INCIDENCIAS}?accion=asignadas`);
    } catch (error) {
      console.error(error);
      cuadrillero.incidencias = [];
    }
    mostrarIncidencias();
  }

  function iniciarIncidencias() {
    document.getElementById('listaIncidencias').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-resolver]');
      if (!btn || !confirm(`¿Marcar la incidencia #${btn.dataset.resolver} como resuelta?`)) return;
      try {
        await enviarJson(`${API_INCIDENCIAS}?accion=resolver`, { idIncidencia: Number(btn.dataset.resolver) });
        cargarTodo();
      } catch (error) {
        alert('No se pudo resolver la incidencia: ' + error.message);
      }
    });
  }

  // recogida de contenedores (RF-CON-02): solo los de las rutas en curso
  function mostrarRecogida() {
    const tabla = document.getElementById('tablaRecogida');
    const enCurso = cuadrillero.rutas.filter((r) => r.iniciada);
    const ahora = obtenerAhoraLocal();
    const filas = enCurso.flatMap((r) =>
      r.contenedores.map(
        (c) => `
        <tr>
          <td>${escaparHtml(r.codigo)}</td>
          <td>${c.orden}</td>
          <td><strong>#${c.id}</strong></td>
          <td>${escaparHtml(c.latitud)}, ${escaparHtml(c.longitud)}</td>
          <td>${c.ultimaRecogida ? escaparHtml(c.ultimaRecogida) : 'Sin registrar'}</td>
          <td><input type="datetime-local" data-fecha="${c.id}" value="${ahora}" max="${ahora}" aria-label="Fecha de recogida del contenedor ${c.id}" /></td>
          <td><button type="button" class="btn btn--ghost" data-recoger="${c.id}">Registrar</button></td>
        </tr>`
      )
    );
    tabla.innerHTML = filas.length ? filas.join('') : '<tr><td colspan="7">No tenés rutas en curso.</td></tr>';
  }

  function iniciarRecogida() {
    document.getElementById('tablaRecogida').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-recoger]');
      if (!btn) return;
      const idContenedor = Number(btn.dataset.recoger);
      const fecha = btn.closest('tr').querySelector('[data-fecha]').value;
      if (!fecha) {
        alert('Indicá la fecha y hora de recogida.');
        return;
      }
      if (fecha > obtenerAhoraLocal()) {
        alert('La fecha de recogida no puede ser futura.');
        return;
      }
      try {
        const resultado = await enviarJson(`${API_CONTENEDORES}?accion=recogida`, { idContenedor, fecha });
        mostrarExito(document.getElementById('recogidaExito'), `✓ Recogida del contenedor #${idContenedor} registrada (${resultado.ultimaRecogida}).`);
        cargarRutas();
      } catch (error) {
        alert('No se pudo registrar la recogida: ' + error.message);
      }
    });
  }

  // instalaciones (RF-INS-02)
  async function cargarInstalaciones() {
    const tabla = document.getElementById('tablaInstalaciones');
    try {
      cuadrillero.instalaciones = await llamarApi(`${API_INSTALACIONES}?accion=consulta`);
      tabla.innerHTML = cuadrillero.instalaciones.length
        ? cuadrillero.instalaciones
            .map((i) => {
              const porcentaje = Math.round((Number(i.capacidadOcupada) / Number(i.capacidadTotal)) * 100);
              return `
        <tr>
          <td>${escaparHtml(i.nombre)}</td>
          <td>${escaparHtml(i.latitud)}, ${escaparHtml(i.longitud)}</td>
          <td>${escaparHtml(i.tiposResiduo || '—')}</td>
          <td>${escaparHtml(i.capacidadTotal)}</td>
          <td>${escaparHtml(i.capacidadOcupada)} (${porcentaje}%)</td>
          <td>${escaparHtml(i.tolerancia)}</td>
        </tr>`;
            })
            .join('')
        : '<tr><td colspan="6">No hay instalaciones registradas.</td></tr>';
    } catch (error) {
      tabla.innerHTML = `<tr><td colspan="6">${escaparHtml(error.message)}</td></tr>`;
    }
  }

  async function cargarTodo() {
    await Promise.all([cargarRutas(), cargarIncidencias()]);
    // las incidencias muestran su ruta, así que se vuelven a pintar con las rutas ya cargadas
    mostrarIncidencias();
    mostrarResumen();
  }

  // navegación entre vistas
  function iniciarNav() {
    const botones = document.querySelectorAll('.dash__nav-item');
    const vistas = document.querySelectorAll('.view');
    botones.forEach((btn) => {
      btn.addEventListener('click', () => {
        botones.forEach((b) => b.classList.toggle('is-active', b === btn));
        vistas.forEach((v) => v.classList.toggle('is-active', v.dataset.view === btn.dataset.view));
      });
    });
  }

  // menú de cuenta
  function iniciarMenuCuenta() {
    const menu = document.getElementById('accountMenu');
    const btnMenuCuenta = document.getElementById('accountTrigger');
    btnMenuCuenta.addEventListener('click', () => {
      const abierto = menu.classList.toggle('is-open');
      btnMenuCuenta.setAttribute('aria-expanded', String(abierto));
    });
    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target)) {
        menu.classList.remove('is-open');
        btnMenuCuenta.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // panel lateral: colapso a íconos en escritorio y panel deslizante en móvil
  function iniciarSidebar() {
    const layout = document.getElementById('dashLayout');
    const sidebar = document.getElementById('dashSidebar');
    const btnColapsar = document.getElementById('sidebarCollapseBtn');
    const btnMenuMovil = document.getElementById('sidebarMobileToggle');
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
      btnMenuMovil.setAttribute('aria-expanded', 'false');
    }
    btnMenuMovil.addEventListener('click', () => {
      const abierto = sidebar.classList.toggle('is-open');
      overlay.classList.toggle('is-visible', abierto);
      btnMenuMovil.setAttribute('aria-expanded', String(abierto));
    });
    overlay.addEventListener('click', cerrar);
    sidebar.querySelectorAll('.dash__nav-item').forEach((btn) => btn.addEventListener('click', cerrar));
  }

  // menú móvil del encabezado
  function iniciarNavMovil() {
    const btnNav = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    btnNav.addEventListener('click', () => {
      const abierto = nav.classList.toggle('is-open');
      btnNav.setAttribute('aria-expanded', String(abierto));
    });
  }

  // modo oscuro, compartido con el resto del sitio
  function iniciarModoOscuro() {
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
    iniciarModoOscuro();
    iniciarNav();
    iniciarMenuCuenta();
    iniciarSidebar();
    iniciarNavMovil();
    iniciarRutas();
    iniciarIncidencias();
    iniciarRecogida();
    cargarPerfil();
    cargarTodo();
    cargarInstalaciones();
  });
})();
