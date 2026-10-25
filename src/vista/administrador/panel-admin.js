'use strict';

// datos de prueba de cuadrillas y rutas, todavía sin conexión a la base
const DATOS_PRUEBA = {
  cuadrillas: [
    { id: 'CU-01', nombre: 'Cuadrilla Centro 1', integrantes: 3, activo: true },
    { id: 'CU-02', nombre: 'Cuadrilla Pocitos 1', integrantes: 4, activo: true },
  ],
  rutas: [
    {
      id: 'RT-01',
      nombre: 'Ruta Pocitos Norte',
      barrio: 'Pocitos',
      idCuadrilla: 'CU-02',
      idCamion: 'CA-02',
      dias: 'Lunes, Miércoles, Viernes',
      activo: true,
    },
  ],
};

// tablas de gestión: chip del estado de un usuario, un contenedor, un camión, una instalación, una ruta o una incidencia y botones de acción con ícono
const CHIP_ESTADO_USUARIO = { Activo: 'resuelto', Suspendido: 'revision', Eliminado: 'baja' };
// los contenedores eliminados no se muestran (RF-CON-05), así que su estado no lleva chip
const CHIP_ESTADO_CONTENEDOR = { Funcional: 'resuelto', Mantenimiento: 'revision', Deshabilitado: 'baja' };
const CHIP_ESTADO_CAMION = {
  Disponible: 'resuelto',
  'En circulación': 'recibido',
  'No disponible': 'revision',
  Mantenimiento: 'revision',
  'Dado de baja': 'baja',
};
const CHIP_ESTADO_INSTALACION = { Activa: 'resuelto', 'Cerrado por capacidad': 'revision', 'Fuera de servicio': 'baja' };
const CHIP_ESTADO_RUTA = { Programada: 'recibido', 'En curso': 'revision', Finalizada: 'resuelto', Cancelada: 'baja' };
const CHIP_ESTADO_INCIDENCIA = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: 'baja' };

// RF-CON-05: el contenedor eliminado ya no se consulta, así que su ID queda sin enlace
const generarEnlaceContenedor = (id, estado) =>
  estado === 'Eliminado' ? `<strong>#${id}</strong>` : `<a href="../contenedores/ver.php?id=${id}" class="enlace-detalle"><strong>#${id}</strong></a>`;

// RF-CON-05: confirmación de la eliminación de un contenedor, la misma desde la tabla y desde su consulta
const confirmarEliminarContenedor = (id) =>
  confirmar(
    { titulo: 'Eliminar contenedor', boton: 'Eliminar', peligro: true },
    `El contenedor ${id} pasa a estado Eliminado y deja de mostrarse en el sistema.`
  );

// RF-CAM-03: confirmación de la baja de un camión, la misma desde la tabla y desde su consulta
const confirmarBajaCamion = (matricula) =>
  confirmar(
    { titulo: 'Dar de baja camión', boton: 'Dar de baja', peligro: true },
    `El camión ${matricula} pasa a estado "Dado de baja". Para volver a usarlo, se da de alta otra vez con la misma matrícula.`
  );

// RF-USR-07: textos del pop-up de cada acción de baja de un usuario, los mismos desde la tabla y desde su consulta
const CONFIRMACIONES_BAJA_USUARIO = {
  suspender: {
    titulo: 'Suspender usuario',
    boton: 'Suspender',
    peligro: true,
    mensaje: (u) => `${u.nombre} no podrá iniciar sesión hasta que lo reactives.`,
  },
  reactivar: {
    titulo: 'Reactivar usuario',
    boton: 'Reactivar',
    peligro: false,
    mensaje: (u) => `${u.nombre} podrá volver a iniciar sesión.`,
  },
  eliminar: {
    titulo: 'Eliminar usuario',
    boton: 'Eliminar',
    peligro: true,
    mensaje: (u) =>
      `${u.nombre} pasa a estado Eliminado${u.rolGestion ? ` y pierde su rol de ${u.rolGestion}` : ''}. ` +
      'Sus datos se conservan, pero la cuenta no se puede reactivar.',
  },
};

const confirmarBajaUsuario = (accion, u) => confirmar(CONFIRMACIONES_BAJA_USUARIO[accion], CONFIRMACIONES_BAJA_USUARIO[accion].mensaje(u));

// un punto en Google Maps: se completa con "latitud,longitud"
const URL_GOOGLE_MAPS = 'https://www.google.com/maps/search/?api=1&query=';

// zoom de calle fijo del mapa de un contenedor: no se mueve ni se acerca, para eso está el mapa global
const ZOOM_UBICACION = 17;

