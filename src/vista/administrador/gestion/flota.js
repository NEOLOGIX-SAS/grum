(function () {
  'use strict';

  // cuadrillas y rutas usan los datos de prueba de panel.js; los camiones vienen de la api
  const state = {
    crews: DATOS_PRUEBA.crews,
    trucks: [],
    routes: DATOS_PRUEBA.routes,
  };

  let crewCounter = 2;
  let routeCounter = 1;

  // sub-navegación entre cuadrillas, camiones y rutas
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

  // cuadrillas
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
      fillRouteSelects();
      showSuccess(success);
      form.reset();
    });
  }

  // camiones (RF-CAM-01): conectado a la api de camiones
  const API_CAMIONES = `${URL_APIS}camiones.php`;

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
      const camiones = await llamarApi(API_CAMIONES);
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
        const resultado = await enviarJson(API_CAMIONES, 'POST', datos);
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

  // rutas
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
      showSuccess(success);
      form.reset();
      fillRouteSelects();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    fillRouteSelects();
    renderCrews();
    renderTrucks();
    renderRoutes();
    initSubNav();
    initCrewForm();
    initTruckForm();
    initRouteForm();
    cargarCamiones();
  });
})();
