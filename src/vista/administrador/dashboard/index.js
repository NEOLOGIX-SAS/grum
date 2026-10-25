(function () {
  'use strict';

  // incidencias de la vista previa
  const CANTIDAD_ULTIMAS = 3;

  // si una consulta falla, el resumen se muestra igual con la lista vacía
  const pedir = (url) =>
    llamarApi(url).catch((error) => {
      console.error(error);
      return [];
    });

  function mostrarDashboard(totalEmpleados, camiones, resumen, ultimas) {
    const cuadrillasActivas = DATOS_PRUEBA.cuadrillas.filter((c) => c.activo).length;
    const camionesActivos = camiones.filter((c) => c.estado !== 'Dado de baja').length;
    const rutasActivas = DATOS_PRUEBA.rutas.filter((r) => r.activo).length;
    const incidenciasPendientes = resumen.pendientes ?? 0;
    const incidenciasResueltas = resumen.resueltas ?? 0;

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
          <div class="stat-card-label">${c.etiqueta}</div>
          <div class="stat-card-value${c.destacada ? ' is-accent' : ''}">${c.valor}</div>
        </div>`
      )
      .join('');

    const vistaPrevia = document.getElementById('dashboardIncidentPreview');
    vistaPrevia.innerHTML = ultimas.length
      ? ultimas.slice(0, CANTIDAD_ULTIMAS).map(generarTarjetaIncidencia).join('')
      : '<p>No hay incidencias reportadas.</p>';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    // los empleados son la suma de los usuarios con cada rol de gestión
    // las últimas incidencias son las de ID más alto; la api devuelve una de más cuando quedan otras
    const [listasEmpleados, camiones, resumen, ultimas] = await Promise.all([
      Promise.all(['administrador', 'cuadrillero', 'operario'].map((rol) => pedir(`${URL_APIS}usuarios.php?accion=rol-gestion&rol=${rol}`))),
      pedir(`${URL_APIS}camiones.php`),
      pedir(`${URL_APIS}incidencias.php?accion=resumen`),
      pedir(`${URL_APIS}incidencias.php?accion=listar&orden=id&sentido=desc&cantidad=${CANTIDAD_ULTIMAS}`),
    ]);
    const totalEmpleados = listasEmpleados.reduce((suma, lista) => suma + lista.length, 0);
    mostrarDashboard(totalEmpleados, camiones, resumen, ultimas);
  });
})();