// mapa que no se arrastra ni cambia de zoom: solo muestra una ubicación
const OPCIONES_MAPA_FIJO = {
  dragging: false,
  touchZoom: false,
  scrollWheelZoom: false,
  doubleClickZoom: false,
  boxZoom: false,
  keyboard: false,
  zoomControl: false,
};

// calles de OpenStreetMap debajo de un mapa de Leaflet; OpenStreetMap exige mostrar la atribución de sus datos
const agregarMapaBase = (mapa) =>
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(mapa);

// pedidos de datos que cada mapa sigue esperando, con su indicador de carga
const cargasMapa = new WeakMap();

// indicador arriba a la derecha del mapa mientras espera el pedido (de la api o de OSRM); se va cuando terminan todos los que tiene en curso. devuelve lo que trae el pedido
async function mostrarCargaMapa(mapa, pedido) {
  if (!mapa) return pedido;
  if (!cargasMapa.has(mapa)) {
    const indicador = L.control({ position: 'topright' });
    indicador.onAdd = () => {
      const elemento = L.DomUtil.create('div', 'mapa-carga');
      elemento.setAttribute('role', 'status');
      elemento.setAttribute('aria-label', 'Cargando datos del mapa');
      return elemento;
    };
    cargasMapa.set(mapa, { pendientes: 0, elemento: indicador.addTo(mapa).getContainer() });
  }
  const carga = cargasMapa.get(mapa);
  carga.pendientes++;
  carga.elemento.hidden = false;
  try {
    return await pedido;
  } finally {
    carga.pendientes--;
    carga.elemento.hidden = carga.pendientes === 0;
  }
}

