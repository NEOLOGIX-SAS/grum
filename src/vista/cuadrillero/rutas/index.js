(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/cuadrillero/api/rutas.php?accion=asignadas';

  // una función por columna, en el orden de los títulos de rutas/index.php
  const CELDAS = [
    (r) => `<a href="ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    generarCeldaEstadoRuta,
    // CU-09 1a: con frecuencia, la próxima salida es el próximo día marcado; la finalizada y la cancelada ya no salen
    (r) => r.proximoInicio ?? '—',
    (r) => escaparHtml(formatearFrecuencia(r.dias)),
    (r) => escaparHtml(r.matricula),
    (r) => escaparHtml(r.instalacion),
    (r) => (r.esCoordinador ? 'Vos' : escaparHtml(r.coordinador ?? SIN_DATOS)),
  ];

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      llenarTabla('tablaRutas', await llamarApi(API_RUTAS), CELDAS, 'No tenés rutas asignadas.');
    } catch (error) {
      llenarTabla('tablaRutas', [], CELDAS, escaparHtml(error.message));
    }
  });
})();
