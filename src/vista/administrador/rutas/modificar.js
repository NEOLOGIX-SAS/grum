(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formRuta');
  const idRuta = Number(form.dataset.id);
  // partes compartidas con el alta (formulario-ruta.js)
  let formulario = null;
  // la ruta ya salió alguna vez y tiene frecuencia
  let yaSalio = false;

  function bloquear(mensaje) {
    elegir('rutaAviso').textContent = mensaje;
    elegir('contenidoRuta').hidden = true;
  }

  // RF-RUT-02: la ruta se carga tal como está guardada; solo se modifica si está programada
  async function cargarRuta() {
    const ruta = await llamarApi(`${API_RUTAS}?accion=detalle&id=${idRuta}`);
    if (ruta.estado !== 'Programada') {
      bloquear(`La ruta ${ruta.codigo} está "${ruta.estado}": solo se modifica una ruta programada, sin iniciar o finalizada pero con frecuencia.`);
      return;
    }
    yaSalio = Boolean(ruta.finCrudo);
    elegir('rutaTipo').value = ruta.tipo;
    elegir('rutaResiduo').value = ruta.tipoResiduo;
    // los contenedores que se pueden elegir dependen del residuo de la ruta
    await formulario.cargarOpciones();
    [elegir('rutaFecha').value, elegir('rutaHora').value] = ruta.inicioFormulario.split('T');
    const dias = ruta.dias ? ruta.dias.split(', ') : [];
    form.querySelectorAll('[name="rutaDia"]').forEach((casilla) => (casilla.checked = dias.includes(casilla.value)));
    formulario.mostrarTipo();
    // las tablas del camión y de la cuadrilla piden los libres en el horario de la ruta, sin contarla a ella
    formulario.cambiarHorario();
    formulario.ponerCamion({ matricula: ruta.matricula, estado: ruta.estadoCamion });
    formulario.ponerCuadrilla(ruta.cuadrilla, ruta.cuadrilla.find((c) => c.esCoordinador)?.id ?? null);

    if (ruta.tipo === 'Recolección') {
      formulario.ponerParadas(ruta.paradas.map((p) => ({ ...p, tipo: ruta.tipoResiduo })));
    } else {
      // la única parada de una ruta de resolución es el contenedor de su incidencia
      const [parada] = ruta.paradas;
      formulario.elegirIncidencia({
        id: ruta.idIncidencia,
        motivo: ruta.motivoIncidencia,
        tipoResiduo: ruta.tipoResiduo,
        idContenedor: parada.id,
        latitud: parada.latitud,
        longitud: parada.longitud,
      });
      // CU-07 5a y 5d': la incidencia se cambia solo antes de la hora de inicio
      if (!ruta.antesDelInicio) formulario.bloquearIncidencia();
    }

    // RF-INS-03: si el destino dejó de estar activo, no queda elegido: el administrador tiene que elegir otro, y sin eso no se guarda
    const destinoValido = formulario.ponerDestino({
      id: ruta.idInstalacion,
      nombre: ruta.instalacion,
      tipo: ruta.tipoInstalacion,
      estado: ruta.estadoInstalacion,
      tiposResiduo: ruta.residuosDestino.join(', '),
      latitud: ruta.latitud,
      longitud: ruta.longitud,
    });
    elegir('rutaNotaDestino').textContent = destinoValido
      ? ''
      : `El destino que tenía la ruta (${ruta.instalacion}) está "${ruta.estadoInstalacion}": elegí otra instalación activa en la tabla.`;
    formulario.mostrarContenedores();
    formulario.mostrarParadas();
    formulario.encuadrarMapa();
  }

  async function guardar(evento) {
    evento.preventDefault();
    const faltante = formulario.obtenerFaltante();
    if (faltante) {
      alert(faltante);
      return;
    }
    try {
      const resultado = await enviarJson(`${API_RUTAS}?accion=modificar`, 'POST', { ...formulario.obtenerDatos(), idRuta });
      mostrarAvisoExito(`Ruta ${resultado.codigo} modificada.`);
      await cargarRuta();
    } catch (error) {
      alert(`No se pudo modificar la ruta: ${error.message}`);
    }
  }

  // sin días, la ruta que ya salió quedaría finalizada: el último día no se desmarca. va en la captura para frenar el cambio antes de que
  // formulario-ruta.js muestre la fecha y suelte el camión y la cuadrilla
  function impedirSinDias(evento) {
    const casilla = evento.target;
    if (casilla.name !== 'rutaDia' || casilla.checked || !yaSalio || form.querySelector('[name="rutaDia"]:checked')) return;
    casilla.checked = true;
    evento.stopPropagation();
    alert('La ruta ya salió al menos una vez, así que mantiene al menos un día de frecuencia. Para que salga una sola vez, creá una ruta nueva.');
  }

  document.addEventListener('DOMContentLoaded', async () => {
    formulario = iniciarFormularioRuta(idRuta);
    form.addEventListener('submit', guardar);
    form.addEventListener('change', impedirSinDias, true);
    try {
      await cargarRuta();
    } catch (error) {
      bloquear(error.message);
    }
  });
})();
