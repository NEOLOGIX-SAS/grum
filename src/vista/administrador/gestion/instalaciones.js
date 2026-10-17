(function () {
  'use strict';

  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  // RF-INS-03: el porcentaje de ocupación lleva aviso desde el 80% y otro color al llegar al 100%
  const CHIP_CAPACIDAD = { advertencia: 'revision', llena: 'baja' };

  const formatearKilos = (valor) => `${Number(valor).toLocaleString('es-UY')} kg`;

  function generarCeldaOcupacion(i) {
    const porcentaje = `${i.porcentaje}%`;
    const chip = CHIP_CAPACIDAD[i.nivelCapacidad];
    return `${formatearKilos(i.capacidadOcupada)} ` + (chip ? `<span class="status-chip status-chip-${chip}">${porcentaje}</span>` : `(${porcentaje})`);
  }

  // una función por columna, en el orden de los títulos de instalaciones.php
  const CELDAS = [
    (i) => i.id,
    (i) => `<a href="instalaciones/instalacion.php?id=${i.id}" class="enlace-detalle"><strong>${escaparHtml(i.nombre)}</strong></a>`,
    (i) => escaparHtml(i.tipo),
    (i) => `<span class="status-chip status-chip-${CHIP_ESTADO_INSTALACION[i.estado]}">${escaparHtml(i.estado)}</span>`,
    (i) => escaparHtml(i.tiposResiduo ?? '—'),
    (i) => formatearKilos(i.capacidadTotal),
    generarCeldaOcupacion,
    (i) => `${i.maquinaria} ${i.maquinaria === 1 ? 'unidad' : 'unidades'}`,
    (i) =>
      `<div class="acciones-tabla"><a href="instalaciones/modificar.php?id=${i.id}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a></div>`,
  ];

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaInstalaciones', `${API_INSTALACIONES}?accion=listar`, CELDAS, 'No se encontraron instalaciones.');
  });
})();
