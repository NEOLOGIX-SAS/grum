(function () {
  'use strict';

  // incidencias (RF-INC-02): conectado a la api de incidencias
  const apiIncidencias = `${urlApis}incidencias.php`;
  let incidencias = [];

  function renderIncidents() {
    const list = document.getElementById('incidentList');
    const empty = document.getElementById('incidentEmpty');

    marcarPendientes(incidencias);

    if (!incidencias.length) {
      list.innerHTML = '';
      empty.classList.add('is-visible');
      return;
    }
    empty.classList.remove('is-visible');
    list.innerHTML = incidencias.map((inc) => incidentCardHtml(inc, true)).join('');
  }

  async function cargarIncidencias() {
    const orden = document.getElementById('ordenIncidencias').value;
    try {
      incidencias = await llamarApi(`${apiIncidencias}?accion=todas&orden=${orden}`);
    } catch (err) {
      console.error(err);
      incidencias = [];
    }
    renderIncidents();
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

  document.addEventListener('DOMContentLoaded', () => {
    initIncidencias();
    cargarIncidencias();
  });
})();
