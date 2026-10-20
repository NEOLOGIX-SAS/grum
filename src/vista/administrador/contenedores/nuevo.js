(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formContenedor');

  // mapa de la ubicación (templates/selector-ubicacion.php)
  let selector = null;

  async function crear(evento) {
    evento.preventDefault();
    const datos = {
      tipo: elegir('contTipo').value,
      estado: elegir('contEstado').value,
      capacidad: elegir('contCapacidad').value,
      latitud: elegir('ubicacionLatitud').value,
      longitud: elegir('ubicacionLongitud').value,
      esRepuesto: elegir('contRepuesto').checked,
    };
    try {
      const resultado = await enviarJson(API_CONTENEDORES, 'POST', datos);
      mostrarAvisoExito(`Contenedor creado con ID ${resultado.id}.`);
      form.reset();
      selector.mostrarUbicacion('', '');
    } catch (error) {
      alert(`No se pudo crear el contenedor: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    // el contenedor se marca con un punto del color del residuo elegido
    selector = iniciarSelectorUbicacion((posicion) => crearPuntoContenedor(posicion, elegir('contTipo').value));
    elegir('contTipo').addEventListener('change', selector.actualizarMarca);
    form.addEventListener('submit', crear);
  });
})();