// mapa de templates/selector-ubicacion.php: el clic o las coordenadas escritas a mano eligen la ubicación, dentro de Montevideo; crearMarca arma
// la marca de la ubicación (por defecto, el pin de Leaflet); devuelve cómo mostrar un aviso, poner una ubicación (vacía, la quita), centrar el mapa y redibujar la marca
function iniciarSelectorUbicacion(crearMarca = (posicion) => L.marker(posicion)) {
  const elementoMapa = document.getElementById('ubicacionMapa');
  const inputLatitud = document.getElementById('ubicacionLatitud');
  const inputLongitud = document.getElementById('ubicacionLongitud');
  const aviso = document.getElementById('ubicacionAviso');
  const limites = L.latLngBounds(JSON.parse(elementoMapa.dataset.limites));
  // bloqueado, el mapa queda fijo y solo muestra la ubicación guardada
  const bloqueado = Boolean(elementoMapa.dataset.bloqueado);
  const mapa = L.map(elementoMapa, bloqueado ? OPCIONES_MAPA_FIJO : { maxBounds: limites.pad(0.1), maxBoundsViscosity: 1 }).fitBounds(limites);
  mapa.setMinZoom(mapa.getZoom());
  agregarMapaBase(mapa);
  let marca = null;

  function mostrarAviso(texto) {
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  // la marca se vuelve a crear en cada cambio, así toma el estilo del momento, como el color del residuo de un contenedor
  function mostrarMarca(posicion) {
    marca?.remove();
    marca = crearMarca(posicion).addTo(mapa);
  }

  function mostrarUbicacion(latitud, longitud) {
    inputLatitud.value = latitud;
    inputLongitud.value = longitud;
    if (latitud !== '') {
      mostrarMarca([Number(latitud), Number(longitud)]);
      return;
    }
    marca?.remove();
    marca = null;
  }

  if (!bloqueado) {
    // el clic completa la latitud y la longitud con los 7 decimales que guarda la base
    mapa.on('click', (evento) => {
      if (!limites.contains(evento.latlng)) {
        mostrarAviso('La ubicación tiene que estar dentro de Montevideo.');
        return;
      }
      mostrarAviso('');
      mostrarUbicacion(evento.latlng.lat.toFixed(7), evento.latlng.lng.toFixed(7));
    });
    // las coordenadas escritas a mano mueven la marca cuando caen dentro de Montevideo
    [inputLatitud, inputLongitud].forEach((input) =>
      input.addEventListener('input', () => {
        const posicion = L.latLng(Number(inputLatitud.value), Number(inputLongitud.value));
        if (limites.contains(posicion)) mostrarMarca(posicion);
      })
    );
  }

  return {
    mostrarAviso,
    mostrarUbicacion,
    centrar: (latitud, longitud, zoom) => mapa.setView([Number(latitud), Number(longitud)], zoom),
    actualizarMarca() {
      if (marca) mostrarMarca(marca.getLatLng());
    },
  };
}

// mapa fijo centrado en la ubicación de la fila, con la marca que arma crearMarca; el mapa se crea la primera vez y después se reutiliza
function mostrarUbicacionFija(idMapa, fila, crearMarca) {
  const elemento = document.getElementById(idMapa);
  if (typeof L === 'undefined') {
    elemento.textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
    return;
  }
  if (!elemento.mapa) {
    elemento.mapa = L.map(elemento, OPCIONES_MAPA_FIJO);
    agregarMapaBase(elemento.mapa);
  }
  const posicion = obtenerPosicion(fila);
  elemento.mapa.setView(posicion, ZOOM_UBICACION);
  elemento.marca?.remove();
  elemento.marca = crearMarca(posicion).addTo(elemento.mapa);
}

// RF-MAP-01: en todos los mapas, el contenedor es un punto chico con el color de su tipo de residuo; su ID aparece al pasar el mouse
const ESTILO_CONTENEDOR = { radius: 6, color: obtenerVariableCss('--contenedor-borde'), weight: 1, fillOpacity: 1 };

const crearPuntoContenedor = (posicion, tipo) => L.circleMarker(posicion, { ...ESTILO_CONTENEDOR, fillColor: COLOR_RESIDUO[tipo] });

const mostrarUbicacionContenedor = (idMapa, c) => mostrarUbicacionFija(idMapa, c, (posicion) => crearPuntoContenedor(posicion, c.tipo).bindTooltip(`Contenedor #${c.id}`));

// RF-MAP-03: la instalación lleva el color de su tipo de residuo, o el de varios si acepta más de uno, y VE o CA según su tipo; destacada, resalta
// sobre el mapa (en el mapa global van todas sin destacar)
function generarMarcaInstalacion(i, destacada = true) {
  const color = i.tiposResiduo.length === 1 ? COLOR_RESIDUO[i.tiposResiduo[0]] : COLOR_VARIOS;
  const sigla = i.tipo === 'Vertedero' ? 'VE' : 'CA';
  return `<span class="mapa-marca mapa-marca-instalacion${destacada ? ' mapa-marca-destacada' : ''}" style="background:${color}">${sigla}</span>`;
}

const mostrarUbicacionInstalacion = (idMapa, i) =>
  mostrarUbicacionFija(idMapa, i, (posicion) =>
    L.marker(posicion, { interactive: false, icon: L.divIcon({ className: '', html: generarMarcaInstalacion(i), iconSize: [40, 40], iconAnchor: [20, 20] }) })
  );

// RF-MAP-04: recorrido de una ruta trazado por las calles con el servicio público de OSRM, que acepta hasta 25 puntos por pedido
const URL_OSRM = 'https://router.project-osrm.org/route/v1/driving/';
const MAX_PUNTOS_OSRM = 25;
// los trazados ya pedidos a OSRM se guardan por clave para no volver a pedirlos
const trazados = new Map();

const obtenerPosicion = (fila) => [Number(fila.latitud), Number(fila.longitud)];

// cada ruta tiene un color distinto: el tono avanza por el ángulo áureo según su número
const obtenerColorRuta = (id) => `hsl(${Math.round((id * 137.508) % 360)}, 75%, 40%)`;

// el recorrido sale de la primera parada, sigue el orden de visita y termina en la instalación de destino
const obtenerPuntosRuta = (paradas, destino) => [...paradas.map(obtenerPosicion), obtenerPosicion(destino)];

// distancia en metros entre dos puntos [lat, lng] sobre la superficie terrestre
function calcularDistancia([lat1, lng1], [lat2, lng2]) {
  const rad = Math.PI / 180;
  const dLat = (lat2 - lat1) * rad;
  const dLng = (lng2 - lng1) * rad;
  const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLng / 2) ** 2;
  return 2 * 6371000 * Math.asin(Math.sqrt(a));
}

const calcularDistanciaRecta = (puntos) => puntos.slice(1).reduce((total, p, i) => total + calcularDistancia(puntos[i], p), 0);

const formatearKm = (metros) => `${(metros / 1000).toFixed(2).replace('.', ',')} km`;

// pide a OSRM el camino por calles en tramos; si falla, el recorrido se dibuja en línea recta
async function trazarRecorrido(puntos) {
  const clave = puntos.map((p) => p.join(',')).join(';');
  if (trazados.has(clave)) return trazados.get(clave);

  let resultado;
  try {
    const linea = [];
    let metros = 0;
    for (let i = 0; i < puntos.length - 1; i += MAX_PUNTOS_OSRM - 1) {
      const tramo = puntos.slice(i, i + MAX_PUNTOS_OSRM);
      const coords = tramo.map(([lat, lng]) => `${lng},${lat}`).join(';');
      const control = new AbortController();
      const temporizador = setTimeout(() => control.abort(), 8000);
      const respuesta = await fetch(`${URL_OSRM}${coords}?overview=full&geometries=geojson`, { signal: control.signal });
      clearTimeout(temporizador);
      const cuerpo = await respuesta.json();
      if (cuerpo.code !== 'Ok') throw new Error(cuerpo.code);
      linea.push(...cuerpo.routes[0].geometry.coordinates.map(([lng, lat]) => [lat, lng]));
      metros += cuerpo.routes[0].distance;
    }
    resultado = { linea, metros, porCalles: true };
  } catch {
    resultado = { linea: puntos, metros: calcularDistanciaRecta(puntos), porCalles: false };
  }
  trazados.set(clave, resultado);
  return resultado;
}

