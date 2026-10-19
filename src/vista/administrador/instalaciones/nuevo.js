(function () {
  'use strict';

  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formInstalacion');
  // mapa de la ubicación (templates/selector-ubicacion.php)
  let selector = null;

  async function registrar(evento) {
    evento.preventDefault();
    const tiposResiduo = [...form.querySelectorAll('[name="insResiduo"]:checked')].map((casilla) => casilla.value);
    if (!tiposResiduo.length) {
      alert('Elegí al menos un tipo de residuo.');
      return;
    }
    const datos = {
      tipo: elegir('insTipo').value,
      nombre: elegir('insNombre').value,
      tiposResiduo,
      latitud: elegir('ubicacionLatitud').value,
      longitud: elegir('ubicacionLongitud').value,
      capacidadTotal: elegir('insTotal').value,
      capacidadOcupada: elegir('insOcupada').value,
      tolerancia: elegir('insTolerancia').value,
      razonSocial: elegir('insRazon').value,
      rut: elegir('insRut').value,
    };
    try {
      const resultado = await enviarJson(API_INSTALACIONES, 'POST', datos);
      mostrarAvisoExito(`Instalación creada con ID ${resultado.id}. Estado: ${resultado.estado}.`);
      form.reset();
      selector.mostrarUbicacion('', '');
    } catch (error) {
      alert(`No se pudo registrar la instalación: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    selector = iniciarSelectorUbicacion();
    form.addEventListener('submit', registrar);
  });
})();
