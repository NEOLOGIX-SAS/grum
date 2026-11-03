(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/cuadrillero/api/incidencias.php';
  // la foto la entrega la api del administrador, que también se la muestra al cuadrillero que tiene asignada la incidencia
  const API_FOTO = '../../../controlador/administrador/api/incidencias.php?accion=foto';
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleIncidencia');
  const URL_DETALLE = `${API_INCIDENCIAS}?accion=detalle&id=${vista.dataset.id}`;

  // los datos que cambian al resolverla: el estado, la resolución, el tiempo y el botón
  function mostrarEstado(i) {
    llenarDatos('datosIncidencia', [
      ['ID', `#${i.id}`],
      ['Motivo', escaparHtml(i.motivo)],
      ['Estado', `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[i.estado]}">${i.estado}</span>`],
      // RF-RUT-03: la incidencia se muestra con su ruta asociada
      ['Ruta', `<a href="../rutas/ver.php?id=${i.idRuta}" class="enlace-detalle"><strong>${i.codigoRuta}</strong></a> <span class="status-chip status-chip-${CHIP_ESTADO_RUTA[i.estadoRuta]}">${i.estadoRuta}</span>`],
      ['Fecha de creación', i.fecha],
      ['Fecha de resolución', i.fechaResolucion ?? 'Sin resolver'],
      ['Tiempo transcurrido', formatearTiempoIncidencia(i)],
    ]);

    elegir('btnResolver')?.remove();
    // RF-INC-02: el cuadrillero solo la pasa a "Resuelta", mientras su ruta está en curso
    if (i.puedeResolver) {
      elegir('accionesDetalle').insertAdjacentHTML('afterbegin', '<button type="button" class="btn btn-accent" id="btnResolver">Marcar como resuelta</button>');
      elegir('btnResolver').addEventListener('click', () => resolverIncidencia(i));
    }
  }

  async function resolverIncidencia(i) {
    const confirmado = await confirmar(
      { titulo: 'Marcar como resuelta', boton: 'Marcar como resuelta', cancelar: 'Volver' },
      `La incidencia #${i.id} pasa a "Resuelta" con la fecha y hora de ahora. Después no se puede volver atrás.`
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_INCIDENCIAS}?accion=resolver`, 'POST', { idIncidencia: i.id });
    } catch (error) {
      alert(`No se pudo marcar como resuelta: ${error.message}`);
      return;
    }
    mostrarAvisoExito(`Incidencia #${i.id} resuelta.`);
    try {
      mostrarEstado(await llamarApi(URL_DETALLE));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  }

  function mostrar(i) {
    mostrarEstado(i);
    elegir('descripcionIncidencia').textContent = i.descripcion;
    // si la foto no carga, queda su texto alternativo
    elegir('enlaceFoto').hidden = !i.tieneFoto;
    if (i.tieneFoto) {
      const urlFoto = `${API_FOTO}&id=${i.id}`;
      elegir('enlaceFoto').href = urlFoto;
      elegir('fotoIncidencia').src = urlFoto;
      elegir('fotoIncidencia').alt = `Foto de la incidencia #${i.id}`;
    }

    // RF-CON-02: el cuadrillero ve el ID y la ubicación del contenedor; RF-CON-05: el eliminado llega sin ubicación, porque ya no se muestra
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
      mostrar(await llamarApi(URL_DETALLE));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
