(function () {
  'use strict';

  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  // zoom con el que el mapa muestra la instalación que se modifica
  const ZOOM_INSTALACION = 15;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formInstalacion');
  const idInstalacion = Number(form.dataset.id) || null;
  // mapa de la ubicación (templates/selector-ubicacion.php)
  let selector = null;

  const listarResiduos = () => [...form.querySelectorAll('[name="insResiduo"]')];

  function bloquear(mensaje) {
    elegir('insAviso').textContent = mensaje;
    form.hidden = true;
  }

  // RF-INS-03: cerrada por capacidad la pone el sistema, y vuelve a estar activa cuando la ocupación baja del 100%
  function mostrarNotaEstado(estado) {
    elegir('insNotaEstado').textContent =
      estado === 'Cerrado por capacidad' ? 'Está cerrada por capacidad: vuelve a estar activa cuando la capacidad ocupada queda por debajo de la total.' : '';
  }

  function mostrarMaquinaria(maquinaria) {
    elegir('insMaquinaria').innerHTML = maquinaria
      .map(
        (m) => `<div class="field">
          <label for="maquina${m.id}">${escaparHtml(m.nombre)}</label>
          <input type="number" id="maquina${m.id}" data-tipo="${m.id}" step="1" min="0" value="${m.cantidad}" required />
        </div>`
      )
      .join('');
  }

  async function cargarInstalacion() {
    let instalacion;
    try {
      instalacion = await llamarApi(`${API_INSTALACIONES}?accion=detalle&id=${idInstalacion}`);
    } catch (error) {
      bloquear(error.message);
      return;
    }
    elegir('insTipo').value = instalacion.tipo;
    elegir('insNombre').value = instalacion.nombre;
    listarResiduos().forEach((casilla) => (casilla.checked = instalacion.tiposResiduo.includes(casilla.value)));
    selector.mostrarUbicacion(instalacion.latitud, instalacion.longitud);
    selector.centrar(instalacion.latitud, instalacion.longitud, ZOOM_INSTALACION);
    elegir('insTotal').value = instalacion.capacidadTotal;
    elegir('insOcupada').value = instalacion.capacidadOcupada;
    elegir('insTolerancia').value = instalacion.tolerancia;
    elegir('insEstado').value = instalacion.estado === 'Fuera de servicio' ? 'Fuera de servicio' : 'Activa';
    mostrarNotaEstado(instalacion.estado);
    elegir('insRazon').value = instalacion.razonSocial ?? '';
    elegir('insRut').value = instalacion.rut ?? '';
    // una organización no cambia su RUT ni su razón social: solo se pueden cargar si faltaban
    elegir('insRazon').disabled = instalacion.razonSocial !== null;
    elegir('insRut').disabled = instalacion.rut !== null;
    mostrarMaquinaria(instalacion.maquinaria);
  }

  function iniciarFormulario() {
    form.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const datos = {
        nombre: elegir('insNombre').value,
        capacidadTotal: elegir('insTotal').value,
        capacidadOcupada: elegir('insOcupada').value,
        tolerancia: elegir('insTolerancia').value,
        razonSocial: elegir('insRazon').value,
        rut: elegir('insRut').value,
      };
      try {
        if (idInstalacion) {
          const maquinaria = Object.fromEntries([...elegir('insMaquinaria').querySelectorAll('input')].map((input) => [input.dataset.tipo, input.value]));
          const resultado = await enviarJson(`${API_INSTALACIONES}?accion=modificar`, 'POST', {
            ...datos,
            idInstalacion,
            estado: elegir('insEstado').value,
            maquinaria,
          });
          mostrarNotaEstado(resultado.estado);
          mostrarAvisoExito(`Instalación ${idInstalacion} modificada. Estado: ${resultado.estado}.`);
          return;
        }
        const tiposResiduo = listarResiduos().filter((casilla) => casilla.checked).map((casilla) => casilla.value);
        if (!tiposResiduo.length) {
          alert('Elegí al menos un tipo de residuo.');
          return;
        }
        const resultado = await enviarJson(API_INSTALACIONES, 'POST', {
          ...datos,
          tipo: elegir('insTipo').value,
          latitud: elegir('ubicacionLatitud').value,
          longitud: elegir('ubicacionLongitud').value,
          tiposResiduo,
        });
        mostrarAvisoExito(`Instalación creada con ID ${resultado.id}. Estado: ${resultado.estado}.`);
        form.reset();
        selector.mostrarUbicacion('', '');
      } catch (error) {
        alert(`No se pudo ${idInstalacion ? 'modificar' : 'registrar'} la instalación: ${error.message}`);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    selector = iniciarSelectorUbicacion();
    iniciarFormulario();
    if (idInstalacion) cargarInstalacion();
  });
})();
