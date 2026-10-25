(function () {
  'use strict';

  const API_INCIDENCIAS = `${URL_APIS}incidencias.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleIncidencia');

  const generarChip = (clase, texto) => `<span class="status-chip status-chip-${clase}">${escaparHtml(texto)}</span>`;

  // RF-INC-04: el tiempo desde la apertura, hasta la resolución si ya se resolvió
  function formatearTiempoIncidencia(i) {
    if (i.minutos === null) return 'No se cuenta: la incidencia se canceló';
    return i.estado === 'Resuelta' ? `Se resolvió en ${formatearTiempo(i.minutos)}` : `Abierta hace ${formatearTiempo(i.minutos)}`;
  }

  const CELDAS_RUTAS = [
    (r) => `<a href="../rutas/ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => generarChip(CHIP_ESTADO_RUTA[r.estado], r.estado),
    (r) => r.inicio,
    (r) => escaparHtml(r.matricula),
    (r) => escaparHtml(r.instalacion),
  ];

  // la ruta programada o en curso es la que tiene reservada la incidencia
  const obtenerRutaActiva = (i) => i.rutas.find((r) => r.estado === 'Programada' || r.estado === 'En curso');

  // RF-INC-02: al cancelarse la incidencia, su ruta sin iniciar se cancela y la que está en curso la finaliza el sistema
  function formatearEfectoRuta(ruta) {
    if (!ruta) return '';
    return ruta.estado === 'En curso'
      ? ` Su ruta ${ruta.codigo}, que está en curso, se da por finalizada.`
      : ` Su ruta ${ruta.codigo}, que todavía no salió, se cancela.`;
  }

  async function cancelarIncidencia(i) {
    const confirmado = await confirmar(
      { titulo: 'Cancelar incidencia', boton: 'Cancelar incidencia', peligro: true, cancelar: 'Volver' },
      `La incidencia #${i.id} pasa a estado Cancelada.${formatearEfectoRuta(obtenerRutaActiva(i))} La cancelación no se puede deshacer.`
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_INCIDENCIAS}?accion=cancelar`, 'POST', { idIncidencia: i.id });
    } catch (error) {
      alert(`No se pudo cancelar la incidencia: ${error.message}`);
      return;
    }
    mostrarAvisoExito(`Incidencia #${i.id} cancelada.`);
    try {
      mostrar(await llamarApi(`${API_INCIDENCIAS}?accion=detalle&id=${i.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  }

  // RF-INC-03: la incidencia abierta sin ruta activa se planifica en el alta de rutas; si ya tiene una, se va a ella.
  // RF-INC-02: el administrador solo cancela la incidencia abierta o en curso
  function mostrarAcciones(i) {
    elegir('btnRuta')?.remove();
    elegir('btnCancelar')?.remove();
    const ruta = obtenerRutaActiva(i);
    let botones = '';
    if (ruta) botones += `<a href="../rutas/ver.php?id=${ruta.id}" class="btn btn-ghost" id="btnRuta">Ver ruta ${ruta.codigo}</a>`;
    else if (i.estado === 'Abierta') botones += `<a href="../rutas/nuevo.php?incidencia=${i.id}" class="btn btn-accent" id="btnRuta">Planificar resolución</a>`;
    if (i.estado === 'Abierta' || i.estado === 'En curso') botones += '<button type="button" class="btn btn-peligro" id="btnCancelar">Cancelar incidencia</button>';
    elegir('accionesDetalle').insertAdjacentHTML('afterbegin', botones);
    elegir('btnCancelar')?.addEventListener('click', () => cancelarIncidencia(i));
  }

  function mostrar(i) {
    llenarDatos('datosIncidencia', [
      ['ID', `#${i.id}`],
      ['Motivo', escaparHtml(i.motivo)],
      ['Estado', generarChip(CHIP_ESTADO_INCIDENCIA[i.estado], i.estado)],
      ['Reportada por', `<a href="../usuarios/ver.php?id=${i.idVecino}" class="enlace-detalle">${escaparHtml(i.vecino)}</a> (#${i.idVecino})`],
      ['Fecha de creación', i.fecha],
      ['Fecha de resolución', i.fechaResolucion ?? 'Sin resolver'],
      ['Tiempo transcurrido', formatearTiempoIncidencia(i)],
    ]);
    elegir('descripcionIncidencia').textContent = i.descripcion;
    // la foto la pide la api, que controla quién la ve; si no carga, queda su texto alternativo
    elegir('enlaceFoto').hidden = !i.tieneFoto;
    if (i.tieneFoto) {
      const urlFoto = `${API_INCIDENCIAS}?accion=foto&id=${i.id}`;
      elegir('enlaceFoto').href = urlFoto;
      elegir('fotoIncidencia').src = urlFoto;
      elegir('fotoIncidencia').alt = `Foto de la incidencia #${i.id}`;
    }

    // RF-CON-05: el contenedor eliminado ya no se consulta ni aparece en el mapa global
    const eliminado = i.estadoContenedor === 'Eliminado';
    llenarDatos('datosContenedor', [
      ['ID', generarEnlaceContenedor(i.idContenedor, i.estadoContenedor)],
      ['Tipo de residuo', escaparHtml(i.tipoResiduo)],
      ['Estado operativo', eliminado ? 'Eliminado' : generarChip(CHIP_ESTADO_CONTENEDOR[i.estadoContenedor], i.estadoContenedor)],
    ]);
    mostrarUbicacionContenedor('mapaIncidencia', { id: i.idContenedor, tipo: i.tipoResiduo, latitud: i.latitud, longitud: i.longitud });
    elegir('accionesContenedor').innerHTML = eliminado ? '' : `<a href="../mapa/index.php?contenedor=${i.idContenedor}" class="btn btn-ghost">Abrir en el mapa</a>`;

    llenarTabla('tablaRutas', i.rutas, CELDAS_RUTAS, 'Todavía no se planificó una ruta que la resuelva.');

    llenarDatos('datosCambios', [
      ['Última modificación', i.fechaModificacion ? `${i.fechaModificacion} por ${escaparHtml(i.modificador)} (#${i.idModificador})` : 'Sin modificaciones'],
    ]);

    mostrarAcciones(i);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      mostrar(await llamarApi(`${API_INCIDENCIAS}?accion=detalle&id=${vista.dataset.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
