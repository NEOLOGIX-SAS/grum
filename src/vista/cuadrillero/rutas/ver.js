(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/cuadrillero/api/rutas.php';
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleRuta');
  const URL_DETALLE = `${API_RUTAS}?accion=detalle&id=${vista.dataset.id}`;

  const generarChip = (clase, texto) => `<span class="status-chip status-chip-${clase}">${escaparHtml(texto)}</span>`;

  // RF-RUT-03, RF-INS-03: los avisos de la ruta van junto a su estado
  const generarEstado = (r) => [generarChip(CHIP_ESTADO_RUTA[r.estado], r.estado), ...listarAvisosRuta(r).map((aviso) => generarChip('baja', aviso))].join(' ');

  // RF-RUT-03: la cuadrilla con su coordinador
  const CELDAS_CUADRILLA = [
    (c) => escaparHtml(c.nombre),
    (c) => (c.esCoordinador ? 'Coordinador' : 'Integrante'),
    (c) => (c.estaTrabajando ? 'Sí' : 'No'),
  ];

  // RF-MAP-04: los contenedores en orden de visita; RF-CON-02: el cuadrillero ve su ID acá y su ubicación en el mapa del recorrido
  const CELDAS_PARADAS = [
    (p) => p.orden,
    (p) => `#${p.id}`,
    (p) => p.ultimaRecogida ?? 'Sin recoger',
  ];

  // la ruta que se está mirando, con sus datos al último pedido
  let ruta = null;

  // RF-RUT-04: con la incidencia en curso, el coordinador elige si se resolvió al liberar el camión; son dos botones porque cerrar
  // una confirmación no puede tomarse como un "no"
  function generarBotones(r) {
    const botones = [];
    // CU-09 paso 6: toda la cuadrilla registra las recogidas desde la página de la ruta en curso
    if (r.estado === 'En curso') {
      botones.push(`<a href="en-curso.php?id=${r.id}" class="btn btn-accent" data-accion="en-curso">Ir a la ruta en curso</a>`);
    }
    if (r.esCoordinador && r.estado === 'Programada') {
      botones.push('<button type="button" class="btn btn-accent" data-accion="iniciar">Iniciar ruta</button>');
    }
    if (r.puedeLiberarCamion && r.estadoIncidencia === 'En curso') {
      botones.push(
        '<button type="button" class="btn btn-accent" data-accion="liberar" data-resuelta="true">Liberar camión: incidencia resuelta</button>',
        '<button type="button" class="btn btn-ghost" data-accion="liberar" data-resuelta="false">Liberar camión: incidencia sin resolver</button>'
      );
    } else if (r.puedeLiberarCamion) {
      botones.push('<button type="button" class="btn btn-accent" data-accion="liberar">Liberar camión</button>');
    }
    return botones.join('');
  }

  // RF-INS-03: el coordinador ve por qué la ruta todavía no puede iniciarse (la hora, el camión, la cuadrilla o el destino)
  function mostrarAvisoInicio(r) {
    const motivo = r.esCoordinador && r.estado === 'Programada' ? r.bloqueoInicio : null;
    elegir('avisoInicio').innerHTML = motivo
      ? `<p class="aviso-advertencia" role="status">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" />
          </svg>
          <span>${escaparHtml(motivo)}</span>
        </p>`
      : '';
  }

  // los datos que cambian al iniciar la ruta o liberar el camión: el estado, el camión, la cuadrilla, la incidencia y los botones
  function mostrarEstado(r) {
    ruta = r;
    llenarDatos('datosRuta', [
      ['ID', r.codigo],
      ['Tipo', escaparHtml(r.tipo)],
      ['Tipo de residuo', escaparHtml(r.tipoResiduo)],
      ['Estado', generarEstado(r), 'datos-fila-doble'],
      ['Fecha y hora de inicio', r.fechaInicio],
      ['Frecuencia', escaparHtml(formatearFrecuencia(r.dias))],
      ...(r.estado === 'Programada' ? [['Próximo inicio', r.proximoInicio]] : []),
    ]);

    llenarDatos('datosDestino', [
      ['Camión', `${escaparHtml(r.matricula)} ${generarChip(CHIP_ESTADO_CAMION[r.estadoCamion], r.estadoCamion)}`],
      ['Instalación de destino', escaparHtml(r.instalacion)],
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

    mostrarAvisoInicio(r);
    const acciones = elegir('accionesDetalle');
    acciones.querySelectorAll('[data-accion]').forEach((boton) => boton.remove());
    acciones.insertAdjacentHTML('afterbegin', generarBotones(r));
  }

  // vuelve a pedir la ruta y muestra lo que cambió; devuelve la ruta, o null si falló
  async function actualizarRuta() {
    try {
      const r = await llamarApi(URL_DETALLE);
      mostrarEstado(r);
      return r;
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
      return null;
    }
  }

  // manda la acción; devuelve si salió bien
  async function enviarAccion(accion, datos, fallo) {
    try {
      await enviarJson(`${API_RUTAS}?accion=${accion}`, 'POST', datos);
      return true;
    } catch (error) {
      alert(`${fallo}: ${error.message}`);
      return false;
    }
  }

  // CU-09: con los datos al momento, si algo impide iniciarla se avisa; si no, el coordinador confirma el inicio
  async function iniciarRuta() {
    const r = await actualizarRuta();
    if (!r || r.estado !== 'Programada') return;
    if (r.bloqueoInicio) {
      alert(`No se puede iniciar la ruta: ${r.bloqueoInicio}`);
      return;
    }
    const confirmado = await confirmar(
      { titulo: 'Iniciar ruta', boton: 'Iniciar ruta', cancelar: 'Volver' },
      `La cuadrilla pasa a estar trabajando, el camión ${r.matricula} queda en circulación y ${r.instalacion} queda esperando su llegada.`
    );
    // al iniciar, la cuadrilla pasa a la página de la ruta en curso
    if (confirmado && (await enviarAccion('iniciar', { idRuta: r.id }, 'No se pudo iniciar la ruta'))) location.href = `en-curso.php?id=${r.id}`;
  }

  // RF-RUT-04: el coordinador deja el camión "Disponible" cuando dejan de usarlo; resuelta es null si no hay incidencia en curso
  async function liberarCamion(resuelta) {
    const r = ruta;
    let mensaje = `El camión ${r.matricula} queda "Disponible" para otras rutas.`;
    if (resuelta === true) mensaje = `La incidencia #${r.idIncidencia} pasa a "Resuelta" y el camión ${r.matricula} queda "Disponible".`;
    if (resuelta === false) {
      mensaje = `La incidencia #${r.idIncidencia} vuelve a "Abierta", para que un administrador planifique otra ruta, y el camión ${r.matricula} queda "Disponible".`;
    }
    const confirmado = await confirmar({ titulo: 'Liberar camión', boton: 'Liberar camión', cancelar: 'Volver' }, mensaje);
    if (confirmado && (await enviarAccion('liberar-camion', { idRuta: r.id, resuelta }, 'No se pudo liberar el camión'))) {
      mostrarAvisoExito(`Camión ${r.matricula} liberado.`);
      actualizarRuta();
    }
  }

  function mostrar(r) {
    mostrarEstado(r);
    llenarDatos('datosRecorrido', [
      ['Paradas', formatearParadas(r.paradas.length)],
      ['Distancia total', '<span id="distanciaRuta">Calculando…</span>'],
    ]);
    mostrarRecorridoRuta('mapaRuta', 'distanciaRuta', r);
    llenarTabla('tablaParadas', r.paradas, CELDAS_PARADAS, 'La ruta no tiene paradas.');
  }

  document.addEventListener('DOMContentLoaded', async () => {
    elegir('accionesDetalle').addEventListener('click', (evento) => {
      const boton = evento.target.closest('button[data-accion]');
      if (!boton) return;
      if (boton.dataset.accion === 'iniciar') iniciarRuta();
      else liberarCamion(boton.dataset.resuelta === undefined ? null : boton.dataset.resuelta === 'true');
    });

    try {
      mostrar(await llamarApi(URL_DETALLE));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
