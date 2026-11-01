(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/vecino/api/incidencias.php';
  const API_CONTENEDORES = '../../../controlador/vecino/api/contenedores.php';

  // zoom al que se acerca el mapa cuando se escribe el ID de un contenedor
  const ZOOM_CONTENEDOR = 17;
  // el contenedor elegido se agranda y lleva el borde amarillo, como las paradas de una ruta en el panel del administrador
  const ESTILO_ELEGIDO = { radius: 10, weight: 3, color: obtenerVariableCss('--contenedor-parada') };

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formIncidencia');
  const inputContenedor = elegir('incContenedor');
  const inputFoto = elegir('incFoto');
  const btnQuitarFoto = elegir('btnQuitarFoto');

  let mapa = null;
  // marca de cada contenedor del mapa por su ID, y la del que está elegido
  const marcas = new Map();
  let marcaElegida = null;

  // la marca del ID elegido resalta sobre las demás; sin ID, o con uno que no está en el mapa, no resalta ninguna
  function resaltarContenedor(id) {
    marcaElegida?.setStyle(ESTILO_CONTENEDOR);
    marcaElegida = marcas.get(id) ?? null;
    marcaElegida?.setStyle(ESTILO_ELEGIDO).bringToFront();
  }

  // RF-MAP-01: cada contenedor es un punto con el color de su tipo de residuo y su ID al pasar el mouse; tocarlo lo elige
  async function cargarContenedores() {
    try {
      const contenedores = await mostrarCargaMapa(mapa, llamarApi(API_CONTENEDORES));
      contenedores.forEach((c) => {
        const marca = crearPuntoContenedor(obtenerPosicion(c), c.tipo).bindTooltip(`Contenedor #${c.id} · ${c.tipo}`).addTo(mapa);
        marca.on('click', () => {
          inputContenedor.value = c.id;
          resaltarContenedor(c.id);
        });
        marcas.set(c.id, marca);
      });
      resaltarContenedor(Number(inputContenedor.value));
    } catch (error) {
      elegir('mapaAviso').textContent = `No se pudieron cargar los contenedores del mapa: ${error.message}`;
      elegir('mapaAviso').hidden = false;
    }
  }

  // el mapa arranca en la ciudad y no se sale de Montevideo; sin Leaflet, el contenedor se elige igual por su ID
  function iniciarMapa() {
    const elemento = elegir('mapaReporte');
    if (typeof L === 'undefined') {
      elemento.textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet o escribí el ID del contenedor.';
      return;
    }
    const limites = L.latLngBounds(JSON.parse(elemento.dataset.limites));
    mapa = L.map(elemento, { maxBounds: limites.pad(0.1), maxBoundsViscosity: 0.8, preferCanvas: true }).setView(CENTRO_CIUDAD, ZOOM_CIUDAD);
    mapa.setMinZoom(mapa.getBoundsZoom(limites));
    agregarMapaBase(mapa);
    cargarContenedores();

    // el ID escrito resalta su contenedor mientras se escribe, y el mapa se acerca hasta él al terminar, para no saltar con cada dígito
    inputContenedor.addEventListener('input', () => resaltarContenedor(Number(inputContenedor.value)));
    inputContenedor.addEventListener('change', () => {
      if (marcaElegida) mapa.setView(marcaElegida.getLatLng(), Math.max(mapa.getZoom(), ZOOM_CONTENEDOR));
    });
  }

  const mostrarBtnQuitarFoto = () => {
    btnQuitarFoto.hidden = !inputFoto.files.length;
  };

  // el reporte va como formulario porque puede llevar la foto; el peso se revisa antes, así no se sube de balde una foto que el servidor rechaza
  async function reportar(evento) {
    evento.preventDefault();
    const maxBytes = Number(inputFoto.dataset.maxBytes);
    if (inputFoto.files[0]?.size > maxBytes) {
      alert(`La foto puede pesar hasta ${maxBytes / 1048576} MB.`);
      return;
    }
    try {
      const incidencia = await llamarApi(API_INCIDENCIAS, { method: 'POST', body: new FormData(form) });
      mostrarAvisoExito(`Incidencia #${incidencia.id} reportada. Podés seguir su estado en Mis incidencias.`);
      form.reset();
      resaltarContenedor(0);
      mostrarBtnQuitarFoto();
    } catch (error) {
      alert(`No se pudo enviar el reporte: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarMapa();
    form.addEventListener('submit', reportar);
    inputFoto.addEventListener('change', mostrarBtnQuitarFoto);
    // vaciar el campo deja el reporte sin foto
    btnQuitarFoto.addEventListener('click', () => {
      inputFoto.value = '';
      mostrarBtnQuitarFoto();
    });
  });
})();
