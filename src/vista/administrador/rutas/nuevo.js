(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formRuta');
  // partes compartidas con la modificación (formulario-ruta.js)
  let formulario = null;

  // por defecto la ruta nueva sale en la próxima hora en punto
  function obtenerProximaHora() {
    const inicio = new Date();
    inicio.setHours(inicio.getHours() + 1, 0, 0, 0);
    return new Date(inicio.getTime() - inicio.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
  }

  // los contenedores que se pueden elegir son los del residuo, así que se vuelven a pedir al cambiarlo
  async function cambiarResiduo() {
    await formulario.cargarOpciones();
    formulario.reiniciarParadas();
  }

  // RF-RUT-01: el residuo se elige solo en la recolección; en la resolución lo define la incidencia
  function cambiarTipo() {
    elegir('rutaResiduo').disabled = elegir('rutaTipo').value !== 'Recolección';
    return cambiarResiduo();
  }

  function prepararAlta() {
    form.reset();
    elegir('rutaInicio').value = obtenerProximaHora();
    formulario.vaciar();
    return cambiarTipo();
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
    formulario = iniciarFormularioRuta(null);
    elegir('rutaTipo').addEventListener('change', () => cambiarTipo().catch(avisarFalloContenedores));
    elegir('rutaResiduo').addEventListener('change', () => cambiarResiduo().catch(avisarFalloContenedores));
    form.addEventListener('submit', guardar);
    try {
      await prepararAlta();
    } catch (error) {
      elegir('rutaAviso').textContent = error.message;
      elegir('contenidoRuta').hidden = true;
    }
  });
})();
