(function () {
  'use strict';

  const API_CAMIONES = `${URL_APIS}camiones.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formCamion');
  // la del camión que se modifica
  const matricula = form.dataset.matricula;

  function bloquear(mensaje) {
    elegir('camAviso').textContent = mensaje;
    form.hidden = true;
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

  // RF-CAM-02: se modifican el estado y los datos opcionales
  async function guardar(evento) {
    evento.preventDefault();
    const datos = {
      matricula,
      estado: elegir('camEstado').value,
      marca: elegir('camMarca').value,
      modelo: elegir('camModelo').value,
      anio: elegir('camAnio').value,
      capacidadCombustible: elegir('camCombustible').value,
    };
    try {
      await enviarJson(`${API_CAMIONES}?accion=modificar`, 'POST', datos);
      mostrarAvisoExito(`Camión ${matricula} modificado.`);
    } catch (error) {
      alert(`No se pudo modificar el camión: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    form.addEventListener('submit', guardar);
    cargarCamion();
  });
})();
