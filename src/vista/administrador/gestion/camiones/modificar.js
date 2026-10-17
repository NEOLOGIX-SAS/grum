(function () {
  'use strict';

  const API_CAMIONES = `${URL_APIS}camiones.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formCamion');
  // vacía en el alta; en la modificación, la del camión que se modifica
  const matricula = form.dataset.matricula;

  function mostrarConfirmacion(texto) {
    const exito = elegir('camExito');
    elegir('camExitoTexto').textContent = texto;
    exito.classList.add('is-visible');
    exito.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function bloquear(mensaje) {
    elegir('camAviso').textContent = mensaje;
    form.hidden = true;
  }

  // RF-CAM-01: la matrícula de un camión dado de baja lo reactiva en vez de crear otro, así que antes de guardar se le pregunta al administrador
  async function puedeRegistrar(matriculaNueva) {
    const parecidos = await llamarApi(`${API_CAMIONES}?matricula=${encodeURIComponent(matriculaNueva)}`);
    const camion = parecidos.find((c) => c.matricula === matriculaNueva);
    if (camion?.estado !== 'Dado de baja') return true;
    return confirmar(
      { titulo: 'Reactivar camión', boton: 'Reactivar camión', cancelar: 'Descartar registro', peligro: false },
      `El camión ${matriculaNueva} está dado de baja. Si lo reactivás, vuelve a estar disponible con los datos que cargaste, que reemplazan a los que tenía.`
    );
  }

  async function cargarCamion() {
    let camion;
    try {
      camion = await llamarApi(`${API_CAMIONES}?accion=detalle&matricula=${encodeURIComponent(matricula)}`);
    } catch (error) {
      bloquear(error.message);
      return;
    }
    // el desplegable trae los estados que se pueden elegir: un camión en circulación o dado de baja no se modifica
    if (![...elegir('camEstado').options].some((opcion) => opcion.value === camion.estado)) {
      bloquear(`El camión está "${camion.estado}" y no se puede modificar.`);
      return;
    }
    elegir('camMatricula').value = camion.matricula;
    elegir('camTipo').value = camion.tipoCarga;
    elegir('camCarga').value = camion.capacidadCarga;
    elegir('camTripulacion').value = camion.capacidadTripulacion;
    elegir('camEstado').value = camion.estado;
    elegir('camMarca').value = camion.marca ?? '';
    elegir('camModelo').value = camion.modelo ?? '';
    elegir('camAnio').value = camion.anio ?? '';
    elegir('camCombustible').value = camion.capacidadCombustible ?? '';
  }

  function iniciarFormulario() {
    elegir('camExitoCerrar').addEventListener('click', () => elegir('camExito').classList.remove('is-visible'));

    // la matrícula se escribe como se guarda: en mayúsculas y sin espacios ni guiones
    const inputMatricula = elegir('camMatricula');
    inputMatricula.addEventListener('input', () => {
      inputMatricula.value = inputMatricula.value.toUpperCase().replace(/[\s-]/g, '');
    });

    form.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const opcionales = {
        marca: elegir('camMarca').value,
        modelo: elegir('camModelo').value,
        anio: elegir('camAnio').value,
        capacidadCombustible: elegir('camCombustible').value,
      };
      try {
        if (matricula) {
          await enviarJson(`${API_CAMIONES}?accion=modificar`, 'POST', { matricula, estado: elegir('camEstado').value, ...opcionales });
          mostrarConfirmacion(`Camión ${matricula} modificado.`);
          return;
        }
        const datos = {
          matricula: inputMatricula.value,
          tipoCarga: elegir('camTipo').value,
          capacidadCarga: elegir('camCarga').value,
          capacidadTripulacion: elegir('camTripulacion').value,
          ...opcionales,
        };
        if (!(await puedeRegistrar(datos.matricula))) return;
        const resultado = await enviarJson(API_CAMIONES, 'POST', datos);
        mostrarConfirmacion(`Camión ${resultado.matricula} ${resultado.reactivado ? 'reactivado' : 'creado'}.`);
        form.reset();
      } catch (error) {
        alert(`No se pudo ${matricula ? 'modificar' : 'registrar'} el camión: ${error.message}`);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarFormulario();
    if (matricula) cargarCamion();
  });
})();
