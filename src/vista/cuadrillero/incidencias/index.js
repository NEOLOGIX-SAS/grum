(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/cuadrillero/api/incidencias.php';

  // una función por columna, en el orden de los títulos de incidencias/index.php
  const CELDAS = [
    (i) => `<a href="ver.php?id=${i.id}" class="enlace-detalle"><strong>#${i.id}</strong></a>`,
    (i) => escaparHtml(i.motivo),
    (i) => `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[i.estado]}">${i.estado}</span>`,
    (i) => `#${i.idContenedor}`,
    // RF-RUT-03: la ruta de resolución del cuadrillero que tiene la incidencia
    (i) => `<a href="../rutas/ver.php?id=${i.idRuta}" class="enlace-detalle"><strong>${i.codigoRuta}</strong></a>`,
    (i) => i.fecha,
    (i) => i.fechaResolucion ?? '-',
    // RF-INC-04: desde la apertura hasta la resolución, o hasta ahora si sigue pendiente; la cancelada no lo cuenta
    (i) => formatearTiempo(i.minutos) || '-',
  ];

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      llenarTabla('tablaIncidencias', await llamarApi(API_INCIDENCIAS), CELDAS, 'No tenés incidencias asignadas.');
    } catch (error) {
      llenarTabla('tablaIncidencias', [], CELDAS, escaparHtml(error.message));
    }
  });
})();
