(function () {
  'use strict';

  // Estado en memoria
  const state = {
    admin: {
      name: 'Administrador',
    },
    totalEmpleados: 0,
    crews: [
      { id: 'CU-01', name: 'Cuadrilla Centro 1', members: 3, active: true },
      { id: 'CU-02', name: 'Cuadrilla Pocitos 1', members: 4, active: true },
    ],
    trucks: [],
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
    incidents: [],
  };

  let crewCounter = 2;
  let routeCounter = 1;

  // Utilidades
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

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  // Header / sidebar
  function renderAdminSummary() {
    const ini = initials(state.admin.name);
    document.getElementById('headerAvatar').textContent = ini;
    document.getElementById('sidebarAvatar').textContent = ini;
    document.getElementById('headerName').textContent = state.admin.name;
    document.getElementById('sidebarName').textContent = state.admin.name;
    document.getElementById('greetName').textContent = state.admin.name.split(' ')[0];
  }

  // Navegación entre vistas principales
  function initNav() {
    const buttons = document.querySelectorAll('.dash__nav-item');
    const views = document.querySelectorAll('.view');

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => setActiveView(btn.dataset.view));
    });

    function setActiveView(name) {
      buttons.forEach((b) => b.classList.toggle('is-active', b.dataset.view === name));
      views.forEach((v) => v.classList.toggle('is-active', v.dataset.view === name));
    }
  }

  // Sub-navegación (Rutas y flota)
  function initSubNav() {
    const subtabs = document.querySelectorAll('#fleetSubtabs .subtab');
    const subviews = document.querySelectorAll('.subview');

    subtabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        subtabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        subviews.forEach((v) => v.classList.toggle('is-active', v.dataset.subview === tab.dataset.subview));
      });
    });
  }

  // Dashboard
  function renderDashboard() {
    const grid = document.getElementById('statsGrid');
    const activeCrews = state.crews.filter((c) => c.active).length;
    const activeTrucks = state.trucks.filter((t) => t.active).length;
    const activeRoutes = state.routes.filter((r) => r.active).length;
    const pendingIncidents = state.incidents.filter(estaPendiente).length;
    const resolvedIncidents = state.incidents.filter((i) => i.estado === 'Resuelta').length;

    const cards = [
      { label: 'Empleados', value: state.totalEmpleados },
      { label: 'Cuadrillas activas', value: activeCrews },
      { label: 'Camiones activos', value: activeTrucks },
      { label: 'Rutas activas', value: activeRoutes },
      { label: 'Incidencias pendientes', value: pendingIncidents, accent: pendingIncidents > 0 },
      { label: 'Incidencias resueltas', value: resolvedIncidents },
    ];

    grid.innerHTML = cards
      .map(
        (c) => `
        <div class="stat-card">
          <div class="stat-card__label">${c.label}</div>
          <div class="stat-card__value${c.accent ? ' is-accent' : ''}">${c.value}</div>
        </div>`
      )
      .join('');

    const preview = document.getElementById('dashboardIncidentPreview');
    const latest = state.incidents.slice().sort((a, b) => b.id - a.id).slice(0, 3);
    preview.innerHTML = latest.length
      ? latest.map((inc) => incidentCardHtml(inc, false)).join('')
      : '<p>No hay incidencias reportadas.</p>';
  }

  // Usuarios y empleados: conectado a la API de usuarios
  const apiUsuarios = '../../controlador/scripts/apis/usuarios.php';
  const urlLogin = '../inicio/signin.php';
  const esRaiz = document.body.dataset.esRaiz === '1';
  let rolListado = 'cuadrillero';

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

  async function cargarAdmin() {
    try {
      const perfil = await llamarApi(apiUsuarios);
      state.admin.name = perfil.nombre;
      renderAdminSummary();
    } catch (err) {
      console.error(err);
    }
  }

  function botonesEstado(u) {
    if (u.estado === 'Activo') {
      return `<button type="button" class="btn btn--ghost" data-baja="suspender" data-id="${u.id_usuario}">Suspender</button>
              <button type="button" class="btn btn--ghost" data-baja="eliminar" data-id="${u.id_usuario}">Dar de baja</button>`;
    }
    if (u.estado === 'Suspendido') {
      return `<button type="button" class="btn btn--ghost" data-baja="reactivar" data-id="${u.id_usuario}">Reactivar</button>`;
    }
    return '';
  }

  async function buscarUsuarios() {
    const texto = document.getElementById('buscarTexto').value.trim();
    const tabla = document.getElementById('tablaBusqueda');
    try {
      const usuarios = await llamarApi(`${apiUsuarios}?accion=buscar&texto=${encodeURIComponent(texto)}`);
      tabla.innerHTML = usuarios.length
        ? usuarios
            .map(
              (u) => `
        <tr>
          <td>${u.id_usuario}</td>
          <td>${escapeHtml(u.nombre)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${escapeHtml(u.estado)}</td>
          <td>
            <button type="button" class="btn btn--ghost" data-asignar="${u.id_usuario}">Asignar rol</button>
            ${botonesEstado(u)}
          </td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="5">No se encontraron usuarios.</td></tr>';
    } catch (err) {
      alert('No se pudo buscar: ' + err.message);
    }
  }

  async function cambiarEstado(idUsuario, accionBaja) {
    const avisos = {
      suspender: '¿Suspender a este usuario?',
      eliminar: '¿Dar de baja a este usuario? Esta acción no se puede deshacer.',
      reactivar: '¿Reactivar a este usuario?',
    };
    if (!confirm(avisos[accionBaja])) return;
    try {
      await enviarJson(`${apiUsuarios}?accion=baja`, 'POST', { idUsuario, accionBaja });
      buscarUsuarios();
    } catch (err) {
      alert('No se pudo cambiar el estado: ' + err.message);
    }
  }

  function initBuscar() {
    document.getElementById('formBuscar').addEventListener('submit', (e) => {
      e.preventDefault();
      buscarUsuarios();
    });

    document.getElementById('tablaBusqueda').addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      if (btn.dataset.asignar) {
        document.getElementById('empId').value = btn.dataset.asignar;
        document.getElementById('formEmpleado').scrollIntoView({ behavior: 'smooth' });
      } else if (btn.dataset.baja) {
        cambiarEstado(Number(btn.dataset.id), btn.dataset.baja);
      }
    });
  }

  // dígito verificador uruguayo: pesos 2,9,8,7,6,3,4 sobre los primeros 7 dígitos
  function digitoCi(ci) {
    const suma = [2, 9, 8, 7, 6, 3, 4].reduce((total, peso, i) => total + peso * Number(ci[i]), 0);
    return (10 - (suma % 10)) % 10;
  }

  const ciValida = (ci) => /^[0-9]{8}$/.test(ci) && digitoCi(ci) === Number(ci[7]);

  function initFormEmpleado() {
    const form = document.getElementById('formEmpleado');
    const selectRol = document.getElementById('empRol');
    const campoInstalacion = document.getElementById('campoInstalacion');
    const exito = document.getElementById('empExito');

    selectRol.addEventListener('change', () => {
      campoInstalacion.hidden = selectRol.value !== 'Operario';
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const valor = (id) => document.getElementById(id).value.trim();

      // solo se envían los campos completos: en una cuenta existente, los vacíos conservan su valor actual
      const datos = { rolGestion: selectRol.value };
      const campos = { idUsuario: 'empId', nombre: 'empNombre', email: 'empEmail', ci: 'empCi', vencimientoCarne: 'empCarne' };
      Object.entries(campos).forEach(([clave, id]) => {
        if (valor(id) !== '') datos[clave] = valor(id);
      });
      if (selectRol.value === 'Operario') datos.idInstalacion = valor('empInstalacion');
      // la CI se acepta con puntos y guion, pero la API la espera solo con los 8 dígitos
      if (datos.ci) datos.ci = datos.ci.replace(/\D/g, '');
      if (!datos.idUsuario && selectRol.value === 'Administrador') {
        alert('El rol de administrador solo se asigna a un usuario existente: indicá su ID.');
        return;
      }

      if (datos.ci && datos.ci.length !== 8) {
        alert(`La cédula tiene ${datos.ci.length} dígitos y debe tener 8 (incluido el dígito verificador).`);
        return;
      }
      if (datos.ci && !ciValida(datos.ci)) {
        alert(`El dígito verificador de la cédula no es correcto: con esos primeros 7 números, el último debería ser ${digitoCi(datos.ci)}.`);
        return;
      }

      try {
        const resultado = await enviarJson(`${apiUsuarios}?accion=rol-gestion`, 'POST', datos);
        exito.textContent = resultado.claveGenerada
          ? `✓ Empleado creado con ID ${resultado.idUsuario}. Contraseña temporal: ${resultado.claveGenerada} (se pide cambiarla al iniciar sesión).`
          : `✓ Rol asignado al usuario ${resultado.idUsuario}.`;
        exito.classList.add('is-visible');
        form.reset();
        campoInstalacion.hidden = true;
        cargarEmpleados();
        contarEmpleados();
      } catch (err) {
        exito.classList.remove('is-visible');
        alert('No se pudo dar de alta: ' + err.message);
      }
    });
  }

  async function cargarEmpleados() {
    const tabla = document.getElementById('tablaEmpleados');
    try {
      const empleados = await llamarApi(`${apiUsuarios}?accion=rol-gestion&rol=${rolListado}`);
      // revocar un administrador es exclusivo del raíz (RF-ADM-03)
      const puedeRevocar = rolListado !== 'administrador' || esRaiz;
      tabla.innerHTML = empleados.length
        ? empleados
            .map(
              (u) => `
        <tr>
          <td>${u.id_usuario}</td>
          <td>${escapeHtml(u.nombre)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${escapeHtml(u.ci)}</td>
          <td>${escapeHtml(u.vencimientoCarne)}</td>
          <td>${puedeRevocar ? `<button type="button" class="btn btn--ghost" data-revocar="${u.id_usuario}">Revocar rol</button>` : ''}</td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="6">No hay empleados con este rol.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="6">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  async function contarEmpleados() {
    try {
      const listas = await Promise.all(
        ['administrador', 'cuadrillero', 'operario'].map((rol) => llamarApi(`${apiUsuarios}?accion=rol-gestion&rol=${rol}`))
      );
      state.totalEmpleados = listas.reduce((total, lista) => total + lista.length, 0);
      document.getElementById('usersBadge').textContent = state.totalEmpleados;
      renderDashboard();
    } catch (err) {
      console.error(err);
    }
  }

  function initEmpleados() {
    const pestanias = document.querySelectorAll('#rolSubtabs .subtab');
    pestanias.forEach((tab) => {
      tab.addEventListener('click', () => {
        pestanias.forEach((t) => t.classList.toggle('is-active', t === tab));
        rolListado = tab.dataset.rol;
        cargarEmpleados();
      });
    });

    document.getElementById('tablaEmpleados').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-revocar]');
      if (!btn || !confirm('¿Revocar el rol de gestión de este usuario? Seguirá usando el sistema como vecino.')) return;
      try {
        await enviarJson(`${apiUsuarios}?accion=rol-gestion`, 'DELETE', { idUsuario: Number(btn.dataset.revocar) });
        cargarEmpleados();
        contarEmpleados();
      } catch (err) {
        alert('No se pudo revocar el rol: ' + err.message);
      }
    });
  }

  // Contenedores (RF-CON-01): conectado a la API de contenedores
  const apiContenedores = '../../controlador/scripts/apis/contenedores.php';

  async function cargarContenedores() {
    const tabla = document.getElementById('tablaContenedores');
    const filtros = new URLSearchParams();
    const id = document.getElementById('filtroContId').value.trim();
    const tipo = document.getElementById('filtroContTipo').value;
    const estado = document.getElementById('filtroContEstado').value;
    if (id) filtros.set('id', id);
    if (tipo) filtros.set('tipo', tipo);
    if (estado) filtros.set('estado', estado);

    try {
      const contenedores = await llamarApi(`${apiContenedores}?${filtros}`);
      tabla.innerHTML = contenedores.length
        ? contenedores
            .map(
              (c) => `
        <tr>
          <td>${c.id}</td>
          <td>${escapeHtml(c.tipo)}</td>
          <td>${c.latitud}, ${c.longitud}</td>
          <td>${escapeHtml(c.estado)}</td>
          <td>${c.capacidad}</td>
          <td>${c.esRepuesto ? 'Repuesto' : 'Desplegado'}</td>
          <td>${escapeHtml(c.fechaAlta)}</td>
          <td>${c.ultimaRecogida ? escapeHtml(c.ultimaRecogida) : 'Sin recoger'}</td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="8">No hay contenedores con esos filtros.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="8">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function initContenedores() {
    const form = document.getElementById('formContenedor');
    const exito = document.getElementById('contExito');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const datos = {
        tipo: document.getElementById('contTipo').value,
        estado: document.getElementById('contEstado').value,
        latitud: document.getElementById('contLatitud').value,
        longitud: document.getElementById('contLongitud').value,
        capacidad: document.getElementById('contCapacidad').value,
        esRepuesto: document.getElementById('contRepuesto').checked,
      };
      try {
        const resultado = await enviarJson(apiContenedores, 'POST', datos);
        exito.textContent = `✓ Contenedor creado con ID ${resultado.id}.`;
        showSuccess(exito);
        form.reset();
        cargarContenedores();
      } catch (err) {
        alert('No se pudo crear el contenedor: ' + err.message);
      }
    });

    document.getElementById('formFiltroContenedor').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarContenedores();
    });
  }

  // Instalaciones (RF-INS-01, RF-INS-02): conectado a la API de instalaciones
  const apiInstalaciones = '../../controlador/scripts/apis/instalaciones.php';

  // el alta de operario elige entre las instalaciones que no están fuera de servicio
  function llenarSelectInstalaciones(instalaciones) {
    const select = document.getElementById('empInstalacion');
    const disponibles = instalaciones.filter((i) => i.estado !== 'Fuera de servicio');
    select.innerHTML = disponibles.length
      ? disponibles.map((i) => `<option value="${i.id}">#${i.id} · ${escapeHtml(i.nombre)}</option>`).join('')
      : '<option value="" disabled selected>No hay instalaciones: creá una primero</option>';
  }

  async function cargarInstalaciones() {
    const tabla = document.getElementById('tablaInstalaciones');
    const filtros = new URLSearchParams();
    const valores = {
      id: document.getElementById('filtroInsId').value.trim(),
      nombre: document.getElementById('filtroInsNombre').value.trim(),
      tipo: document.getElementById('filtroInsTipo').value,
      estado: document.getElementById('filtroInsEstado').value,
      tipoResiduo: document.getElementById('filtroInsResiduo').value,
    };
    Object.entries(valores).forEach(([clave, valor]) => {
      if (valor) filtros.set(clave, valor);
    });

    try {
      const instalaciones = await llamarApi(`${apiInstalaciones}?${filtros}`);
      tabla.innerHTML = instalaciones.length
        ? instalaciones
            .map((i) => {
              const porcentaje = Math.round((Number(i.capacidadOcupada) / Number(i.capacidadTotal)) * 100);
              return `
        <tr>
          <td>${i.id}</td>
          <td>${escapeHtml(i.nombre)}${i.razonSocial ? `<br><small>${escapeHtml(i.razonSocial)}</small>` : ''}</td>
          <td>${escapeHtml(i.tipo)}</td>
          <td>${escapeHtml(i.estado)}</td>
          <td>${i.latitud}, ${i.longitud}</td>
          <td>${i.capacidadOcupada} / ${i.capacidadTotal} (${porcentaje}%)</td>
          <td>${i.tolerancia}</td>
          <td>${escapeHtml(i.tiposResiduo || '')}</td>
          <td>${i.maquinaria}</td>
          <td>${i.rut ? escapeHtml(i.rut) : '—'}</td>
        </tr>`;
            })
            .join('')
        : '<tr><td colspan="10">No hay instalaciones con esos filtros.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="10">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  async function actualizarSelectInstalaciones() {
    try {
      llenarSelectInstalaciones(await llamarApi(apiInstalaciones));
    } catch (err) {
      console.error(err);
    }
  }

  function initInstalaciones() {
    const form = document.getElementById('formInstalacion');
    const exito = document.getElementById('insExito');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const tiposResiduo = [...form.querySelectorAll('input[name="insResiduo"]:checked')].map((c) => c.value);
      if (!tiposResiduo.length) {
        alert('Elegí al menos un tipo de residuo.');
        return;
      }
      const datos = {
        tipo: document.getElementById('insTipo').value,
        nombre: document.getElementById('insNombre').value.trim(),
        latitud: document.getElementById('insLatitud').value,
        longitud: document.getElementById('insLongitud').value,
        capacidadTotal: document.getElementById('insCapTotal').value,
        capacidadOcupada: document.getElementById('insCapOcupada').value,
        tolerancia: document.getElementById('insTolerancia').value,
        tiposResiduo,
        razonSocial: document.getElementById('insRazon').value.trim(),
        rut: document.getElementById('insRut').value.trim(),
      };
      try {
        const resultado = await enviarJson(apiInstalaciones, 'POST', datos);
        exito.textContent = `✓ Instalación creada con ID ${resultado.id} (estado: ${resultado.estado}).`;
        showSuccess(exito);
        form.reset();
        cargarInstalaciones();
        actualizarSelectInstalaciones();
      } catch (err) {
        alert('No se pudo crear la instalación: ' + err.message);
      }
    });

    document.getElementById('formFiltroInstalacion').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarInstalaciones();
    });
  }

  // Cuadrillas
  function renderCrews() {
    const list = document.getElementById('crewList');
    list.innerHTML = state.crews
      .map(
        (c) => `
        <div class="entity-row ${c.active ? '' : 'is-inactive'}">
          <div class="entity-row__main">
            <div class="entity-row__title">${c.name}</div>
            <div class="entity-row__meta">${c.id} · ${c.members} integrantes</div>
          </div>
          <div class="entity-row__actions">
            <label class="switch">
              <input type="checkbox" data-crew-toggle="${c.id}" ${c.active ? 'checked' : ''} />
              <span class="switch__track"></span>
            </label>
          </div>
        </div>`
      )
      .join('');

    list.querySelectorAll('[data-crew-toggle]').forEach((input) => {
      input.addEventListener('change', () => {
        const crew = state.crews.find((c) => c.id === input.dataset.crewToggle);
        if (crew) crew.active = input.checked;
        renderCrews();
        renderDashboard();
        fillRouteSelects();
      });
    });
  }

  function initCrewForm() {
    const form = document.getElementById('crewForm');
    const success = document.getElementById('crewSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      crewCounter += 1;
      state.crews.push({
        id: `CU-${String(crewCounter).padStart(2, '0')}`,
        name: escapeHtml(document.getElementById('c-name').value.trim()),
        members: Number(document.getElementById('c-members').value) || 1,
        active: true,
      });
      renderCrews();
      renderDashboard();
      fillRouteSelects();
      showSuccess(success);
      form.reset();
    });
  }

  // Camiones (RF-CAM-01): conectado a la API de camiones
  const apiCamiones = '../../controlador/scripts/apis/camiones.php';

  function renderTrucks() {
    const list = document.getElementById('truckList');
    list.innerHTML = state.trucks.length
      ? state.trucks
          .map(
            (t) => `
        <div class="entity-row ${t.active ? '' : 'is-inactive'}">
          <div class="entity-row__main">
            <div class="entity-row__title">${escapeHtml(t.plate)}</div>
            <div class="entity-row__meta">${escapeHtml(t.estado)} · Carga ${t.capacity} · ${t.tripulacion} tripulantes · ${escapeHtml(t.tipoCarga)}</div>
          </div>
        </div>`
          )
          .join('')
      : '<p>No hay camiones registrados.</p>';
  }

  async function cargarCamiones() {
    try {
      const camiones = await llamarApi(apiCamiones);
      state.trucks = camiones.map((c) => ({
        id: c.matricula,
        plate: c.matricula,
        capacity: c.capacidadCarga,
        tripulacion: c.capacidadTripulacion,
        tipoCarga: c.tipoCarga,
        estado: c.estado,
        active: c.estado !== 'Dado de baja',
      }));
    } catch (err) {
      state.trucks = [];
      document.getElementById('truckList').innerHTML = `<p>${escapeHtml(err.message)}</p>`;
      return;
    }
    renderTrucks();
    renderDashboard();
    fillRouteSelects();
  }

  function initTruckForm() {
    const form = document.getElementById('truckForm');
    const success = document.getElementById('truckSuccess');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const datos = {
        matricula: document.getElementById('t-plate').value,
        tipoCarga: document.getElementById('t-tipo').value,
        capacidadCarga: document.getElementById('t-capacity').value,
        capacidadTripulacion: document.getElementById('t-tripulacion').value,
        marca: document.getElementById('t-marca').value,
        modelo: document.getElementById('t-modelo').value,
        anio: document.getElementById('t-anio').value,
        capacidadCombustible: document.getElementById('t-combustible').value,
      };
      try {
        const resultado = await enviarJson(apiCamiones, 'POST', datos);
        success.textContent = resultado.reactivado
          ? `✓ El camión ${resultado.matricula} estaba dado de baja y se reactivó.`
          : `✓ Camión ${resultado.matricula} dado de alta.`;
        showSuccess(success);
        form.reset();
        cargarCamiones();
      } catch (err) {
        alert('No se pudo registrar el camión: ' + err.message);
      }
    });
  }

  // Rutas
  function fillRouteSelects() {
    const crewSelect = document.getElementById('r-crew');
    const truckSelect = document.getElementById('r-truck');

    const activeCrews = state.crews.filter((c) => c.active);
    const activeTrucks = state.trucks.filter((t) => t.active);

    crewSelect.innerHTML = activeCrews.length
      ? activeCrews.map((c) => `<option value="${c.id}">${c.name}</option>`).join('')
      : '<option value="" disabled selected>No hay cuadrillas activas</option>';

    truckSelect.innerHTML = activeTrucks.length
      ? activeTrucks.map((t) => `<option value="${t.id}">${t.plate}</option>`).join('')
      : '<option value="" disabled selected>No hay camiones activos</option>';

    const submitBtn = document.querySelector('#routeForm button[type="submit"]');
    submitBtn.disabled = !activeCrews.length || !activeTrucks.length;
  }

  function renderRoutes() {
    const list = document.getElementById('routeList');
    list.innerHTML = state.routes
      .map((r) => {
        const crew = state.crews.find((c) => c.id === r.crewId);
        const truck = state.trucks.find((t) => t.id === r.truckId);
        return `
        <div class="entity-row ${r.active ? '' : 'is-inactive'}">
          <div class="entity-row__main">
            <div class="entity-row__title">${r.name}</div>
            <div class="entity-row__meta">
              ${r.barrio} · ${r.days} · ${crew ? crew.name : 'Cuadrilla eliminada'} · ${truck ? truck.plate : 'Camión eliminado'}
            </div>
          </div>
          <div class="entity-row__actions">
            <label class="switch">
              <input type="checkbox" data-route-toggle="${r.id}" ${r.active ? 'checked' : ''} />
              <span class="switch__track"></span>
            </label>
          </div>
        </div>`;
      })
      .join('');

    list.querySelectorAll('[data-route-toggle]').forEach((input) => {
      input.addEventListener('change', () => {
        const route = state.routes.find((r) => r.id === input.dataset.routeToggle);
        if (route) route.active = input.checked;
        renderRoutes();
        renderDashboard();
      });
    });
  }

  function initRouteForm() {
    const form = document.getElementById('routeForm');
    const success = document.getElementById('routeSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const crewId = document.getElementById('r-crew').value;
      const truckId = document.getElementById('r-truck').value;
      if (!crewId || !truckId) {
        alert('Necesitás al menos una cuadrilla y un camión activos antes de crear una ruta.');
        return;
      }

      routeCounter += 1;
      state.routes.push({
        id: `RT-${String(routeCounter).padStart(2, '0')}`,
        name: escapeHtml(document.getElementById('r-name').value.trim()),
        barrio: document.getElementById('r-barrio').value,
        crewId,
        truckId,
        days: escapeHtml(document.getElementById('r-days').value.trim()),
        active: true,
      });
      renderRoutes();
      renderDashboard();
      showSuccess(success);
      form.reset();
      fillRouteSelects();
    });
  }

  // Incidencias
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

  function renderIncidents() {
    const list = document.getElementById('incidentList');
    const empty = document.getElementById('incidentEmpty');

    document.getElementById('navBadge').textContent = state.incidents.filter(estaPendiente).length;

    if (!state.incidents.length) {
      list.innerHTML = '';
      empty.classList.add('is-visible');
      return;
    }
    empty.classList.remove('is-visible');
    list.innerHTML = state.incidents.map((inc) => incidentCardHtml(inc, true)).join('');
  }

  // Incidencias (RF-INC-02): conectado a la API de incidencias
  const apiIncidencias = '../../controlador/scripts/apis/incidencias.php';

  async function cargarIncidencias() {
    const orden = document.getElementById('ordenIncidencias').value;
    try {
      state.incidents = await llamarApi(`${apiIncidencias}?accion=todas&orden=${orden}`);
    } catch (err) {
      console.error(err);
      state.incidents = [];
    }
    renderIncidents();
    renderDashboard();
  }

  function initIncidencias() {
    document.getElementById('ordenIncidencias').addEventListener('change', cargarIncidencias);

    document.getElementById('incidentList').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-cancelar]');
      if (!btn || !confirm(`¿Cancelar la incidencia #${btn.dataset.cancelar}?`)) return;
      try {
        await enviarJson(`${apiIncidencias}?accion=cancelar`, 'POST', { idIncidencia: Number(btn.dataset.cancelar) });
        cargarIncidencias();
      } catch (err) {
        alert('No se pudo cancelar la incidencia: ' + err.message);
      }
    });
  }

  // Menú de cuenta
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

  // Sidebar: colapso a íconos (desktop)
  function initSidebarCollapse() {
    const layout = document.getElementById('dashLayout');
    const sidebar = document.getElementById('dashSidebar');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    if (!layout || !sidebar || !collapseBtn) return;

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

  // Sidebar: panel deslizante con overlay (mobile)
  function initSidebarMobile() {
    const sidebar = document.getElementById('dashSidebar');
    const toggle = document.getElementById('sidebarMobileToggle');
    const overlay = document.getElementById('dashOverlay');
    if (!sidebar || !toggle || !overlay) return;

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
    sidebar.querySelectorAll('.dash__nav-item').forEach((btn) => {
      btn.addEventListener('click', closeSidebar);
    });
  }

  // Menú móvil
  function initMobileNav() {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', () => {
      const isOpen = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });
  }

  // Modo oscuro
  function updateThemeButtonLabel(btn) {
    const isDark = document.body.classList.contains('dark-mode');
    btn.textContent = isDark ? 'Modo claro' : 'Modo oscuro';
  }

  function toggleDarkMode(btn) {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
    updateThemeButtonLabel(btn);
  }

  // Init
  document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('darkMode') === 'true') {
      document.body.classList.add('dark-mode');
    }
    const themeBtn = document.getElementById('toggle-theme');
    updateThemeButtonLabel(themeBtn);
    themeBtn.addEventListener('click', () => toggleDarkMode(themeBtn));

    renderAdminSummary();

    fillRouteSelects();
    renderDashboard();
    renderCrews();
    renderTrucks();
    renderRoutes();
    renderIncidents();

    initNav();
    initSubNav();
    initBuscar();
    initFormEmpleado();
    initEmpleados();
    initContenedores();
    initIncidencias();
    initInstalaciones();
    cargarInstalaciones();
    actualizarSelectInstalaciones();
    cargarIncidencias();
    cargarContenedores();
    cargarCamiones();
    cargarAdmin();
    cargarEmpleados();
    contarEmpleados();
    initCrewForm();
    initTruckForm();
    initRouteForm();
    initAccountMenu();
    initMobileNav();
    initSidebarCollapse();
    initSidebarMobile();
  });
})();
