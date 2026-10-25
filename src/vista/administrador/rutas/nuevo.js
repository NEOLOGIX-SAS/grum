(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formRuta');
  // partes compartidas con la modificación (formulario-ruta.js)
  let formulario = null;

  // por defecto la ruta nueva sale en la próxima hora en punto
  function ponerInicioPorDefecto() {
    const inicio = new Date();
    inicio.setHours(inicio.getHours() + 1, 0, 0, 0);
    const [fecha, hora] = new Date(inicio.getTime() - inicio.getTimezoneOffset() * 60000).toISOString().slice(0, 16).split('T');
    elegir('rutaFecha').value = fecha;
    elegir('rutaHora').value = hora;
  }

  // los contenedores que se pueden elegir son los del residuo: lo elegido deja de servir en el momento y los nuevos se dibujan al llegar
  async function cambiarResiduo() {
    formulario.reiniciarParadas();
    await formulario.cargarOpciones();
    formulario.mostrarContenedores();
  }

  // RF-RUT-01: el residuo se elige solo en la recolección; en la resolución lo define la incidencia
  function cambiarTipo() {
    const recoleccion = elegir('rutaTipo').value === 'Recolección';
    elegir('rutaResiduo').disabled = !recoleccion;
    elegir('rutaResiduo').title = recoleccion ? '' : 'El tipo de residuo se definirá con la incidencia seleccionada.';
    return cambiarResiduo();
  }

  function prepararAlta() {
    form.reset();
    ponerInicioPorDefecto();
    formulario.vaciar();
    return cambiarTipo();
  }

  // RF-INC-03: la consulta de una incidencia abierta abre el alta con ?incidencia=ID para planificar su resolución; al guardar, el servidor
  // controla que siga abierta y sin otra ruta
  async function elegirIncidenciaPedida(id) {
    elegir('rutaTipo').value = 'Resolución de incidencia';
    formulario.cambiarHorario();
    await cambiarTipo();
    try {
      formulario.elegirIncidencia(await llamarApi(`${URL_APIS}incidencias.php?accion=detalle&id=${id}`));
    } catch (error) {
      alert(`No se pudo cargar la incidencia #${id}: ${error.message}`);
    }
  }

  const avisarFalloContenedores = (error) => alert(`No se pudieron cargar los contenedores: ${error.message}`);

  async function guardar(evento) {
    evento.preventDefault();
    const faltante = formulario.obtenerFaltante();
    if (faltante) {
      alert(faltante);
      return;
    }
    try {
      const resultado = await enviarJson(API_RUTAS, 'POST', formulario.obtenerDatos());
      mostrarAvisoExito(`Ruta ${resultado.codigo} creada.`);
      // el camión, la cuadrilla y la incidencia elegidos ya no están disponibles para otra ruta
      await prepararAlta();
    } catch (error) {
      alert(`No se pudo dar de alta la ruta: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    // las tablas del camión y de la cuadrilla piden desde el principio los libres en ese horario
    ponerInicioPorDefecto();
    formulario = iniciarFormularioRuta(null);
    elegir('rutaTipo').addEventListener('change', () => cambiarTipo().catch(avisarFalloContenedores));
    elegir('rutaResiduo').addEventListener('change', () => cambiarResiduo().catch(avisarFalloContenedores));
    form.addEventListener('submit', guardar);
    try {
      await prepararAlta();
      const idIncidencia = Number(new URLSearchParams(window.location.search).get('incidencia'));
      if (idIncidencia) await elegirIncidenciaPedida(idIncidencia);
    } catch (error) {
      elegir('rutaAviso').textContent = error.message;
      elegir('contenidoRuta').hidden = true;
    }
  });
})();
