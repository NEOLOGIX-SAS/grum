(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/operario/api/rutas.php';
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleRuta');
  const URL_DETALLE = `${API_RUTAS}?accion=detalle&id=${vista.dataset.id}`;
  const inputEntrada = elegir('inputEntrada');

  // la ruta que se está mirando, con sus datos al último pedido
  let ruta = null;

  const generarChip = (clase, texto) => `<span class="status-chip status-chip-${clase}">${escaparHtml(texto)}</span>`;

  // RF-INS-03: los avisos de la ruta (atrasada o con el destino no activo) van junto a su estado
  const generarEstado = (r) => [generarChip(CHIP_ESTADO_RUTA[r.estado], r.estado), ...listarAvisosRuta(r).map((aviso) => generarChip('baja', aviso))].join(' ');

  const CELDAS_CUADRILLA = [(c) => escaparHtml(c.nombre), (c) => (c.esCoordinador ? 'Coordinador' : 'Integrante')];

  const CELDAS_PARADAS = [(p) => p.orden, (p) => `#${p.id}`];

  // la ocupación de la instalación en kilos y en porcentaje de su capacidad total
  const formatearOcupacion = (kilos, total) => `${formatearKilos(kilos)} (${Math.floor((kilos / total) * 100)}%)`;

  function mostrarEstado(r) {
    ruta = r;
    llenarDatos('datosRuta', [
      ['ID', r.codigo],
      ['Tipo', escaparHtml(r.tipo)],
      ['Tipo de residuo', escaparHtml(r.tipoResiduo)],
      ['Estado', generarEstado(r), 'datos-fila-doble'],
      ['Fecha y hora de inicio', r.fechaInicio],
      ...(r.estado === 'Programada' ? [['Próximo inicio', r.proximoInicio]] : []),
      // RF-RUT-04: cuándo salió el camión que se está esperando
      ...(r.estado === 'En curso' ? [['Salió', r.ultimoInicio]] : []),
      ['Camión', `${escaparHtml(r.matricula)} ${generarChip(CHIP_ESTADO_CAMION[r.estadoCamion], r.estadoCamion)}`],
    ]);

    llenarTabla('tablaCuadrilla', r.cuadrilla, CELDAS_CUADRILLA, 'La ruta no tiene cuadrilla asignada.');

    // RF-INC-03: la ruta de resolución está asociada a una única incidencia
    if (r.idIncidencia) {
      elegir('bloqueIncidencia').hidden = false;
      llenarDatos('datosIncidencia', [
        ['ID', `#${r.idIncidencia}`],
        ['Motivo', escaparHtml(r.motivoIncidencia)],
      ]);
    }

    llenarTabla('tablaParadas', r.paradas, CELDAS_PARADAS, 'La ruta no tiene paradas.');

    // RF-INS-04: solo se recibe el camión de una ruta en curso
    elegir('btnRecepcion')?.remove();
    if (r.estado === 'En curso') {
      elegir('accionesDetalle').insertAdjacentHTML('afterbegin', '<button type="button" class="btn btn-accent" id="btnRecepcion">Registrar recepción y finalizar</button>');
      elegir('btnRecepcion').addEventListener('click', abrirRecepcion);
    } else {
      elegir('formRecepcion').hidden = true;
    }
  }

  // CU-10, paso 3: la entrada se suma a la ocupación actual, que no puede pasar la capacidad total más la tolerancia
  function abrirRecepcion() {
    const i = ruta.instalacion;
    inputEntrada.max = Number(i.capacidadTotal) + Number(i.tolerancia) - Number(i.capacidadOcupada);
    elegir('recepcionActual').textContent = `${i.nombre} tiene ${formatearOcupacion(Number(i.capacidadOcupada), Number(i.capacidadTotal))} ocupados.`;
    elegir('formRecepcion').hidden = false;
    mostrarResultado();
    inputEntrada.focus();
  }

  // cómo queda la instalación con la entrada escrita; pasada la capacidad total más la tolerancia, el campo queda inválido
  function mostrarResultado() {
    const i = ruta.instalacion;
    const entrada = inputEntrada.valueAsNumber;
    inputEntrada.setCustomValidity(
      entrada > Number(inputEntrada.max) ? `La instalación puede recibir hasta ${formatearKilos(inputEntrada.max)}, su capacidad total más la tolerancia.` : ''
    );
    elegir('recepcionResultado').textContent = Number.isNaN(entrada) || entrada < 0
      ? ''
      : `Con esta entrada queda en ${formatearOcupacion(Number(i.capacidadOcupada) + entrada, Number(i.capacidadTotal))}.`;
  }

  // RF-INS-03: después de la recepción, la advertencia de capacidad desde el 80%
  function mostrarAvisoCapacidad(advertencia) {
    elegir('avisoCapacidad').innerHTML = advertencia
      ? `<p class="aviso-advertencia" role="status">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" />
          </svg>
          <span>${escaparHtml(advertencia)}</span>
        </p>`
      : '';
  }

  // CU-10, pasos 4 y 5: con la confirmación, la ruta queda finalizada y la entrada se suma a la instalación
  async function finalizarRuta(evento) {
    evento.preventDefault();
    if (!evento.target.reportValidity()) return;
    const r = ruta;
    const entrada = inputEntrada.valueAsNumber;
    const quedaEn = formatearOcupacion(Number(r.instalacion.capacidadOcupada) + entrada, Number(r.instalacion.capacidadTotal));
    const confirmado = await confirmar(
      { titulo: 'Finalizar ruta', boton: 'Finalizar ruta', cancelar: 'Volver' },
      `La ruta ${r.codigo} queda finalizada: la cuadrilla deja de estar trabajando, el camión ${r.matricula} queda "No disponible" y ${r.instalacion.nombre} pasa a ${quedaEn}.`
    );
    if (!confirmado) return;

    let instalacion;
    try {
      instalacion = await enviarJson(`${API_RUTAS}?accion=finalizar`, 'POST', { idRuta: r.id, entrada });
    } catch (error) {
      alert(`No se pudo finalizar la ruta: ${error.message}`);
      return;
    }
    evento.target.reset();
    elegir('formRecepcion').hidden = true;
    mostrarAvisoExito(`Ruta ${r.codigo} finalizada. ${instalacion.nombre} queda en ${formatearOcupacion(Number(instalacion.capacidadOcupada), Number(instalacion.capacidadTotal))}.`);
    mostrarAvisoCapacidad(instalacion.advertencia);
    try {
      mostrarEstado(await llamarApi(URL_DETALLE));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    inputEntrada.addEventListener('input', mostrarResultado);
    elegir('formRecepcion').addEventListener('submit', finalizarRuta);
    elegir('btnCancelarRecepcion').addEventListener('click', () => {
      elegir('formRecepcion').reset();
      elegir('formRecepcion').hidden = true;
    });

    try {
      mostrarEstado(await llamarApi(URL_DETALLE));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
