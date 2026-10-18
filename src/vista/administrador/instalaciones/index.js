(function () {
  'use strict';

  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;

  // una función por columna, en el orden de los títulos de instalaciones.php
  const CELDAS = [
    (i) => i.id,
    (i) => `<a href="ver.php?id=${i.id}" class="enlace-detalle"><strong>${escaparHtml(i.nombre)}</strong></a>`,
    (i) => escaparHtml(i.tipo),
    (i) => `<span class="status-chip status-chip-${CHIP_ESTADO_INSTALACION[i.estado]}">${escaparHtml(i.estado)}</span>`,
    (i) => escaparHtml(i.tiposResiduo ?? '—'),
    (i) => formatearKilos(i.capacidadTotal),
    generarOcupacionInstalacion,
    (i) => `${i.maquinaria} ${i.maquinaria === 1 ? 'unidad' : 'unidades'}`,
    (i) =>
      `<div class="acciones-tabla"><a href="modificar.php?id=${i.id}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a></div>`,
  ];

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaInstalaciones', `${API_INSTALACIONES}?accion=listar`, CELDAS, 'No se encontraron instalaciones.');
  });
})();
