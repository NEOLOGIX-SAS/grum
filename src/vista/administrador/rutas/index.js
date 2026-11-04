(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;

  // una función por columna, en el orden de los títulos de rutas/index.php
  const CELDAS = [
    (r) => `<a href="ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    generarCeldaEstadoRuta,
    (r) => escaparHtml(r.matricula),
    (r) => escaparHtml(r.instalacion),
    (r) => r.inicio,
    (r) => (r.idIncidencia ? `Incidencia #${r.idIncidencia}` : `${r.paradas} ${r.paradas === 1 ? 'contenedor' : 'contenedores'}`),
    // RF-RUT-02: solo se modifica la ruta programada, que no está iniciada y no terminó, o terminó pero tiene frecuencia
    (r) =>
      r.estado === 'Programada'
        ? `<div class="acciones-tabla"><a href="modificar.php?id=${r.id}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a></div>`
        : '',
  ];

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaRutas', `${API_RUTAS}?accion=listar`, CELDAS, 'No se encontraron rutas.');
  });
})();
