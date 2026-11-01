(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/vecino/api/incidencias.php';
  const API_CONTENEDORES = '../../../controlador/vecino/api/contenedores.php';
  const API_ESQUINA = '../../../controlador/vecino/api/esquina.php';

  // zoom al que se acerca el mapa cuando se escribe el ID de un contenedor
  const ZOOM_CONTENEDOR = 17;
  // zoom al que se acerca el mapa en la esquina buscada, para ver sus contenedores
  const ZOOM_ESQUINA = 18;
  // RF-INC-01: el contenedor más cercano a la esquina se elige solo si está a estos metros o menos; más lejos, ya no sería el de esa esquina
  const DISTANCIA_MAX_ESQUINA = 200;
  // el contenedor elegido se agranda y lleva el borde amarillo, como las paradas de una ruta en el panel del administrador
  const ESTILO_ELEGIDO = { radius: 10, weight: 3, color: obtenerVariableCss('--contenedor-parada') };

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formIncidencia');
  const inputContenedor = elegir('incContenedor');
  const inputCalle = elegir('incCalle');
  const inputEsquina = elegir('incEsquina');
  const inputFoto = elegir('incFoto');
  const btnQuitarFoto = elegir('btnQuitarFoto');

  let mapa = null;
  // cada contenedor del mapa por su ID, con su marca y su tipo de residuo, y el pedido que los trae
  const contenedores = new Map();
  let cargaContenedores = null;
  let marcaElegida = null;
  // pin de la última esquina buscada
  let marcaEsquina = null;

  // la marca del ID elegido resalta sobre las demás y debajo del mapa se ve cuál es; sin ID, o con uno que no está en el mapa, no resalta ninguna
  function resaltarContenedor(id) {
    marcaElegida?.setStyle(ESTILO_CONTENEDOR);
    const contenedor = contenedores.get(id);
    marcaElegida = contenedor?.marca ?? null;
    marcaElegida?.setStyle(ESTILO_ELEGIDO).bringToFront();
    elegir('contenedorElegido').textContent = contenedor ? `Contenedor elegido: #${id} (${contenedor.tipo}).` : 'Todavía no elegiste un contenedor.';
  }

  // el ID es el dato que se envía, se elija el contenedor de la forma que sea
  function elegirContenedor(id) {
    inputContenedor.value = id;
    resaltarContenedor(id);
  }

  // RF-MAP-01: cada contenedor es un punto con el color de su tipo de residuo y su ID al pasar el mouse; tocarlo lo elige
  async function cargarContenedores() {
    try {
      const lista = await mostrarCargaMapa(mapa, llamarApi(API_CONTENEDORES));
      lista.forEach((c) => {
        const marca = crearPuntoContenedor(obtenerPosicion(c), c.tipo).bindTooltip(`Contenedor #${c.id} · ${c.tipo}`).addTo(mapa);
        marca.on('click', () => elegirContenedor(c.id));
        contenedores.set(c.id, { marca, tipo: c.tipo });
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
      elemento.textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet o elegí el contenedor por su ID.';
      return;
    }
    const limites = L.latLngBounds(JSON.parse(elemento.dataset.limites));
    mapa = L.map(elemento, { maxBounds: limites.pad(0.1), maxBoundsViscosity: 0.8, preferCanvas: true }).setView(CENTRO_CIUDAD, ZOOM_CIUDAD);
    mapa.setMinZoom(mapa.getBoundsZoom(limites));
    agregarMapaBase(mapa);
    cargaContenedores = cargarContenedores();

    // el ID escrito resalta su contenedor mientras se escribe, y el mapa se acerca hasta él al terminar, para no saltar con cada dígito
    inputContenedor.addEventListener('input', () => resaltarContenedor(Number(inputContenedor.value)));
    inputContenedor.addEventListener('change', () => {
      if (marcaElegida) mapa.setView(marcaElegida.getLatLng(), Math.max(mapa.getZoom(), ZOOM_CONTENEDOR));
    });
  }

  // cada parte del formulario se muestra con las formas de ubicar el contenedor que lista su data-modo; el mapa, que no se dibuja mientras está
  // oculto, se reacomoda al volver y se centra en el contenedor elegido
  function mostrarModo(modo) {
    form.querySelectorAll('[data-modo]').forEach((parte) => {
      parte.hidden = !parte.dataset.modo.split(' ').includes(modo);
    });
    if (mapa && modo !== 'id') {
      mapa.invalidateSize();
      if (marcaElegida) mapa.setView(marcaElegida.getLatLng(), Math.max(mapa.getZoom(), ZOOM_CONTENEDOR));
    }
  }

  const obtenerModo = () => form.querySelector('[name="modoUbicacion"]:checked').value;

  // el contenedor del mapa más cercano a la posición, si está a DISTANCIA_MAX_ESQUINA metros o menos, o null
  function obtenerContenedorCercano(posicion) {
    let cercano = null;
    let menorDistancia = DISTANCIA_MAX_ESQUINA;
    contenedores.forEach(({ marca }, id) => {
      const distancia = posicion.distanceTo(marca.getLatLng());
      if (distancia <= menorDistancia) {
        menorDistancia = distancia;
        cercano = id;
      }
    });
    return cercano;
  }

  // RF-INC-01: el mapa se acerca a la esquina, la marca con un pin y elige el contenedor más cercano, que el vecino puede cambiar tocando otro
  async function buscarEsquina() {
    if (!mapa) {
      alert('Sin el mapa no se puede ubicar la esquina: elegí el contenedor por su ID.');
      return;
    }
    const calle = inputCalle.value.trim();
    const esquina = inputEsquina.value.trim();
    if (!calle || !esquina) {
      alert('Escribí la calle y la esquina.');
      return;
    }
    try {
      const punto = await mostrarCargaMapa(mapa, llamarApi(`${API_ESQUINA}?${new URLSearchParams({ calle, esquina })}`));
      const posicion = L.latLng(punto.latitud, punto.longitud);
      marcaEsquina?.remove();
      marcaEsquina = L.marker(posicion).bindTooltip(escaparHtml(`${calle} y ${esquina}`)).addTo(mapa);
      mapa.setView(posicion, ZOOM_ESQUINA);
      // si la esquina se buscó antes de que llegaran los contenedores, se los espera
      await cargaContenedores;
      const cercano = obtenerContenedorCercano(posicion);
      elegirContenedor(cercano ?? '');
      if (cercano === null) alert(`No hay contenedores a menos de ${DISTANCIA_MAX_ESQUINA} m de esa esquina: elegí uno en el mapa.`);
    } catch (error) {
      alert(`No se pudo ubicar la esquina: ${error.message}`);
    }
  }

  const mostrarBtnQuitarFoto = () => {
    btnQuitarFoto.hidden = !inputFoto.files.length;
  };

  // el reporte va como formulario porque puede llevar la foto; el contenedor y el peso de la foto se revisan antes, así no se envía de balde
  async function reportar(evento) {
    evento.preventDefault();
    if (!inputContenedor.value) {
      alert('Elegí el contenedor de la incidencia: tocándolo en el mapa, escribiendo su ID o buscando la calle y la esquina.');
      return;
    }
    const maxBytes = Number(inputFoto.dataset.maxBytes);
    if (inputFoto.files[0]?.size > maxBytes) {
      alert(`La foto puede pesar hasta ${maxBytes / 1048576} MB.`);
      return;
    }
    try {
      const incidencia = await llamarApi(API_INCIDENCIAS, { method: 'POST', body: new FormData(form) });
      mostrarAvisoExito(`Incidencia #${incidencia.id} reportada. Podés seguir su estado en Mis incidencias.`);
      form.reset();
      marcaEsquina?.remove();
      marcaEsquina = null;
      resaltarContenedor(0);
      mostrarModo(obtenerModo());
      mostrarBtnQuitarFoto();
    } catch (error) {
      alert(`No se pudo enviar el reporte: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarMapa();
    // el navegador puede recordar la forma elegida al volver a la página
    mostrarModo(obtenerModo());
    form.addEventListener('change', (evento) => {
      if (evento.target.name === 'modoUbicacion') mostrarModo(evento.target.value);
    });
    elegir('btnBuscarEsquina').addEventListener('click', buscarEsquina);
    // Enter en la calle o la esquina busca la esquina en vez de enviar el reporte
    [inputCalle, inputEsquina].forEach((input) =>
      input.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Enter') return;
        evento.preventDefault();
        buscarEsquina();
      })
    );
    form.addEventListener('submit', reportar);
    inputFoto.addEventListener('change', mostrarBtnQuitarFoto);
    // vaciar el campo deja el reporte sin foto
    btnQuitarFoto.addEventListener('click', () => {
      inputFoto.value = '';
      mostrarBtnQuitarFoto();
    });
  });
})();
