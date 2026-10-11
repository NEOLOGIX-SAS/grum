(function () {
  'use strict';

  // si una consulta falla, el resumen se muestra igual con la lista vacía
  const pedir = (url) =>
    llamarApi(url).catch((error) => {
      console.error(error);
      return [];
    });

  function mostrarDashboard(totalEmpleados, camiones, incidencias) {
    const cuadrillasActivas = DATOS_PRUEBA.cuadrillas.filter((c) => c.activo).length;
    const camionesActivos = camiones.filter((c) => c.estado !== 'Dado de baja').length;
    const rutasActivas = DATOS_PRUEBA.rutas.filter((r) => r.activo).length;
    const incidenciasPendientes = incidencias.filter(estaPendiente).length;
    const incidenciasResueltas = incidencias.filter((i) => i.estado === 'Resuelta').length;

    const tarjetas = [
      { etiqueta: 'Empleados', valor: totalEmpleados },
      { etiqueta: 'Cuadrillas activas', valor: cuadrillasActivas },
      { etiqueta: 'Camiones activos', valor: camionesActivos },
      { etiqueta: 'Rutas activas', valor: rutasActivas },
      { etiqueta: 'Incidencias pendientes', valor: incidenciasPendientes, destacada: incidenciasPendientes > 0 },
      { etiqueta: 'Incidencias resueltas', valor: incidenciasResueltas },
    ];

    document.getElementById('statsGrid').innerHTML = tarjetas
      .map(
        (c) => `
        <div class="stat-card">
          <div class="stat-card__label">${c.etiqueta}</div>
          <div class="stat-card__value${c.destacada ? ' is-accent' : ''}">${c.valor}</div>
        </div>`
      )
      .join('');

    const vistaPrevia = document.getElementById('dashboardIncidentPreview');
    const ultimas = incidencias.slice().sort((a, b) => b.id - a.id).slice(0, 3);
    vistaPrevia.innerHTML = ultimas.length
      ? ultimas.map((inc) => generarTarjetaIncidencia(inc, false)).join('')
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
    mostrarDashboard(totalEmpleados, camiones, incidencias);
  });
})();
