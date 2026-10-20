(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;
  // zoom con el que el mapa muestra el contenedor que se modifica
  const ZOOM_CONTENEDOR = 16;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formContenedor');
  const idContenedor = Number(form.dataset.id);

  // mapa de la ubicación (templates/selector-ubicacion.php)
  let selector = null;
  // datos guardados del contenedor que se modifica
  let guardado = null;

  async function cargarContenedor() {
    try {
      guardado = await llamarApi(`${API_CONTENEDORES}?accion=detalle&id=${idContenedor}`);
    } catch (error) {
      elegir('contCarga').textContent = error.message;
      form.hidden = true;
      return;
    }
    elegir('contTipo').value = guardado.tipo;
    elegir('contEstado').value = guardado.estado;
    elegir('contCapacidad').value = guardado.capacidad;
    elegir('contRepuesto').checked = guardado.esRepuesto;
    selector.mostrarUbicacion(guardado.latitud, guardado.longitud);
    selector.centrar(guardado.latitud, guardado.longitud, ZOOM_CONTENEDOR);
  }

  function iniciarFormulario() {
    // RF-CON-02: al desmarcar "repuesto" hay que elegir la nueva ubicación; al volver a marcarlo vuelve la guardada
    elegir('contRepuesto').addEventListener('change', (evento) => {
      if (!guardado?.esRepuesto) return;
      if (evento.target.checked) {
        selector.mostrarAviso('');
        selector.mostrarUbicacion(guardado.latitud, guardado.longitud);
        return;
      }
      selector.mostrarAviso('Al dejar de ser de repuesto, el contenedor sale a la calle: elegí en el mapa su nueva ubicación.');
      selector.mostrarUbicacion('', '');
    });

    form.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const datos = {
        tipo: elegir('contTipo').value,
        estado: elegir('contEstado').value,
        latitud: elegir('ubicacionLatitud').value,
        longitud: elegir('ubicacionLongitud').value,
        esRepuesto: elegir('contRepuesto').checked,
      };
      try {
        await enviarJson(`${API_CONTENEDORES}?accion=modificar`, 'POST', { ...datos, idContenedor });
        guardado = { ...guardado, ...datos };
        mostrarAvisoExito(`Contenedor ${idContenedor} modificado.`);
      } catch (error) {
        alert(`No se pudo modificar el contenedor: ${error.message}`);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    // el contenedor se marca con un punto del color del residuo elegido
    selector = iniciarSelectorUbicacion((posicion) => crearPuntoContenedor(posicion, elegir('contTipo').value));
    elegir('contTipo').addEventListener('change', selector.actualizarMarca);
    iniciarFormulario();
    cargarContenedor();
  });
})();
