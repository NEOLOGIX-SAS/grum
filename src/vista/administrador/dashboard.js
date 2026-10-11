(function () {
  'use strict';

  // si una consulta falla, el resumen se muestra igual con la lista vacía
  const pedir = (url) =>
    llamarApi(url).catch((err) => {
      console.error(err);
      return [];
    });

  function renderDashboard(totalEmpleados, camiones, incidencias) {
    const activeCrews = DATOS_PRUEBA.crews.filter((c) => c.active).length;
    const activeTrucks = camiones.filter((c) => c.estado !== 'Dado de baja').length;
    const activeRoutes = DATOS_PRUEBA.routes.filter((r) => r.active).length;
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
    // los empleados son la suma de los usuarios con cada rol de gestión
    const [listasEmpleados, camiones, incidencias] = await Promise.all([
      Promise.all(['administrador', 'cuadrillero', 'operario'].map((rol) => pedir(`${URL_APIS}usuarios.php?accion=rol-gestion&rol=${rol}`))),
      pedir(`${URL_APIS}camiones.php`),
      pedir(`${URL_APIS}incidencias.php?accion=todas`),
    ]);
    const totalEmpleados = listasEmpleados.reduce((suma, lista) => suma + lista.length, 0);
    renderDashboard(totalEmpleados, camiones, incidencias);
  });
})();
