(function () {
  'use strict';

  const API_INCIDENCIAS = `${URL_APIS}incidencias.php`;

  // una función por columna, en el orden de los títulos de incidencias/index.php
  const CELDAS = [
    (i) => `<a href="ver.php?id=${i.id}" class="enlace-detalle"><strong>#${i.id}</strong></a>`,
    (i) => escaparHtml(i.motivo),
    (i) => `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[i.estado]}">${i.estado}</span>`,
    (i) => generarEnlaceContenedor(i.idContenedor, i.estadoContenedor),
    (i) => i.fecha,
    (i) => i.fechaResolucion ?? '—',
    // RF-INC-04: desde la apertura hasta la resolución, o hasta ahora si sigue pendiente; la cancelada no lo cuenta
    (i) => formatearTiempo(i.minutos) || '—',
    // la última ruta no cancelada que la resuelve
    (i) => (i.idRuta ? `<a href="../rutas/ver.php?id=${i.idRuta}" class="enlace-detalle">${i.codigoRuta}</a>` : 'Sin ruta'),
  ];

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaIncidencias', `${API_INCIDENCIAS}?accion=listar`, CELDAS, 'No se encontraron incidencias.');
  });
})();
