(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleContenedor');

  // RF-CON-04: el contenedor desplegado y funcional que lleva más de 72 horas sin recoger lleva un aviso
  function generarDetalleRecogida(c) {
    const fecha = c.ultimaRecogida ?? 'Nunca se recogió';
    return c.sinRecoger ? `${fecha} <span class="status-chip status-chip-revision">Más de 72 h sin recoger</span>` : fecha;
  }

  // RF-INC-04: las incidencias del contenedor, con el tiempo desde su apertura y la última ruta no cancelada que la resuelve
  const CELDAS_INCIDENCIAS = [
    (i) => `<a href="../incidencias/ver.php?id=${i.id}" class="enlace-detalle"><strong>#${i.id}</strong></a>`,
    (i) => escaparHtml(i.motivo),
    (i) => `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[i.estado]}">${i.estado}</span>`,
    (i) => i.fecha,
    (i) => i.fechaResolucion ?? '-',
    (i) => formatearTiempo(i.minutos) || '-',
    (i) => (i.idRuta ? `<a href="../rutas/ver.php?id=${i.idRuta}" class="enlace-detalle">${i.codigoRuta}</a>` : 'Sin ruta'),
  ];

  const CELDAS_RUTAS = [
    (r) => `<a href="../rutas/ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    (r) => r.orden,
    (r) => r.inicio,
  ];

  function mostrar(c) {
    llenarDatos('datosContenedor', [
      ['ID', c.id],
      ['Tipo de residuo', escaparHtml(c.tipo)],
      ['Estado operativo', `<span class="status-chip status-chip-${CHIP_ESTADO_CONTENEDOR[c.estado]}">${escaparHtml(c.estado)}</span>`],
      // cuarto en la lista para quedar en la columna de la derecha, ocupando las dos filas
      ['Última recogida', generarDetalleRecogida(c), 'datos-fila-doble'],
      ['Uso', c.esRepuesto ? 'Repuesto' : 'Desplegado'],
      ['Capacidad total', `${Number(c.capacidad).toLocaleString('es-UY')} litros`],
      ['Fecha de alta', c.fechaAlta],
    ]);

    llenarDatos('datosUbicacion', [
      ['Latitud', c.latitud],
      ['Longitud', c.longitud],
    ]);
    mostrarUbicacionContenedor('mapaContenedor', c);
    elegir('accionesUbicacion').innerHTML =
      `<a href="../mapa/index.php?contenedor=${c.id}" class="btn btn-ghost">Abrir en el mapa</a>` +
      `<a href="${URL_GOOGLE_MAPS}${c.latitud},${c.longitud}" class="btn btn-ghost" target="_blank" rel="noopener">Ver en Google Maps</a>`;

    // RF-CON-03: desde el contenedor se consulta a qué rutas está asociado
    llenarTabla('tablaRutas', c.rutas, CELDAS_RUTAS, 'No está asociado a ninguna ruta.');
    iniciarBusqueda('tablaIncidencias', `${URL_APIS}incidencias.php?accion=listar&contenedor=${c.id}`, CELDAS_INCIDENCIAS, 'No tiene incidencias reportadas.');

    llenarDatos('datosCambios', [
      ['Última modificación', c.fechaModificacion ? `${c.fechaModificacion} por ${escaparHtml(c.modificador)} (#${c.idModificador})` : 'Sin modificaciones'],
    ]);

    elegir('accionesDetalle').insertAdjacentHTML(
      'afterbegin',
      `<a href="modificar.php?id=${c.id}" class="btn btn-accent" id="btnModificar">Modificar</a>` +
        '<button type="button" class="btn btn-peligro" id="btnEliminar">Eliminar</button>'
    );
    elegir('btnEliminar').addEventListener('click', () => eliminarContenedor(c));
  }

  // RF-CON-05: el contenedor eliminado no se muestra más, así que la página se queda con el aviso y el botón para volver
  async function eliminarContenedor(c) {
    if (!(await confirmarEliminarContenedor(c.id))) return;
    try {
      await enviarJson(`${API_CONTENEDORES}?accion=eliminar`, 'POST', { idContenedor: c.id });
    } catch (error) {
      alert('No se pudo eliminar el contenedor: ' + error.message);
      return;
    }
    elegir('btnModificar').remove();
    elegir('btnEliminar').remove();
    elegir('contenidoDetalle').hidden = true;
    mostrarAvisoExito(`Contenedor ${c.id} eliminado.`);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      mostrar(await llamarApi(`${API_CONTENEDORES}?accion=detalle&id=${vista.dataset.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
