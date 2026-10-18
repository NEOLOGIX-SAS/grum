(function () {
  'use strict';

  const API_INCIDENCIAS = `${URL_APIS}incidencias.php`;
  let incidencias = [];

  function mostrarIncidencias() {
    const lista = document.getElementById('incidentList');
    const msgVacio = document.getElementById('incidentEmpty');

    if (!incidencias.length) {
      lista.innerHTML = '';
      msgVacio.classList.add('is-visible');
      return;
    }
    msgVacio.classList.remove('is-visible');
    lista.innerHTML = incidencias.map((inc) => generarTarjetaIncidencia(inc, true)).join('');
  }

  async function cargarIncidencias() {
    const orden = document.getElementById('ordenIncidencias').value;
    try {
      incidencias = await llamarApi(`${API_INCIDENCIAS}?accion=todas&orden=${orden}`);
    } catch (error) {
      console.error(error);
      incidencias = [];
    }
    mostrarIncidencias();
  }

  function iniciarIncidencias() {
    document.getElementById('ordenIncidencias').addEventListener('change', cargarIncidencias);

    document.getElementById('incidentList').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-cancelar]');
      if (!btn || !confirm(`¿Cancelar la incidencia #${btn.dataset.cancelar}?`)) return;
      try {
        await enviarJson(`${API_INCIDENCIAS}?accion=cancelar`, 'POST', { idIncidencia: Number(btn.dataset.cancelar) });
        cargarIncidencias();
      } catch (error) {
        alert('No se pudo cancelar la incidencia: ' + error.message);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarIncidencias();
    cargarIncidencias();
  });
})();
