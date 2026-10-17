(function () {
  'use strict';

  const API_CAMIONES = `${URL_APIS}camiones.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleCamion');
  const SIN_DATOS = 'Sin datos';

  // cada bloque es una lista de pares título y valor; un dato que no existe se muestra como "sin datos"
  function llenarDatos(id, pares) {
    elegir(id).innerHTML = pares.map(([titulo, valor]) => `<div><dt>${titulo}</dt><dd>${valor ?? SIN_DATOS}</dd></div>`).join('');
  }

  const formatearMedida = (valor, unidad) => (valor === null ? null : `${Number(valor).toLocaleString('es-UY')} ${unidad}`);

  // RF-CAM-03: la baja no saca al camión de la consulta; los datos se vuelven a pedir para mostrar su estado nuevo
  async function darBajaCamion(c) {
    if (!(await confirmarBajaCamion(c.matricula))) return;
    try {
      await enviarJson(`${API_CAMIONES}?accion=baja`, 'POST', { matricula: c.matricula });
    } catch (error) {
      alert('No se pudo dar de baja el camión: ' + error.message);
      return;
    }
    elegir('btnModificar').remove();
    elegir('btnDarBaja').remove();
    mostrarAvisoExito(`Camión ${c.matricula} dado de baja.`);
    cargarCamion();
  }

  function mostrar(c) {
    llenarDatos('datosNecesarios', [
      ['Matrícula', c.matricula],
      ['Estado', `<span class="status-chip status-chip-${CHIP_ESTADO_CAMION[c.estado]}">${escaparHtml(c.estado)}</span>`],
      ['Tipo de carga', escaparHtml(c.tipoCarga)],
      ['Capacidad de carga', formatearMedida(c.capacidadCarga, 'kg')],
      ['Capacidad de tripulación', `${c.capacidadTripulacion} personas`],
      ['Fecha de alta', c.fechaAlta],
      ['Última ruta', c.rutaUltima ?? 'Todavía no salió en ninguna ruta'],
    ]);

    llenarDatos('datosOpcionales', [
      ['Marca', c.marca && escaparHtml(c.marca)],
      ['Modelo', c.modelo && escaparHtml(c.modelo)],
      ['Año', c.anio],
      ['Capacidad de combustible', formatearMedida(c.capacidadCombustible, 'litros')],
    ]);

    llenarDatos('datosCambios', [
      ['Última modificación', c.fechaModificacion ? `${c.fechaModificacion} por ${escaparHtml(c.modificador)} (#${c.idModificador})` : 'Sin modificaciones'],
    ]);

    // igual que en la tabla: un camión en circulación o dado de baja no se modifica ni se da de baja (RF-CAM-02, RF-CAM-03)
    if (c.estado !== 'En circulación' && c.estado !== 'Dado de baja') {
      elegir('accionesDetalle').insertAdjacentHTML(
        'afterbegin',
        `<a href="modificar.php?matricula=${c.matricula}" class="btn btn-accent" id="btnModificar">Modificar</a>` +
          '<button type="button" class="btn btn-peligro" id="btnDarBaja">Dar de baja</button>'
      );
      elegir('btnDarBaja').addEventListener('click', () => darBajaCamion(c));
    }
  }

  async function cargarCamion() {
    try {
      mostrar(await llamarApi(`${API_CAMIONES}?accion=detalle&matricula=${encodeURIComponent(vista.dataset.matricula)}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  }

  document.addEventListener('DOMContentLoaded', cargarCamion);
})();
