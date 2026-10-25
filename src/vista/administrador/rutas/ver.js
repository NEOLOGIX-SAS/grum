(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleRuta');

  const generarChip = (clase, texto) => `<span class="status-chip status-chip-${clase}">${escaparHtml(texto)}</span>`;

  // RF-RUT-03, RF-INS-03: los avisos de la ruta van junto a su estado; RF-REP-01: los contenedores de una recolección programada que dejaron
  // de estar funcionales son una advertencia, porque no impiden iniciarla (la resolución va justamente a un contenedor con problemas)
  function generarEstado(r) {
    const noFuncionales = r.estado === 'Programada' && r.tipo === 'Recolección' ? r.paradas.filter((p) => p.estado !== 'Funcional').length : 0;
    return [
      generarChip(CHIP_ESTADO_RUTA[r.estado], r.estado),
      ...listarAvisosRuta(r).map((aviso) => generarChip('baja', aviso)),
      ...(noFuncionales ? [generarChip('revision', `${noFuncionales} ${noFuncionales === 1 ? 'contenedor no funcional' : 'contenedores no funcionales'}`)] : []),
    ].join(' ');
  }

  // días de la frecuencia; con los siete, "Todos los días"
  function formatearFrecuencia(dias) {
    if (!dias) return 'Sin frecuencia';
    return dias.split(', ').length === 7 ? 'Todos los días' : dias;
  }

  const formatearParadas = (cantidad) => `${cantidad} ${cantidad === 1 ? 'contenedor' : 'contenedores'}`;

  // RF-RUT-03: la cuadrilla con su coordinador; desde el nombre se abre la consulta del empleado
  const CELDAS_CUADRILLA = [
    (c) => `<a href="../usuarios/ver.php?id=${c.id}&desde=empleados" class="enlace-detalle"><strong>${escaparHtml(c.nombre)}</strong></a>`,
    (c) => (c.esCoordinador ? 'Coordinador' : 'Integrante'),
    (c) => (c.estaTrabajando ? 'Sí' : 'No'),
  ];

  // RF-MAP-04: los contenedores en orden de visita; RF-CON-05: el eliminado ya no se consulta, así que queda sin enlace ni chip
  const CELDAS_PARADAS = [
    (p) => p.orden,
    (p) => generarEnlaceContenedor(p.id, p.estado),
    (p) => (p.estado === 'Eliminado' ? 'Eliminado' : generarChip(CHIP_ESTADO_CONTENEDOR[p.estado], p.estado)),
    (p) => p.ultimaRecogida ?? 'Sin recoger',
  ];

  // RF-MAP-04: mapa fijo con las paradas y el destino, y el recorrido con la distancia total cuando llega de OSRM; para moverse está el mapa global
  async function mostrarRecorrido(r) {
    const puntos = obtenerPuntosRuta(r.paradas, r);
    const color = obtenerColorRuta(r.id);
    let mapa = null;
    if (typeof L === 'undefined') {
      elegir('mapaRuta').textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
    } else {
      mapa = L.map('mapaRuta', OPCIONES_MAPA_FIJO);
      agregarMapaBase(mapa);
      r.paradas.forEach((p) =>
        L.circleMarker(obtenerPosicion(p), { radius: 5, color, fillColor: color, fillOpacity: 1, weight: 1 })
          .bindTooltip(`Parada ${p.orden} - contenedor #${p.id}`)
          .addTo(mapa)
      );
      L.marker(obtenerPosicion(r), {
        interactive: false,
        icon: L.divIcon({ className: '', html: generarMarcaInstalacion({ tipo: r.tipoInstalacion, tiposResiduo: r.residuosDestino }), iconSize: [40, 40], iconAnchor: [20, 20] }),
      }).addTo(mapa);
      mapa.fitBounds(L.latLngBounds(puntos), { padding: [24, 24] });
    }

    const { linea, metros, porCalles } = await mostrarCargaMapa(mapa, trazarRecorrido(puntos));
    elegir('distanciaRuta').textContent = formatearKm(metros) + (porCalles ? '' : ' (en línea recta: no se pudo consultar el trazado por calles)');
    if (mapa) L.polyline(linea, { color, weight: 5, opacity: 0.85, interactive: false }).addTo(mapa);
  }

  // RF-RUT-04: sin operario, la ruta la finalizó el sistema al cancelarse su incidencia
  const formatearFinalizacion = (r) =>
    r.idOperario ? `${r.ultimaFinalizacion} por ${escaparHtml(r.operario)} (#${r.idOperario})` : `${r.ultimaFinalizacion} por el sistema, al cancelarse la incidencia`;

  // los datos, el estado y el registro de cambios, que se vuelven a mostrar al cancelar la ruta
  function mostrarEstado(r) {
    llenarDatos('datosRuta', [
      ['ID', r.codigo],
      ['Tipo', escaparHtml(r.tipo)],
      ['Tipo de residuo', escaparHtml(r.tipoResiduo)],
      ['Estado', generarEstado(r), 'datos-fila-doble'],
      ['Fecha y hora de inicio', r.fechaInicio],
      ['Frecuencia', escaparHtml(formatearFrecuencia(r.dias))],
      ...(r.estado === 'Programada' ? [['Próximo inicio', r.proximoInicio]] : []),
    ]);

    // la ruta cancelada ya no se modifica, así que su última modificación es la cancelación
    llenarDatos('datosCambios', [
      ['Fecha de creación', r.fechaCreacion],
      ['Última finalización', r.ultimaFinalizacion ? formatearFinalizacion(r) : 'Todavía no se finalizó'],
      ['Última modificación', r.fechaModificacion ? `${r.fechaModificacion} por ${escaparHtml(r.modificador)} (#${r.idModificador})` : 'Sin modificaciones'],
      ...(r.fechaCancelacion ? [['Cancelación', r.fechaCancelacion]] : []),
    ]);

    // el mapa global solo dibuja las rutas programadas o en curso
    const enMapa = r.estado === 'Programada' || r.estado === 'En curso';
    elegir('accionesRecorrido').innerHTML = enMapa ? `<a href="../mapa/index.php?ruta=${r.id}" class="btn btn-ghost">Abrir en el mapa</a>` : '';

    elegir('btnModificar')?.remove();
    elegir('btnCancelar')?.remove();
    // RF-RUT-02: solo se modifica o se cancela la ruta programada, que no está iniciada y no terminó, o terminó pero tiene frecuencia
    if (r.estado === 'Programada') {
      elegir('accionesDetalle').insertAdjacentHTML(
        'afterbegin',
        `<a href="modificar.php?id=${r.id}" class="btn btn-accent" id="btnModificar">Modificar</a>` +
          '<button type="button" class="btn btn-peligro" id="btnCancelar">Cancelar ruta</button>'
      );
      elegir('btnCancelar').addEventListener('click', () => cancelarRuta(r));
    }
  }

  // RF-RUT-02: la ruta cancelada conserva sus datos, pero no vuelve a salir
  async function cancelarRuta(r) {
    const confirmado = await confirmar(
      { titulo: 'Cancelar ruta', boton: 'Cancelar ruta', peligro: true, cancelar: 'Volver' },
      `La ruta ${r.codigo} no vuelve a salir y deja de ocupar a su cuadrilla, su camión y ${r.idIncidencia ? 'su incidencia' : 'sus contenedores'}. ` +
        'Conserva sus datos, pero la cancelación no se puede deshacer.'
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_RUTAS}?accion=cancelar`, 'POST', { idRuta: r.id });
    } catch (error) {
      alert(`No se pudo cancelar la ruta: ${error.message}`);
      return;
    }
    mostrarAvisoExito(`Ruta ${r.codigo} cancelada.`);
    try {
      mostrarEstado(await llamarApi(`${API_RUTAS}?accion=detalle&id=${r.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  }

  function mostrar(r) {
    mostrarEstado(r);

    llenarDatos('datosDestino', [
      ['Camión', `<a href="../camiones/ver.php?matricula=${r.matricula}" class="enlace-detalle"><strong>${r.matricula}</strong></a> ${generarChip(CHIP_ESTADO_CAMION[r.estadoCamion], r.estadoCamion)}`],
      ['Instalación de destino', `<a href="../instalaciones/ver.php?id=${r.idInstalacion}" class="enlace-detalle">${escaparHtml(r.instalacion)}</a>`],
      ['Tipo de instalación', escaparHtml(r.tipoInstalacion)],
      ['Estado del destino', generarChip(CHIP_ESTADO_INSTALACION[r.estadoInstalacion], r.estadoInstalacion)],
    ]);

    llenarTabla('tablaCuadrilla', r.cuadrilla, CELDAS_CUADRILLA, 'La ruta no tiene cuadrilla asignada.');

    // RF-INC-03: la ruta de resolución está asociada a una única incidencia
    if (r.idIncidencia) {
      elegir('bloqueIncidencia').hidden = false;
      llenarDatos('datosIncidencia', [
        ['ID', `<a href="../incidencias/ver.php?id=${r.idIncidencia}" class="enlace-detalle"><strong>#${r.idIncidencia}</strong></a>`],
        ['Motivo', escaparHtml(r.motivoIncidencia)],
        ['Estado', generarChip(CHIP_ESTADO_INCIDENCIA[r.estadoIncidencia], r.estadoIncidencia)],
        ['Descripción', escaparHtml(r.descripcionIncidencia)],
      ]);
    }

    llenarDatos('datosRecorrido', [
      ['Paradas', formatearParadas(r.paradas.length)],
      ['Distancia total', '<span id="distanciaRuta">Calculando…</span>'],
    ]);
    mostrarRecorrido(r);

    llenarTabla('tablaParadas', r.paradas, CELDAS_PARADAS, 'La ruta no tiene paradas.');
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      mostrar(await llamarApi(`${API_RUTAS}?accion=detalle&id=${vista.dataset.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
