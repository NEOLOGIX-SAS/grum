(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;

  const AVISO_ATRASADA = 'Programación atrasada: la ruta no se inició a su hora';

  // RF-RUT-03, RF-INS-03: la ruta programada que pasó su hora sin iniciarse o que tiene un destino que no está activo lleva un "!" que muestra sus avisos al pasar el mouse, uno por línea
  function generarCeldaEstado(r) {
    const avisos = [];
    if (r.atrasada) avisos.push(AVISO_ATRASADA);
    if (r.estado === 'Programada' && r.estadoInstalacion !== 'Activa') avisos.push(`Destino no activo (${r.estadoInstalacion})`);
    const chipEstado = `<span class="status-chip status-chip-${CHIP_ESTADO_RUTA[r.estado]}">${r.estado}</span>`;
    if (!avisos.length) return chipEstado;
    const texto = avisos.join('\n');
    return `${chipEstado} <span class="status-chip status-chip-baja" title="${texto}" aria-label="${texto}">!</span>`;
  }

  // una función por columna, en el orden de los títulos de rutas/index.php
  const CELDAS = [
    (r) => `<a href="ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    generarCeldaEstado,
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
