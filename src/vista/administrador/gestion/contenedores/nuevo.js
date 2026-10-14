(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;

  const elegir = (id) => document.getElementById(id);

  let mapa = null;
  let marca = null;

  function mostrarAviso(texto) {
    const aviso = elegir('contAviso');
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  function mostrarMarca(posicion) {
    if (marca) marca.setLatLng(posicion);
    else marca = L.marker(posicion).addTo(mapa);
  }

  function iniciarMapa() {
    const elementoMapa = elegir('contMapa');
    const limites = L.latLngBounds(JSON.parse(elementoMapa.dataset.limites));
    mapa = L.map(elementoMapa, { maxBounds: limites.pad(0.1), maxBoundsViscosity: 1 }).fitBounds(limites);
    mapa.setMinZoom(mapa.getZoom());

    // OpenStreetMap exige mostrar la atribución de sus datos
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(mapa);

    // el clic elige la ubicación y completa la latitud y la longitud con los 7 decimales que guarda la base
    mapa.on('click', (evento) => {
      if (!limites.contains(evento.latlng)) {
        mostrarAviso('La ubicación tiene que estar dentro de Montevideo.');
        return;
      }
      mostrarAviso('');
      elegir('contLatitud').value = evento.latlng.lat.toFixed(7);
      elegir('contLongitud').value = evento.latlng.lng.toFixed(7);
      mostrarMarca(evento.latlng);
    });

    // las coordenadas escritas a mano mueven la marca cuando caen dentro de Montevideo
    ['contLatitud', 'contLongitud'].forEach((id) =>
      elegir(id).addEventListener('input', () => {
        const posicion = L.latLng(Number(elegir('contLatitud').value), Number(elegir('contLongitud').value));
        if (limites.contains(posicion)) mostrarMarca(posicion);
      })
    );
  }

  function iniciarFormulario() {
    const form = elegir('formContenedor');
    const exito = elegir('contExito');

    elegir('contExitoCerrar').addEventListener('click', () => exito.classList.remove('is-visible'));

    form.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const datos = {
        tipo: elegir('contTipo').value,
        estado: elegir('contEstado').value,
        latitud: elegir('contLatitud').value,
        longitud: elegir('contLongitud').value,
        capacidad: elegir('contCapacidad').value,
        esRepuesto: elegir('contRepuesto').checked,
      };
      try {
        const resultado = await enviarJson(API_CONTENEDORES, 'POST', datos);
        elegir('contExitoTexto').textContent = `Contenedor creado con ID ${resultado.id}.`;
        exito.classList.add('is-visible');
        exito.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.reset();
        marca?.remove();
        marca = null;
      } catch (error) {
        alert('No se pudo crear el contenedor: ' + error.message);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarMapa();
    iniciarFormulario();
  });
})();
