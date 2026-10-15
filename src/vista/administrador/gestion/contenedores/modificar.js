(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;
  // zoom con el que el mapa muestra el contenedor que se modifica
  const ZOOM_CONTENEDOR = 16;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formContenedor');
  const idContenedor = Number(form.dataset.id) || null;

  let mapa = null;
  let marca = null;
  // datos guardados del contenedor que se modifica
  let guardado = null;

  function mostrarAviso(texto) {
    const aviso = elegir('contAviso');
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  function mostrarMarca(posicion) {
    if (marca) marca.setLatLng(posicion);
    else marca = L.marker(posicion).addTo(mapa);
  }

  // completa la latitud y la longitud y pone la marca; sin coordenadas, la quita
  function mostrarUbicacion(latitud, longitud) {
    elegir('contLatitud').value = latitud;
    elegir('contLongitud').value = longitud;
    if (latitud !== '') {
      mostrarMarca([Number(latitud), Number(longitud)]);
      return;
    }
    marca?.remove();
    marca = null;
  }

  function mostrarConfirmacion(texto) {
    const exito = elegir('contExito');
    elegir('contExitoTexto').textContent = texto;
    exito.classList.add('is-visible');
    exito.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
      mostrarUbicacion(evento.latlng.lat.toFixed(7), evento.latlng.lng.toFixed(7));
    });

    // las coordenadas escritas a mano mueven la marca cuando caen dentro de Montevideo
    ['contLatitud', 'contLongitud'].forEach((id) =>
      elegir(id).addEventListener('input', () => {
        const posicion = L.latLng(Number(elegir('contLatitud').value), Number(elegir('contLongitud').value));
        if (limites.contains(posicion)) mostrarMarca(posicion);
      })
    );
  }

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
    mostrarUbicacion(guardado.latitud, guardado.longitud);
    mapa.setView([Number(guardado.latitud), Number(guardado.longitud)], ZOOM_CONTENEDOR);
  }

  function iniciarFormulario() {
    elegir('contExitoCerrar').addEventListener('click', () => elegir('contExito').classList.remove('is-visible'));

    // RF-CON-02: al desmarcar "repuesto" hay que elegir la nueva ubicación; al volver a marcarlo vuelve la guardada
    elegir('contRepuesto').addEventListener('change', (evento) => {
      if (!guardado?.esRepuesto) return;
      if (evento.target.checked) {
        mostrarAviso('');
        mostrarUbicacion(guardado.latitud, guardado.longitud);
        return;
      }
      mostrarAviso('Al dejar de ser de repuesto, el contenedor sale a la calle: elegí en el mapa su nueva ubicación.');
      mostrarUbicacion('', '');
    });

    form.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const datos = {
        tipo: elegir('contTipo').value,
        estado: elegir('contEstado').value,
        latitud: elegir('contLatitud').value,
        longitud: elegir('contLongitud').value,
        esRepuesto: elegir('contRepuesto').checked,
      };
      try {
        if (idContenedor) {
          await enviarJson(`${API_CONTENEDORES}?accion=modificar`, 'POST', { ...datos, idContenedor });
          guardado = { ...guardado, ...datos };
          mostrarConfirmacion(`Contenedor ${idContenedor} modificado.`);
          return;
        }
        const resultado = await enviarJson(API_CONTENEDORES, 'POST', { ...datos, capacidad: elegir('contCapacidad').value });
        mostrarConfirmacion(`Contenedor creado con ID ${resultado.id}.`);
        form.reset();
        mostrarUbicacion('', '');
      } catch (error) {
        alert(`No se pudo ${idContenedor ? 'modificar' : 'crear'} el contenedor: ${error.message}`);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarMapa();
    iniciarFormulario();
    if (idContenedor) cargarContenedor();
  });
})();
