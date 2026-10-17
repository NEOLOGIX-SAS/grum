(function () {
  'use strict';

  const API_CAMIONES = `${URL_APIS}camiones.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formCamion');

  function mostrarConfirmacion(texto) {
    const exito = elegir('camExito');
    elegir('camExitoTexto').textContent = texto;
    exito.classList.add('is-visible');
    exito.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  // RF-CAM-01: la matrícula de un camión dado de baja lo reactiva en vez de crear otro, así que antes de guardar se le pregunta al administrador
  async function puedeRegistrar(matricula) {
    const parecidos = await llamarApi(`${API_CAMIONES}?matricula=${encodeURIComponent(matricula)}`);
    const camion = parecidos.find((c) => c.matricula === matricula);
    if (camion?.estado !== 'Dado de baja') return true;
    return confirmar(
      { titulo: 'Reactivar camión', boton: 'Reactivar camión', cancelar: 'Descartar registro', peligro: false },
      `El camión ${matricula} está dado de baja. Si lo reactivás, vuelve a estar disponible con los datos que cargaste, que reemplazan a los que tenía.`
    );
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
      const datos = {
        matricula: inputMatricula.value,
        tipoCarga: elegir('camTipo').value,
        capacidadCarga: elegir('camCarga').value,
        capacidadTripulacion: elegir('camTripulacion').value,
        marca: elegir('camMarca').value,
        modelo: elegir('camModelo').value,
        anio: elegir('camAnio').value,
        capacidadCombustible: elegir('camCombustible').value,
      };
      try {
        if (!(await puedeRegistrar(datos.matricula))) return;
        const resultado = await enviarJson(API_CAMIONES, 'POST', datos);
        mostrarConfirmacion(`Camión ${resultado.matricula} ${resultado.reactivado ? 'reactivado' : 'creado'}.`);
        form.reset();
      } catch (error) {
        alert('No se pudo registrar el camión: ' + error.message);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', iniciarFormulario);
})();