// RF-RUT-03, RF-INS-03: avisos de una ruta programada que pasó su hora sin iniciarse o que tiene un destino que no está activo
function listarAvisosRuta(r) {
  const avisos = [];
  if (r.atrasada) avisos.push('Programación atrasada: la ruta no se inició a su hora');
  if (r.estado === 'Programada' && r.estadoInstalacion !== 'Activa') avisos.push(`Destino no activo (${r.estadoInstalacion})`);
  return avisos;
}

const formatearKilos = (valor) => `${Number(valor).toLocaleString('es-UY')} kg`;

// RF-INS-03: el porcentaje de ocupación lleva aviso desde el 80% y otro color al llegar al 100%
const CHIP_CAPACIDAD = { advertencia: 'revision', llena: 'baja' , estable: 'resuelto'};

function generarOcupacionInstalacion(i) {
  const porcentaje = `${i.porcentaje}%`;
  const chip = CHIP_CAPACIDAD[i.nivelCapacidad];
  return chip ? `<span class="status-chip status-chip-${chip}">${porcentaje}</span>` : porcentaje;
}

const ICONOS_ACCION = {
  modificar: '<path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />',
  suspender: '<circle cx="12" cy="12" r="9" /><path d="M10 9v6M14 9v6" />',
  reactivar: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8" /><path d="M3 3v5h5" />',
  revocar: '<circle cx="9" cy="8" r="3.2" /><path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" /><path d="M16 11h6" />',
  eliminar: '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
  subir: '<path d="M12 19V5" /><path d="m5 12 7-7 7 7" />',
  bajar: '<path d="M12 5v14" /><path d="m19 12-7 7-7-7" />',
};

const generarIconoAccion = (accion) =>
  `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">${ICONOS_ACCION[accion]}</svg>`;

const generarBotonAccion = (accion, id, titulo, clase = '') =>
  `<button type="button" class="icon-btn${clase}" data-accion="${accion}" data-id="${id}" title="${titulo}" aria-label="${titulo}">${generarIconoAccion(accion)}</button>`;

const SIN_DATOS = 'Sin datos';

// páginas de consulta: cada bloque es una lista de pares título y valor; un dato que no existe se muestra como "sin datos"
// un tercer elemento opcional es la clase del dato, por ejemplo datos-fila-doble
function llenarDatos(id, pares) {
  document.getElementById(id).innerHTML = pares
    .map(([titulo, valor, clase]) => `<div${clase ? ` class="${clase}"` : ''}><dt>${titulo}</dt><dd>${valor ?? SIN_DATOS}</dd></div>`)
    .join('');
}

// paso de la barra de avance de cada estado de la incidencia
const PASO_ESTADO = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };

function formatearTiempo(minutos) {
  if (minutos === null) return '';
  if (minutos < 60) return `${minutos} min`;
  if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
  return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
}

// tarjeta de una de las últimas incidencias del dashboard; desde su ID se abre su consulta
function generarTarjetaIncidencia(inc) {
  const paso = PASO_ESTADO[inc.estado] || 0;
  const tiempo = inc.minutos === null ? '' : ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${formatearTiempo(inc.minutos)}`;
  const resolucion = inc.fechaResolucion ? ` · resuelta el ${escaparHtml(inc.fechaResolucion)}` : '';

  return `
    <article class="incident-card">
      <div class="incident-card-top">
        <div>
          <div class="incident-card-type">${escaparHtml(inc.motivo)}</div>
          <div class="incident-card-meta"><a href="../incidencias/ver.php?id=${inc.id}" class="enlace-detalle">#${inc.id}</a> · Contenedor ${inc.idContenedor} · ${escaparHtml(inc.fecha)}${resolucion}${tiempo}</div>
        </div>
        <span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[inc.estado]}">${escaparHtml(inc.estado)}</span>
      </div>
      <p class="incident-card-desc">${escaparHtml(inc.descripcion)}</p>
      <div class="status-track" aria-hidden="true">
        <span class="status-track-step ${paso >= 1 ? 'is-done' : ''}"></span>
        <span class="status-track-step ${paso >= 2 ? 'is-done' : ''}"></span>
        <span class="status-track-step ${paso >= 3 ? 'is-done' : ''}"></span>
      </div>
    </article>`;
}
