(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/vecino/api/incidencias.php';

  // una función por columna, en el orden de los títulos de incidencias/index.php
  const CELDAS = [
    (i) => `<a href="ver.php?id=${i.id}" class="enlace-detalle"><strong>#${i.id}</strong></a>`,
    (i) => escaparHtml(i.motivo),
    (i) => `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[i.estado]}">${i.estado}</span>`,
    (i) => `#${i.idContenedor}`,
    (i) => i.fecha,
    (i) => i.fechaResolucion ?? '-',
    // RF-INC-04: desde la apertura hasta la resolución, o hasta ahora si sigue pendiente; la cancelada no lo cuenta
    (i) => formatearTiempo(i.minutos) || '-',
    (i) => `<span class="texto-cortado">${escaparHtml(i.descripcion)}</span>`,
  ];

  // RF-INC-04: reportadas y resueltas en los últimos 7 días en todo el sistema; RF-INC-02: el vecino ve el total, pero no las incidencias ajenas
  function mostrarResumen(resumen) {
    const tarjetas = [
      { etiqueta: 'Reportadas en los últimos 7 días', valor: resumen.reportadas7d },
      { etiqueta: 'Resueltas en los últimos 7 días', valor: resumen.resueltas7d },
      { etiqueta: 'Registradas en el sistema', valor: resumen.total },
    ];
    document.getElementById('statsGrid').innerHTML = tarjetas.map(generarTarjetaEstadistica).join('');
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      const datos = await llamarApi(API_INCIDENCIAS);
      mostrarResumen(datos.resumen);
      llenarTabla('tablaIncidencias', datos.incidencias, CELDAS, 'Todavía no reportaste ninguna incidencia.');
    } catch (error) {
      llenarTabla('tablaIncidencias', [], CELDAS, escaparHtml(error.message));
    }
  });
})();
