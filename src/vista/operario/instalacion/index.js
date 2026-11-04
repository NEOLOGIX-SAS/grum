(function () {
  'use strict';

  const API_INSTALACIONES = '../../../controlador/operario/api/instalaciones.php';
  const elegir = (id) => document.getElementById(id);
  const inputOcupacion = elegir('inputOcupacion');

  // la instalación con sus datos al último pedido
  let instalacion = null;

  const formatearUnidades = (cantidad) => `${cantidad} ${cantidad === 1 ? 'unidad' : 'unidades'}`;

  // RF-INS-06: cuántas máquinas de cada tipo del catálogo tiene la instalación
  const CELDAS_MAQUINARIA = [(m) => escaparHtml(m.nombre), (m) => formatearUnidades(m.cantidad)];

  // RF-INS-03: la advertencia de capacidad, desde el 80%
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

  // el total va en el pie, así ordenar la tabla no lo mueve
  function mostrarMaquinaria(maquinaria) {
    llenarTabla('tablaMaquinaria', maquinaria, CELDAS_MAQUINARIA, 'No tiene maquinaria registrada.');
    const tabla = elegir('tablaMaquinaria').closest('table');
    tabla.querySelector('tfoot')?.remove();
    const total = maquinaria.reduce((suma, m) => suma + m.cantidad, 0);
    tabla.insertAdjacentHTML('beforeend', `<tfoot class="fila-total"><tr><td><strong>Total</strong></td><td><strong>${formatearUnidades(total)}</strong></td></tr></tfoot>`);
    instalacion.detalleMaquinaria = maquinaria;
  }

  // RF-INS-02: toda la información de la instalación
  function mostrar(i) {
    instalacion = i;
    llenarDatos('datosInstalacion', [
      ['ID', i.id],
      ['Nombre', escaparHtml(i.nombre)],
      ['Tipo', escaparHtml(i.tipo)],
      ['Estado operativo', `<span class="status-chip status-chip-${CHIP_ESTADO_INSTALACION[i.estado]}">${escaparHtml(i.estado)}</span>`],
      ['Tipos de residuo', escaparHtml(i.tiposResiduo.join(', '))],
      ['Fecha de ingreso', i.fechaIngreso],
    ]);
    llenarDatos('datosCapacidad', [
      ['Capacidad total', formatearKilos(i.capacidadTotal)],
      ['Capacidad ocupada', `${formatearKilos(i.capacidadOcupada)} ${generarOcupacionInstalacion(i)}`],
      ['Tolerancia aceptada', formatearKilos(i.tolerancia)],
    ]);
    mostrarAvisoCapacidad(i.advertencia);

    llenarDatos('datosUbicacion', [
      ['Latitud', i.latitud],
      ['Longitud', i.longitud],
    ]);
    mostrarUbicacionInstalacion('mapaInstalacion', i);
    elegir('accionesUbicacion').innerHTML = `<a href="${URL_GOOGLE_MAPS}${i.latitud},${i.longitud}" class="btn btn-ghost" target="_blank" rel="noopener">Ver en Google Maps</a>`;

    llenarDatos('datosOpcionales', [
      ['Razón social', i.razonSocial && escaparHtml(i.razonSocial)],
      ['RUT', i.rut],
    ]);
    mostrarMaquinaria(i.detalleMaquinaria);
  }

  // RF-INS-03: en servicio, la instalación queda cerrada como destino de rutas al llegar al 100% y vuelve a estar activa al bajar de él
  function describirCambioEstado(ocupacion) {
    const i = instalacion;
    if (i.estado === 'Fuera de servicio') return '';
    if (ocupacion >= Number(i.capacidadTotal) && i.estado !== 'Cerrado por capacidad') {
      return 'La instalación queda "Cerrada por capacidad" y las rutas programadas hacia ella no pueden iniciarse.';
    }
    if (ocupacion < Number(i.capacidadTotal) && i.estado === 'Cerrado por capacidad') return 'La instalación vuelve a estar "Activa" como destino de rutas.';
    return '';
  }

  function abrirOcupacion() {
    const i = instalacion;
    inputOcupacion.max = Number(i.capacidadTotal) + Number(i.tolerancia);
    inputOcupacion.value = Number(i.capacidadOcupada);
    elegir('ocupacionActual').textContent = `Hoy tiene ${formatearOcupacion(i.capacidadOcupada, i.capacidadTotal)} ocupados.`;
    elegir('formOcupacion').hidden = false;
    mostrarResultado();
    inputOcupacion.focus();
  }

  // cómo queda con el valor escrito; pasada la capacidad total más la tolerancia, el campo queda inválido
  function mostrarResultado() {
    const ocupacion = inputOcupacion.valueAsNumber;
    inputOcupacion.setCustomValidity(
      ocupacion > Number(inputOcupacion.max) ? `La capacidad ocupada no puede pasar de ${formatearKilos(inputOcupacion.max)}, la capacidad total más la tolerancia.` : ''
    );
    elegir('ocupacionResultado').textContent = Number.isNaN(ocupacion) || ocupacion < 0
      ? ''
      : `Queda en ${formatearOcupacion(ocupacion, instalacion.capacidadTotal)}. ${describirCambioEstado(ocupacion)}`.trim();
  }

  // RF-INS-02: el cambio de la ocupación se confirma, porque puede cerrar o reabrir la instalación
  async function guardarOcupacion(evento) {
    evento.preventDefault();
    if (!evento.target.reportValidity()) return;
    const i = instalacion;
    const ocupacion = inputOcupacion.valueAsNumber;
    const confirmado = await confirmar(
      { titulo: 'Actualizar capacidad ocupada', boton: 'Guardar', cancelar: 'Volver' },
      `La capacidad ocupada de ${i.nombre} pasa de ${formatearOcupacion(i.capacidadOcupada, i.capacidadTotal)} a ${formatearOcupacion(ocupacion, i.capacidadTotal)}. ${describirCambioEstado(ocupacion)}`.trim()
    );
    if (!confirmado) return;
    try {
      mostrar(await enviarJson(`${API_INSTALACIONES}?accion=ocupacion`, 'POST', { capacidadOcupada: ocupacion }));
    } catch (error) {
      alert(`No se pudo actualizar la capacidad: ${error.message}`);
      return;
    }
    elegir('formOcupacion').hidden = true;
    mostrarAvisoExito(`Capacidad ocupada actualizada: ${formatearOcupacion(instalacion.capacidadOcupada, instalacion.capacidadTotal)}.`);
  }

  // RF-INS-06: mientras se modifica, la tabla se cambia por los campos y el botón queda deshabilitado
  function editarMaquinaria(editando) {
    elegir('tarjetaMaquinaria').hidden = editando;
    elegir('formMaquinaria').hidden = !editando;
    elegir('btnMaquinaria').disabled = editando;
    if (!editando) return;
    elegir('camposMaquinaria').innerHTML = instalacion.detalleMaquinaria
      .map(
        (m) => `<div class="field">
          <label for="maquina${m.id}">${escaparHtml(m.nombre)}</label>
          <input type="number" id="maquina${m.id}" data-tipo="${m.id}" step="1" min="0" value="${m.cantidad}" required />
        </div>`
      )
      .join('');
    elegir('camposMaquinaria').querySelector('input')?.focus();
  }

  async function guardarMaquinaria(evento) {
    evento.preventDefault();
    if (!evento.target.reportValidity()) return;
    const cantidades = Object.fromEntries([...elegir('camposMaquinaria').querySelectorAll('input')].map((input) => [input.dataset.tipo, input.value]));
    try {
      mostrarMaquinaria(await enviarJson(`${API_INSTALACIONES}?accion=maquinaria`, 'POST', { cantidades }));
    } catch (error) {
      alert(`No se pudo guardar la maquinaria: ${error.message}`);
      return;
    }
    editarMaquinaria(false);
    mostrarAvisoExito('Maquinaria guardada.');
  }

  document.addEventListener('DOMContentLoaded', async () => {
    elegir('btnOcupacion').addEventListener('click', abrirOcupacion);
    inputOcupacion.addEventListener('input', mostrarResultado);
    elegir('formOcupacion').addEventListener('submit', guardarOcupacion);
    elegir('btnCancelarOcupacion').addEventListener('click', () => {
      elegir('formOcupacion').hidden = true;
    });
    elegir('btnMaquinaria').addEventListener('click', () => editarMaquinaria(true));
    elegir('btnCancelarMaquinaria').addEventListener('click', () => editarMaquinaria(false));
    elegir('formMaquinaria').addEventListener('submit', guardarMaquinaria);

    try {
      mostrar(await llamarApi(`${API_INSTALACIONES}?accion=propia`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
