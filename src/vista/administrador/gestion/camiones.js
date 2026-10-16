(function () {
  'use strict';

  const API_CAMIONES = `${URL_APIS}camiones.php`;

  const formatearNumero = (valor, unidad) => (valor === null ? '—' : `${Number(valor).toLocaleString('es-UY')} ${unidad}`);

  // un camión en circulación no se modifica ni se da de baja; uno dado de baja vuelve con el alta (RF-CAM-01, RF-CAM-03)
  function generarBotonesGestion(c) {
    if (c.estado === 'En circulación' || c.estado === 'Dado de baja') return '—';
    return `<div class="acciones-tabla">
      <a href="camiones/modificar.php?matricula=${c.matricula}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a>
      ${generarBotonAccion('eliminar', c.matricula, 'Dar de baja')}
    </div>`;
  }

  // marca y modelo, con el año entre paréntesis
  function generarCeldaVehiculo(c) {
    const nombre = escaparHtml([c.marca, c.modelo].filter(Boolean).join(' '));
    if (!c.anio) return nombre || '—';
    return nombre ? `${nombre} (${c.anio})` : c.anio;
  }

  // una función por columna, en el orden de los títulos de camiones.php
  const CELDAS = [
    (c) => `<a href="camiones/camion.php?matricula=${c.matricula}" class="enlace-detalle"><strong>${c.matricula}</strong></a>`,
    (c) => escaparHtml(c.tipoCarga),
    (c) => `<span class="status-chip status-chip-${CHIP_ESTADO_CAMION[c.estado]}">${escaparHtml(c.estado)}</span>`,
    (c) => formatearNumero(c.capacidadCarga, 'kg'),
    (c) => `${c.capacidadTripulacion} personas`,
    (c) => formatearNumero(c.capacidadCombustible, 'litros'),
    generarCeldaVehiculo,
    (c) => c.rutaUltima ?? '—',
    generarBotonesGestion,
  ];

  async function darBajaCamion(matricula) {
    const confirmacion = { titulo: 'Dar de baja camión', boton: 'Dar de baja', peligro: true };
    const mensaje = `El camión ${matricula} pasa a estado "Dado de baja". Para volver a usarlo, se da de alta otra vez con la misma matrícula.`;
    if (!(await confirmar(confirmacion, mensaje))) return;
    try {
      await enviarJson(`${API_CAMIONES}?accion=baja`, 'POST', { matricula });
      recargarTabla('tablaCamiones');
    } catch (error) {
      alert('No se pudo dar de baja el camión: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaCamiones', `${API_CAMIONES}?accion=listar`, CELDAS, 'No se encontraron camiones.');

    document.getElementById('tablaCamiones').addEventListener('click', (evento) => {
      const btn = evento.target.closest('[data-accion="eliminar"]');
      if (btn) darBajaCamion(btn.dataset.id);
    });
  });
})();
