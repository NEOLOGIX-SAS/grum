(function () {
  'use strict';

  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleInstalacion');
  const SIN_DATOS = 'Sin datos';

  // cada bloque es una lista de pares título y valor; un dato que no existe se muestra como "sin datos"
  function llenarDatos(id, pares) {
    elegir(id).innerHTML = pares.map(([titulo, valor]) => `<div><dt>${titulo}</dt><dd>${valor ?? SIN_DATOS}</dd></div>`).join('');
  }

  const formatearUnidades = (cantidad) => `${cantidad} ${cantidad === 1 ? 'unidad' : 'unidades'}`;

  // RF-INS-06: el administrador consulta cuántas máquinas de cada tipo del catálogo tiene la instalación
  const CELDAS_MAQUINARIA = [(m) => escaparHtml(m.nombre), (m) => formatearUnidades(m.cantidad)];

  function mostrar(i) {
    llenarDatos('datosInstalacion', [
      ['ID', i.id],
      ['Nombre', escaparHtml(i.nombre)],
      ['Tipo', escaparHtml(i.tipo)],
      ['Estado operativo', `<span class="status-chip status-chip-${CHIP_ESTADO_INSTALACION[i.estado]}">${escaparHtml(i.estado)}</span>`],
      ['Tipos de residuo', escaparHtml(i.tiposResiduo.join(', '))],
      ['Fecha de ingreso', i.fechaIngreso],
    ]);

    // RF-INS-03: el aviso aparece desde el 80% de ocupación
    llenarDatos('datosCapacidad', [
      ['Capacidad total', formatearKilos(i.capacidadTotal)],
      ['Capacidad ocupada', `${formatearKilos(i.capacidadOcupada)} ${generarOcupacionInstalacion(i)}`],
      ['Tolerancia aceptada', formatearKilos(i.tolerancia)],
      ...(i.advertencia ? [['Aviso', escaparHtml(i.advertencia)]] : []),
    ]);

    llenarDatos('datosUbicacion', [
      ['Latitud', i.latitud],
      ['Longitud', i.longitud],
    ]);
    mostrarUbicacionInstalacion('mapaInstalacion', i);
    elegir('accionesUbicacion').innerHTML =
      `<a href="../mapa/index.php?instalacion=${i.id}" class="btn btn-ghost">Abrir en el mapa</a>` +
      `<a href="${URL_GOOGLE_MAPS}${i.latitud},${i.longitud}" class="btn btn-ghost" target="_blank" rel="noopener">Ver en Google Maps</a>`;

    llenarDatos('datosOpcionales', [
      ['Razón social', i.razonSocial && escaparHtml(i.razonSocial)],
      ['RUT', i.rut],
    ]);

    const totalMaquinas = i.maquinaria.reduce((suma, m) => suma + m.cantidad, 0);
    llenarTabla('tablaMaquinaria', i.maquinaria, CELDAS_MAQUINARIA, 'No tiene maquinaria registrada.');
    // el total va en el pie para que ordenar la tabla no lo mueva
    if (i.maquinaria.length) {
      elegir('tablaMaquinaria').insertAdjacentHTML('afterend', `<tfoot><tr><td><strong>Total</strong></td><td><strong>${formatearUnidades(totalMaquinas)}</strong></td></tr></tfoot>`);
    }
    elegir('tituloMaquinaria').textContent = `Maquinaria (${formatearUnidades(totalMaquinas)} en total)`;

    llenarDatos('datosCambios', [
      ['Última modificación', i.fechaModificacion ? `${i.fechaModificacion} por ${escaparHtml(i.modificador)} (#${i.idModificador})` : 'Sin modificaciones'],
    ]);

    elegir('accionesDetalle').insertAdjacentHTML('afterbegin', `<a href="modificar.php?id=${i.id}" class="btn btn-accent">Modificar</a>`);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      mostrar(await llamarApi(`${API_INSTALACIONES}?accion=detalle&id=${vista.dataset.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
