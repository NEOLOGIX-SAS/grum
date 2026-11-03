(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/operario/api/rutas.php';

  // una función por columna, en el orden de los títulos de dashboard/index.php
  const CELDAS = [
    (r) => `<a href="../rutas/ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    (r) => escaparHtml(r.matricula),
    (r) => r.ultimoInicio ?? '—',
    (r) => (r.idIncidencia ? `Incidencia #${r.idIncidencia}` : formatearParadas(r.paradas)),
    (r) => escaparHtml(r.coordinador ?? SIN_DATOS),
  ];

  function mostrarResumen(d) {
    const i = d.instalacion;
    document.getElementById('tituloResumen').textContent = `Resumen de ${i.nombre}`;
    const tarjetas = [
      { etiqueta: 'Ocupación', valor: `${i.porcentaje}%` },
      { etiqueta: 'Estado de la instalación', valor: i.estado },
      { etiqueta: 'Recepciones pendientes', valor: d.recepcionesPendientes.length, destacada: d.recepcionesPendientes.length > 0 },
      { etiqueta: 'Rutas para hoy', valor: d.rutasHoy, destacada: d.rutasHoy > 0 },
    ];
    document.getElementById('statsGrid').innerHTML = tarjetas.map(generarTarjetaEstadistica).join('');
  }

  // RF-INS-03: la advertencia de capacidad, desde el 80%; la instalación fuera de servicio no recibe rutas (la cerrada por capacidad ya
  // la explica la advertencia del 100%)
  function mostrarAvisos(d) {
    const avisos = [
      d.advertencia,
      d.instalacion.estado === 'Fuera de servicio' ? 'La instalación está "Fuera de servicio": las rutas programadas hacia ella no pueden iniciarse.' : null,
    ].filter(Boolean);
    document.getElementById('dashboardAvisos').innerHTML = avisos.length
      ? `<ul class="lista-avisos">${avisos.map((aviso) => `<li>${escaparHtml(aviso)}</li>`).join('')}</ul>`
      : '<p>No hay avisos.</p>';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      const dashboard = await llamarApi(`${API_RUTAS}?accion=dashboard`);
      mostrarResumen(dashboard);
      llenarTabla('tablaRecepciones', dashboard.recepcionesPendientes, CELDAS, 'No hay camiones en camino a tu instalación.');
      mostrarAvisos(dashboard);
    } catch (error) {
      document.getElementById('dashboardAviso').textContent = error.message;
      llenarTabla('tablaRecepciones', [], CELDAS, escaparHtml(error.message));
    }
  });
})();
