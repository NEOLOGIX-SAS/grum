(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/vecino/api/incidencias.php';
  // la foto la entrega la api del administrador, que también se la muestra al vecino que reportó la incidencia
  const API_FOTO = '../../../controlador/administrador/api/incidencias.php?accion=foto';
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleIncidencia');

  function mostrar(i) {
    llenarDatos('datosIncidencia', [
      ['ID', `#${i.id}`],
      ['Motivo', escaparHtml(i.motivo)],
      ['Estado', `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[i.estado]}">${i.estado}</span>`],
      ['Fecha de creación', i.fecha],
      ['Fecha de resolución', i.fechaResolucion ?? 'Sin resolver'],
      ['Tiempo transcurrido', formatearTiempoIncidencia(i)],
    ]);
    elegir('descripcionIncidencia').textContent = i.descripcion;
    // si la foto no carga, queda su texto alternativo
    elegir('enlaceFoto').hidden = !i.tieneFoto;
    if (i.tieneFoto) {
      const urlFoto = `${API_FOTO}&id=${i.id}`;
      elegir('enlaceFoto').href = urlFoto;
      elegir('fotoIncidencia').src = urlFoto;
      elegir('fotoIncidencia').alt = `Foto de la incidencia #${i.id}`;
    }

    // RF-CON-05: el contenedor eliminado llega sin ubicación, porque ya no se muestra en el mapa
    const eliminado = i.latitud === null;
    llenarDatos('datosContenedor', [
      ['ID', `#${i.idContenedor}`],
      ['Tipo de residuo', escaparHtml(i.tipoResiduo)],
      ...(eliminado ? [['Ubicación', 'El contenedor ya no está en servicio']] : []),
    ]);
    elegir('mapaIncidencia').hidden = eliminado;
    if (!eliminado) mostrarUbicacionContenedor('mapaIncidencia', { id: i.idContenedor, tipo: i.tipoResiduo, latitud: i.latitud, longitud: i.longitud });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      mostrar(await llamarApi(`${API_INCIDENCIAS}?accion=detalle&id=${vista.dataset.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
