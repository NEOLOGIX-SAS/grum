(function () {
  'use strict';

  async function cargarCamiones() {
    try {
      return await llamarApi(`${urlApis}camiones.php`);
    } catch (err) {
      console.error(err);
      return [];
    }
  }

  function renderDashboard(totalEmpleados, camiones, incidencias) {
    const activeCrews = datosPrueba.crews.filter((c) => c.active).length;
    const activeTrucks = camiones.filter((c) => c.estado !== 'Dado de baja').length;
    const activeRoutes = datosPrueba.routes.filter((r) => r.active).length;
    const pendingIncidents = incidencias.filter(estaPendiente).length;
    const resolvedIncidents = incidencias.filter((i) => i.estado === 'Resuelta').length;

    const cards = [
      { label: 'Empleados', value: totalEmpleados },
      { label: 'Cuadrillas activas', value: activeCrews },
      { label: 'Camiones activos', value: activeTrucks },
      { label: 'Rutas activas', value: activeRoutes },
      { label: 'Incidencias pendientes', value: pendingIncidents, accent: pendingIncidents > 0 },
      { label: 'Incidencias resueltas', value: resolvedIncidents },
    ];

    document.getElementById('statsGrid').innerHTML = cards
      .map(
        (c) => `
        <div class="stat-card">
          <div class="stat-card__label">${c.label}</div>
          <div class="stat-card__value${c.accent ? ' is-accent' : ''}">${c.value}</div>
        </div>`
      )
      .join('');

    const preview = document.getElementById('dashboardIncidentPreview');
    const latest = incidencias.slice().sort((a, b) => b.id - a.id).slice(0, 3);
    preview.innerHTML = latest.length
      ? latest.map((inc) => incidentCardHtml(inc, false)).join('')
      : '<p>No hay incidencias reportadas.</p>';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const [totalEmpleados, camiones, incidencias] = await Promise.all([empleadosPanel, cargarCamiones(), incidenciasPanel]);
    renderDashboard(totalEmpleados, camiones, incidencias);
  });
})();
