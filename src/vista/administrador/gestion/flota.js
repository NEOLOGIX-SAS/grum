(function () {
  'use strict';

  // cuadrillas y rutas usan los datos de prueba de panel-admin.js; los camiones vienen de la api
  const flota = {
    cuadrillas: DATOS_PRUEBA.cuadrillas,
    camiones: [],
    rutas: DATOS_PRUEBA.rutas,
  };

  let contadorCuadrillas = 2;
  let contadorRutas = 1;

  // sub-navegación entre cuadrillas, camiones y rutas
  function iniciarSubNav() {
    const pestanias = document.querySelectorAll('#fleetSubtabs .subtab');
    const subvistas = document.querySelectorAll('.subview');

    pestanias.forEach((pestania) => {
      pestania.addEventListener('click', () => {
        pestanias.forEach((t) => t.classList.toggle('is-active', t === pestania));
        subvistas.forEach((v) => v.classList.toggle('is-active', v.dataset.subvista === pestania.dataset.subvista));
      });
    });
  }

  // cuadrillas
  function mostrarCuadrillas() {
    const lista = document.getElementById('crewList');
    lista.innerHTML = flota.cuadrillas
      .map(
        (c) => `
        <div class="entity-row ${c.activo ? '' : 'is-inactive'}">
          <div class="entity-row-main">
            <div class="entity-row-title">${c.nombre}</div>
            <div class="entity-row-meta">${c.id} · ${c.integrantes} integrantes</div>
          </div>
          <div class="entity-row-actions">
            <label class="switch">
              <input type="checkbox" data-alternar-cuadrilla="${c.id}" ${c.activo ? 'checked' : ''} />
              <span class="switch-track"></span>
            </label>
          </div>
        </div>`
      )
      .join('');

    lista.querySelectorAll('[data-alternar-cuadrilla]').forEach((input) => {
      input.addEventListener('change', () => {
        const cuadrilla = flota.cuadrillas.find((c) => c.id === input.dataset.alternarCuadrilla);
        if (cuadrilla) cuadrilla.activo = input.checked;
        mostrarCuadrillas();
        llenarSelectsRuta();
      });
    });
  }

  function iniciarFormCuadrilla() {
    const form = document.getElementById('crewForm');
    const msgExito = document.getElementById('crewSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      contadorCuadrillas += 1;
      flota.cuadrillas.push({
        id: `CU-${String(contadorCuadrillas).padStart(2, '0')}`,
        nombre: escaparHtml(document.getElementById('c-name').value.trim()),
        integrantes: Number(document.getElementById('c-members').value) || 1,
        activo: true,
      });
      mostrarCuadrillas();
      llenarSelectsRuta();
      mostrarExito(msgExito);
      form.reset();
    });
  }

  // camiones (RF-CAM-01): conectado a la api de camiones
  const API_CAMIONES = `${URL_APIS}camiones.php`;

  function mostrarCamiones() {
    const lista = document.getElementById('truckList');
    lista.innerHTML = flota.camiones.length
      ? flota.camiones
          .map(
            (t) => `
        <div class="entity-row ${t.activo ? '' : 'is-inactive'}">
          <div class="entity-row-main">
            <div class="entity-row-title">${escaparHtml(t.matricula)}</div>
            <div class="entity-row-meta">${escaparHtml(t.estado)} · Carga ${t.capacidad} · ${t.tripulacion} tripulantes · ${escaparHtml(t.tipoCarga)}</div>
          </div>
        </div>`
          )
          .join('')
      : '<p>No hay camiones registrados.</p>';
  }

  async function cargarCamiones() {
    try {
      const camiones = await llamarApi(API_CAMIONES);
      flota.camiones = camiones.map((c) => ({
        id: c.matricula,
        matricula: c.matricula,
        capacidad: c.capacidadCarga,
        tripulacion: c.capacidadTripulacion,
        tipoCarga: c.tipoCarga,
        estado: c.estado,
        activo: c.estado !== 'Dado de baja',
      }));
    } catch (error) {
      flota.camiones = [];
      document.getElementById('truckList').innerHTML = `<p>${escaparHtml(error.message)}</p>`;
      return;
    }
    mostrarCamiones();
    llenarSelectsRuta();
  }

  function iniciarFormCamion() {
    const form = document.getElementById('truckForm');
    const msgExito = document.getElementById('truckSuccess');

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
        msgExito.textContent = resultado.reactivado
          ? `✓ El camión ${resultado.matricula} estaba dado de baja y se reactivó.`
          : `✓ Camión ${resultado.matricula} dado de alta.`;
        mostrarExito(msgExito);
        form.reset();
        cargarCamiones();
      } catch (error) {
        alert('No se pudo registrar el camión: ' + error.message);
      }
    });
  }

  // rutas
  function llenarSelectsRuta() {
    const selectCuadrilla = document.getElementById('r-crew');
    const selectCamion = document.getElementById('r-truck');

    const cuadrillasActivas = flota.cuadrillas.filter((c) => c.activo);
    const camionesActivos = flota.camiones.filter((t) => t.activo);

    selectCuadrilla.innerHTML = cuadrillasActivas.length
      ? cuadrillasActivas.map((c) => `<option value="${c.id}">${c.nombre}</option>`).join('')
      : '<option value="" disabled selected>No hay cuadrillas activas</option>';

    selectCamion.innerHTML = camionesActivos.length
      ? camionesActivos.map((t) => `<option value="${t.id}">${t.matricula}</option>`).join('')
      : '<option value="" disabled selected>No hay camiones activos</option>';

    const btnEnviar = document.querySelector('#routeForm button[type="submit"]');
    btnEnviar.disabled = !cuadrillasActivas.length || !camionesActivos.length;
  }

  function mostrarRutas() {
    const lista = document.getElementById('routeList');
    lista.innerHTML = flota.rutas
      .map((r) => {
        const cuadrilla = flota.cuadrillas.find((c) => c.id === r.idCuadrilla);
        const camion = flota.camiones.find((t) => t.id === r.idCamion);
        return `
        <div class="entity-row ${r.activo ? '' : 'is-inactive'}">
          <div class="entity-row-main">
            <div class="entity-row-title">${r.nombre}</div>
            <div class="entity-row-meta">
              ${r.barrio} · ${r.dias} · ${cuadrilla ? cuadrilla.nombre : 'Cuadrilla eliminada'} · ${camion ? camion.matricula : 'Camión eliminado'}
            </div>
          </div>
          <div class="entity-row-actions">
            <label class="switch">
              <input type="checkbox" data-alternar-ruta="${r.id}" ${r.activo ? 'checked' : ''} />
              <span class="switch-track"></span>
            </label>
          </div>
        </div>`;
      })
      .join('');

    lista.querySelectorAll('[data-alternar-ruta]').forEach((input) => {
      input.addEventListener('change', () => {
        const ruta = flota.rutas.find((r) => r.id === input.dataset.alternarRuta);
        if (ruta) ruta.activo = input.checked;
        mostrarRutas();
      });
    });
  }

  function iniciarFormRuta() {
    const form = document.getElementById('routeForm');
    const msgExito = document.getElementById('routeSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const idCuadrilla = document.getElementById('r-crew').value;
      const idCamion = document.getElementById('r-truck').value;
      if (!idCuadrilla || !idCamion) {
        alert('Necesitás al menos una cuadrilla y un camión activos antes de crear una ruta.');
        return;
      }

      contadorRutas += 1;
      flota.rutas.push({
        id: `RT-${String(contadorRutas).padStart(2, '0')}`,
        nombre: escaparHtml(document.getElementById('r-name').value.trim()),
        barrio: document.getElementById('r-barrio').value,
        idCuadrilla,
        idCamion,
        dias: escaparHtml(document.getElementById('r-days').value.trim()),
        activo: true,
      });
      mostrarRutas();
      mostrarExito(msgExito);
      form.reset();
      llenarSelectsRuta();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    llenarSelectsRuta();
    mostrarCuadrillas();
    mostrarCamiones();
    mostrarRutas();
    iniciarSubNav();
    iniciarFormCuadrilla();
    iniciarFormCamion();
    iniciarFormRuta();
    cargarCamiones();
  });
})();
