'use strict';

// la ruta se resuelve desde este archivo, así sirve igual para cualquier página del panel, esté en la carpeta que esté
const URL_APIS = new URL('../../../controlador/administrador/api/', document.currentScript.src).href;

// valor de una variable de css, como los colores de los mapas definidos en global.css; se lee del body, que en modo oscuro tiene los tonos oscuros
const obtenerVariableCss = (nombre) => getComputedStyle(document.body).getPropertyValue(nombre).trim();

// color de cada tipo de residuo en los mapas (RF-MAP-01)
const COLOR_RESIDUO = {
  Orgánico: obtenerVariableCss('--residuo-organico'),
  Reciclable: obtenerVariableCss('--residuo-reciclable'),
  Mezclado: obtenerVariableCss('--residuo-mezclado'),
};
// color de una instalación que acepta más de un tipo de residuo (RF-MAP-03)
const COLOR_VARIOS = obtenerVariableCss('--residuo-varios');

// zona urbana en la que arrancan los mapas de toda la ciudad
const CENTRO_CIUDAD = [-34.8836, -56.1817];
const ZOOM_CIUDAD = 13;

// calles de OpenStreetMap debajo de un mapa de Leaflet; OpenStreetMap exige mostrar la atribución de sus datos
const agregarMapaBase = (mapa) =>
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(mapa);

// RF-MAP-01: en todos los mapas, el contenedor es un punto chico con el color de su tipo de residuo; su ID aparece al pasar el mouse
const ESTILO_CONTENEDOR = { radius: 6, color: obtenerVariableCss('--contenedor-borde'), weight: 1, fillOpacity: 1 };

const crearPuntoContenedor = (posicion, tipo) => L.circleMarker(posicion, { ...ESTILO_CONTENEDOR, fillColor: COLOR_RESIDUO[tipo] });

const obtenerPosicion = (fila) => [Number(fila.latitud), Number(fila.longitud)];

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

const mostrarUbicacionContenedor = (idMapa, c) => mostrarUbicacionFija(idMapa, c, (posicion) => crearPuntoContenedor(posicion, c.tipo).bindTooltip(`Contenedor #${c.id}`));

// la instalación se marca con su sigla y el color de sus residuos (generarMarcaInstalacion); tiposResiduo es una lista
const mostrarUbicacionInstalacion = (idMapa, i) =>
  mostrarUbicacionFija(idMapa, i, (posicion) =>
    L.marker(posicion, { interactive: false, icon: L.divIcon({ className: '', html: generarMarcaInstalacion(i), iconSize: [40, 40], iconAnchor: [20, 20] }) })
  );

// RF-CAM-01: celda del vehículo en las tablas de camiones: marca y modelo, con el año entre paréntesis
function generarCeldaVehiculo(c) {
  const nombre = escaparHtml([c.marca, c.modelo].filter(Boolean).join(' '));
  if (!c.anio) return nombre || '-';
  return nombre ? `${nombre} (${c.anio})` : c.anio;
}

// RF-CAM-01: la matrícula son 3 letras y 4 números; se acepta con minúsculas, espacios o guiones y queda escrita como corresponde.
// Devuelve la matrícula, o null si no es válida, y entonces el campo muestra el aviso
function validarMatricula(input) {
  const matricula = input.value.toUpperCase().replace(/[\s-]/g, '');
  input.value = matricula;
  input.setCustomValidity(/^[A-Z]{3}[0-9]{4}$/.test(matricula) ? '' : 'Escribí la matrícula con 3 letras y 4 números, por ejemplo SIM0001.');
  return input.reportValidity() ? matricula : null;
}

// un punto en Google Maps: se completa con "latitud,longitud"
const URL_GOOGLE_MAPS = 'https://www.google.com/maps/search/?api=1&query=';

const formatearKilos = (valor) => `${Number(valor).toLocaleString('es-UY')} kg`;

// la ocupación de una instalación en kilos y en porcentaje de su capacidad total, por ejemplo "131.000 kg (26%)"
const formatearOcupacion = (kilos, total) => `${formatearKilos(kilos)} (${Math.floor((Number(kilos) / Number(total)) * 100)}%)`;

// RF-INS-03: el porcentaje de ocupación lleva aviso desde el 80% y otro color al llegar al 100%
const CHIP_CAPACIDAD = { advertencia: 'revision', llena: 'baja', estable: 'resuelto' };

function generarOcupacionInstalacion(i) {
  const porcentaje = `${i.porcentaje}%`;
  const chip = CHIP_CAPACIDAD[i.nivelCapacidad];
  return chip ? `<span class="status-chip status-chip-${chip}">${porcentaje}</span>` : porcentaje;
}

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

// utilidades
function mostrarExito(elemento) {
  elemento.classList.add('is-visible');
  window.clearTimeout(elemento.temporizadorOcultar);
  elemento.temporizadorOcultar = window.setTimeout(() => elemento.classList.remove('is-visible'), 3200);
}

// cartel de templates/aviso-exito.php: queda a la vista hasta que se cierra con su cruz
function mostrarAvisoExito(texto) {
  const aviso = document.getElementById('avisoExito');
  document.getElementById('avisoExitoTexto').textContent = texto;
  aviso.classList.add('is-visible');
  aviso.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

document.addEventListener('click', (evento) => {
  evento.target.closest('.aviso-cerrar')?.closest('.aviso-cerrable')?.classList.remove('is-visible');
});

const formatearNumero = (numero) => numero.toLocaleString('es-UY');

// RF-INC-04: tiempo desde la apertura de una incidencia hasta su resolución, o hasta ahora si sigue pendiente
function formatearTiempo(minutos) {
  if (minutos === null) return '';
  if (minutos < 60) return `${minutos} min`;
  if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
  return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
}

// RF-INC-04: el tiempo desde la apertura, hasta la resolución si ya se resolvió
function formatearTiempoIncidencia(i) {
  if (i.minutos === null) return 'No se cuenta: la incidencia se canceló';
  return i.estado === 'Resuelta' ? `Se resolvió en ${formatearTiempo(i.minutos)}` : `Abierta hace ${formatearTiempo(i.minutos)}`;
}

// chip del estado de una incidencia, en las tablas del administrador y del vecino
const CHIP_ESTADO_INCIDENCIA = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: 'baja' };

// chip del estado de un camión y de una instalación, en las consultas del administrador y del cuadrillero
const CHIP_ESTADO_CAMION = {
  Disponible: 'resuelto',
  'En circulación': 'recibido',
  'No disponible': 'revision',
  Mantenimiento: 'revision',
  'Dado de baja': 'baja',
};
const CHIP_ESTADO_INSTALACION = { Activa: 'resuelto', 'Cerrado por capacidad': 'revision', 'Fuera de servicio': 'baja' };

// chip del estado de una ruta, en las tablas y consultas del administrador y del cuadrillero
const CHIP_ESTADO_RUTA = { Programada: 'recibido', 'En curso': 'revision', Finalizada: 'resuelto', Cancelada: 'baja' };

// RF-RUT-03, RF-INS-03: avisos de una ruta programada que pasó su hora sin iniciarse o que tiene un destino que no está activo
function listarAvisosRuta(r) {
  const avisos = [];
  if (r.atrasada) avisos.push('Programación atrasada: la ruta no se inició a su hora');
  if (r.estado === 'Programada' && r.estadoInstalacion !== 'Activa') avisos.push(`Destino no activo (${r.estadoInstalacion})`);
  return avisos;
}

// RF-RUT-03, RF-INS-03: celda del estado de una ruta en una tabla; con avisos, lleva un "!" que los muestra al pasar el mouse, uno por línea
function generarCeldaEstadoRuta(r) {
  const avisos = listarAvisosRuta(r);
  const chipEstado = `<span class="status-chip status-chip-${CHIP_ESTADO_RUTA[r.estado]}">${r.estado}</span>`;
  if (!avisos.length) return chipEstado;
  const texto = avisos.join('\n');
  return `${chipEstado} <span class="status-chip status-chip-baja" title="${texto}" aria-label="${texto}">!</span>`;
}

// tarjeta de .stats-grid con su etiqueta y su valor; la destacada lleva el valor en verde
const generarTarjetaEstadistica = (tarjeta) => `
  <div class="stat-card">
    <div class="stat-card-label">${tarjeta.etiqueta}</div>
    <div class="stat-card-value${tarjeta.destacada ? ' is-accent' : ''}">${formatearNumero(tarjeta.valor)}</div>
  </div>`;

const SIN_DATOS = 'Sin datos';

// páginas de consulta: cada bloque es una lista de pares título y valor; un dato que no existe se muestra como "sin datos"
// un tercer elemento opcional es la clase del dato, por ejemplo datos-fila-doble
function llenarDatos(id, pares) {
  document.getElementById(id).innerHTML = pares
    .map(([titulo, valor, clase]) => `<div${clase ? ` class="${clase}"` : ''}><dt>${titulo}</dt><dd>${valor ?? SIN_DATOS}</dd></div>`)
    .join('');
}

function escaparHtml(texto) {
  const elemento = document.createElement('div');
  elemento.textContent = texto;
  return elemento.innerHTML;
}

// RF-USR-02: CI de 8 dígitos sin puntos ni guion; devuelve el problema, o '' si es válida
function validarCi(ci) {
  if (!/^[0-9]{8}$/.test(ci)) {
    return `La cédula tiene ${ci.length} dígitos y debe tener 8 (incluido el dígito verificador).`;
  }
  // dígito verificador uruguayo: pesos 2,9,8,7,6,3,4 sobre los primeros 7 dígitos
  const suma = [2, 9, 8, 7, 6, 3, 4].reduce((total, peso, i) => total + peso * Number(ci[i]), 0);
  const digito = (10 - (suma % 10)) % 10;
  return digito === Number(ci[7]) ? '' : `El dígito verificador de la cédula no es correcto: con esos primeros 7 números, el último debería ser ${digito}.`;
}

// filas que pide de una vez una tabla con buscador; el servidor no entrega más que esto por pedido
const FILAS_POR_PEDIDO = 100;

// tablas con buscador, por id del tbody: de dónde salen los datos, cómo se dibujan, lo buscado y las filas que ya llegaron
const tablasBusqueda = new Map();

// en celular solo baja de renglón el texto de una celda más largo que esto, como un nombre o una descripción; uno corto, como "10.000 kg" o una fecha con hora, queda entero
const MAX_CARACTERES_CELDA_CORTA = 20;

// llena una tabla de tabla.php: una fila por elemento y una celda por función, en el orden de las columnas; si no la ordena la base, mantiene el orden elegido
function llenarTabla(id, filas, celdas, mensajeVacio) {
  const tbody = document.getElementById(id);
  tbody.innerHTML = filas.length
    ? filas.map((fila) => `<tr>${celdas.map((celda) => `<td>${celda(fila)}</td>`).join('')}</tr>`).join('')
    : `<tr><td colspan="${celdas.length}">${mensajeVacio}</td></tr>`;
  tbody.querySelectorAll('td').forEach((celda) => celda.classList.toggle('celda-larga', celda.textContent.trim().length > MAX_CARACTERES_CELDA_CORTA));
  if (!tablasBusqueda.has(id)) ordenarFilas(tbody);
}

// filas con datos: el mensaje de tabla vacía ocupa una sola celda
const listarFilasDatos = (tbody) => [...tbody.rows].filter((fila) => fila.cells.length > 1);

// una celda cortada con "..." (ella o su .texto-cortado) muestra su texto completo como tooltip; se revisa al pasar el mouse, así vale para cualquier ancho de ventana
document.addEventListener('mouseover', (evento) => {
  const celda = evento.target.closest('.tabla-fija td');
  if (!celda) return;
  const texto = celda.querySelector('.texto-cortado') ?? celda;
  if (texto.scrollWidth > texto.clientWidth) celda.title = celda.textContent.trim();
  else celda.removeAttribute('title');
});

// valor de una celda para ordenar: fecha dd/mm/aaaa (con hora opcional), número o texto; null si la celda no tiene dato. El número puede
// tener puntos de miles y coma decimal, como "120.000 kg" o "8,75 km". Una celda con un elemento data-orden se ordena por ese número
function obtenerValorOrden(celda) {
  const marca = celda.querySelector('[data-orden]');
  if (marca) return Number(marca.dataset.orden);
  const texto = celda.textContent.trim();
  if (texto === '' || texto === '-' || texto === 'Sin datos') return null;
  const fecha = texto.match(/^(\d{2})\/(\d{2})\/(\d{4})(?: (\d{2}):(\d{2}))?/);
  if (fecha) return new Date(fecha[3], fecha[2] - 1, fecha[1], fecha[4] ?? 0, fecha[5] ?? 0).getTime();
  if (/^-?\d/.test(texto)) return parseFloat(texto.replace(/\.(?=\d{3}\b)/g, '').replace(',', '.'));
  return texto;
}

// reordena las filas según el título que tiene la flecha; las celdas sin dato quedan al final en los dos sentidos
function ordenarFilas(tbody) {
  const titulo = tbody.closest('table').querySelector('th[aria-sort="ascending"], th[aria-sort="descending"]');
  const filas = listarFilasDatos(tbody);
  if (!titulo || filas.length < 2) return;
  const sentido = titulo.getAttribute('aria-sort') === 'ascending' ? 1 : -1;
  filas
    .sort((filaA, filaB) => {
      const a = obtenerValorOrden(filaA.cells[titulo.cellIndex]);
      const b = obtenerValorOrden(filaB.cells[titulo.cellIndex]);
      if (a === null || b === null) return (a === null) - (b === null);
      const diferencia = typeof a === 'number' && typeof b === 'number' ? a - b : String(a).localeCompare(String(b), 'es', { numeric: true });
      return sentido * diferencia;
    })
    .forEach((fila) => tbody.append(fila));
}

// tocar un título lo ordena de menor a mayor y volver a tocarlo invierte el sentido; en las tablas con buscador ordena la base
document.addEventListener('click', (evento) => {
  const boton = evento.target.closest('.tabla-orden');
  if (!boton) return;
  const titulo = boton.closest('th');
  const tabla = titulo.closest('table');
  const sentido = titulo.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
  tabla.querySelectorAll('th[aria-sort]').forEach((th) => th.setAttribute('aria-sort', 'none'));
  titulo.setAttribute('aria-sort', sentido);
  const estado = tablasBusqueda.get(tabla.tBodies[0].id);
  if (estado) cargarFilas(estado, 0, FILAS_POR_PEDIDO);
  else ordenarFilas(tabla.tBodies[0]);
});

// pide las filas a la api y llena la tabla; si falla, muestra el error en la tabla. devuelve las filas
async function cargarTabla(id, url, celdas, mensajeVacio) {
  try {
    const filas = await llamarApi(url);
    llenarTabla(id, filas, celdas, mensajeVacio);
    return filas;
  } catch (error) {
    llenarTabla(id, [], celdas, escaparHtml(error.message));
    return [];
  }
}

// pedido a la api con lo buscado, los checkbox marcados y los desplegables visibles con una opción elegida (como clave[]), el orden y el tramo de filas
function obtenerUrlPedido(estado, desde) {
  const url = new URL(estado.url, window.location.href);
  if (estado.texto) url.searchParams.set('texto', estado.texto);
  estado.barra.querySelectorAll('.filtro-tabla input:checked').forEach((casilla) => {
    url.searchParams.append(`${casilla.closest('.filtro-tabla').dataset.clave}[]`, casilla.value);
  });
  estado.barra.querySelectorAll('.filtro-selector:not([hidden])').forEach((selector) => {
    if (selector.value) url.searchParams.append(`${selector.dataset.clave}[]`, selector.value);
  });
  const titulo = estado.tabla.querySelector('th[aria-sort="ascending"], th[aria-sort="descending"]');
  if (titulo) {
    url.searchParams.set('orden', titulo.dataset.clave);
    url.searchParams.set('sentido', titulo.getAttribute('aria-sort') === 'ascending' ? 'asc' : 'desc');
  }
  url.searchParams.set('desde', desde);
  url.searchParams.set('cantidad', FILAS_POR_PEDIDO);
  return url;
}

// conserva las primeras filas y pide las siguientes de a tramos hasta sumar la cantidad o hasta que no queden; un pedido más nuevo descarta este
async function cargarFilas(estado, desde, cantidad) {
  const numero = ++estado.ultimoPedido;
  const filas = estado.filas.slice(0, desde);
  let hayMas = true;
  try {
    while (hayMas && filas.length < desde + cantidad) {
      // la api devuelve una fila de más cuando quedan otras en la base
      const tramo = await llamarApi(obtenerUrlPedido(estado, filas.length));
      if (numero !== estado.ultimoPedido) return;
      hayMas = tramo.length > FILAS_POR_PEDIDO;
      filas.push(...tramo.slice(0, FILAS_POR_PEDIDO));
    }
  } catch (error) {
    if (numero !== estado.ultimoPedido) return;
    estado.filas = [];
    estado.tabla.querySelector('.tabla-mas').hidden = true;
    llenarTabla(estado.id, [], estado.celdas, escaparHtml(error.message));
    return;
  }
  estado.filas = filas;
  estado.tabla.querySelector('.tabla-mas').hidden = !hayMas;
  llenarTabla(estado.id, filas, estado.celdas, estado.mensajeVacio);
}

// prepara una tabla con buscador: Buscar (o Enter), los checkbox y Cargar más le piden filas a la api; devuelve su estado, con las filas que llegaron
function iniciarBusqueda(id, url, celdas, mensajeVacio) {
  const barra = document.querySelector(`[data-tabla="${id}"]`);
  const tabla = document.getElementById(id).closest('table');
  const buscador = barra.querySelector('input[type="search"]');
  const estado = { id, url, celdas, mensajeVacio, barra, tabla, texto: '', filas: [], ultimoPedido: 0 };
  tablasBusqueda.set(id, estado);

  barra.addEventListener('submit', (evento) => {
    evento.preventDefault();
    estado.texto = buscador.value.trim();
    cargarFilas(estado, 0, FILAS_POR_PEDIDO);
  });
  // vaciar el buscador (con su cruz o borrando el texto) deshace la búsqueda sin esperar a Buscar; los filtros marcados se mantienen
  buscador.addEventListener('input', () => {
    if (buscador.value.trim() !== '' || estado.texto === '') return;
    estado.texto = '';
    cargarFilas(estado, 0, FILAS_POR_PEDIDO);
  });
  barra.addEventListener('change', (evento) => {
    if (!evento.target.closest('.filtro-tabla, .filtro-selector')) return;
    mostrarSelectores(barra);
    cargarFilas(estado, 0, FILAS_POR_PEDIDO);
  });
  tabla.querySelector('.tabla-mas button').addEventListener('click', () => cargarFilas(estado, estado.filas.length, FILAS_POR_PEDIDO));

  // al volver atrás el navegador puede recordar los checkbox marcados, así que los desplegables arrancan acordes
  mostrarSelectores(barra);
  cargarFilas(estado, 0, FILAS_POR_PEDIDO);
  return estado;
}

// cada desplegable de la barra aparece solo mientras está marcado el checkbox del que depende
function mostrarSelectores(barra) {
  barra.querySelectorAll('.filtro-selector').forEach((selector) => {
    const casilla = barra.querySelector(`.filtro-tabla[data-clave="${selector.dataset.depende}"] input[value="${selector.dataset.valor}"]`);
    selector.hidden = !casilla.checked;
  });
}

// después de una acción de gestión: vuelve a pedir desde la primera fila tantas como había, así no se pierde lo cargado
function recargarTabla(id) {
  const estado = tablasBusqueda.get(id);
  return cargarFilas(estado, 0, Math.max(estado.filas.length, FILAS_POR_PEDIDO));
}

// pop-up de confirmación del pie del panel: resuelve true solo si se eligió el botón de confirmar
function confirmar({ titulo, boton, peligro, cancelar = 'Cancelar' }, mensaje) {
  const dialogo = document.getElementById('dlgConfirmar');
  const btnConfirmar = document.getElementById('dlgBoton');
  document.getElementById('dlgTitulo').textContent = titulo;
  document.getElementById('dlgMensaje').textContent = mensaje;
  document.getElementById('dlgCancelar').textContent = cancelar;
  btnConfirmar.textContent = boton;
  btnConfirmar.className = `btn ${peligro ? 'btn-peligro' : 'btn-accent'}`;
  dialogo.returnValue = '';
  dialogo.showModal();
  return new Promise((resolver) => {
    dialogo.addEventListener('close', () => resolver(dialogo.returnValue === 'confirmar'), { once: true });
  });
}

// la preferencia también se guarda en una cookie, que viaja con cada pedido: así templates/panel.php arma la página ya con ella y no se ve primero el estado por defecto
const guardarCookiePreferencia = (clave, valor) => {
  document.cookie = `${clave}=${valor}; path=/; max-age=31536000; SameSite=Lax`;
};

// colapso del panel lateral a íconos (desktop)
function iniciarColapsoSidebar() {
  const layout = document.getElementById('dashLayout');
  const sidebar = document.getElementById('dashSidebar');
  const btnColapsar = document.getElementById('sidebarCollapseBtn');

  function aplicarColapso(estaColapsado) {
    sidebar.classList.toggle('is-collapsed', estaColapsado);
    layout.classList.toggle('is-sidebar-collapsed', estaColapsado);
    document.body.classList.toggle('sidebar-collapsed', estaColapsado);
    btnColapsar.setAttribute('aria-expanded', String(!estaColapsado));

    // colapsado solo se ven los íconos, así que el nombre de cada botón aparece como tooltip
    sidebar.querySelectorAll('.dash-nav-item').forEach((opcion) => {
      if (estaColapsado) opcion.title = opcion.querySelector('.dash-nav-label').textContent;
      else opcion.removeAttribute('title');
    });
  }

  // al cargar, la cookie se copia de localStorage, así también la tiene quien eligió antes de que existiera
  const estaColapsadoGuardado = localStorage.getItem('sidebarCollapsed') === 'true';
  aplicarColapso(estaColapsadoGuardado);
  guardarCookiePreferencia('sidebarCollapsed', estaColapsadoGuardado);

  btnColapsar.addEventListener('click', () => {
    const estaColapsado = !sidebar.classList.contains('is-collapsed');
    aplicarColapso(estaColapsado);
    localStorage.setItem('sidebarCollapsed', estaColapsado);
    guardarCookiePreferencia('sidebarCollapsed', estaColapsado);
  });
}

// panel lateral deslizante con overlay (mobile)
function iniciarSidebarMovil() {
  const sidebar = document.getElementById('dashSidebar');
  const btnMenuMovil = document.getElementById('sidebarMobileToggle');
  const overlay = document.getElementById('dashOverlay');

  function cerrarSidebar() {
    sidebar.classList.remove('is-open');
    overlay.classList.remove('is-visible');
    btnMenuMovil.setAttribute('aria-expanded', 'false');
  }

  btnMenuMovil.addEventListener('click', () => {
    const estaAbierto = sidebar.classList.toggle('is-open');
    overlay.classList.toggle('is-visible', estaAbierto);
    btnMenuMovil.setAttribute('aria-expanded', String(estaAbierto));
  });

  overlay.addEventListener('click', cerrarSidebar);
}

// el modo oscuro elegido en cualquier página del sitio se aplica al cargar; el botón del encabezado lo alterna y lo guarda
function iniciarModoOscuro() {
  const btnModo = document.getElementById('btnModoOscuro');

  function aplicarModo(esOscuro) {
    document.body.classList.toggle('dark-mode', esOscuro);
    btnModo.setAttribute('aria-pressed', String(esOscuro));
    btnModo.title = esOscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';
  }

  const esOscuroGuardado = localStorage.getItem('darkMode') === 'true';
  aplicarModo(esOscuroGuardado);
  guardarCookiePreferencia('darkMode', esOscuroGuardado);

  btnModo.addEventListener('click', () => {
    const esOscuro = !document.body.classList.contains('dark-mode');
    aplicarModo(esOscuro);
    localStorage.setItem('darkMode', esOscuro);
    guardarCookiePreferencia('darkMode', esOscuro);
  });
}

// este archivo se carga después del encabezado y del panel lateral, así que sus elementos ya existen
iniciarModoOscuro();
iniciarColapsoSidebar();
iniciarSidebarMovil();

// RF-MAP-03: la instalación lleva el color de su tipo de residuo, o el de varios si acepta más de uno, y VE o CA según su tipo; destacada, resalta
// sobre el mapa (en el mapa global van todas sin destacar)
function generarMarcaInstalacion(i, destacada = true) {
  const color = i.tiposResiduo.length === 1 ? COLOR_RESIDUO[i.tiposResiduo[0]] : COLOR_VARIOS;
  const sigla = i.tipo === 'Vertedero' ? 'VE' : 'CA';
  return `<span class="mapa-marca mapa-marca-instalacion${destacada ? ' mapa-marca-destacada' : ''}" style="background:${color}">${sigla}</span>`;
}

// RF-MAP-04: recorrido de una ruta trazado por las calles con el servicio público de OSRM, que acepta hasta 25 puntos por pedido
const URL_OSRM = 'https://router.project-osrm.org/route/v1/driving/';
const MAX_PUNTOS_OSRM = 25;
// los trazados ya pedidos a OSRM se guardan por clave para no volver a pedirlos
const trazados = new Map();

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

// pide a OSRM el camino por calles en tramos; si falla, el recorrido se dibuja en línea recta. cortes tiene la posición de cada punto en la línea,
// para partir el recorrido en una parada
async function trazarRecorrido(puntos) {
  const clave = puntos.map((p) => p.join(',')).join(';');
  if (trazados.has(clave)) return trazados.get(clave);

  let resultado;
  try {
    const linea = [];
    const cortes = [0];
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
      const lineaTramo = cuerpo.routes[0].geometry.coordinates.map(([lng, lat]) => [lat, lng]);
      // el trazado pasa, en orden, por la ubicación sobre la calle de cada punto (su waypoint); el primero ya es el último del tramo anterior
      let desde = 0;
      for (const { location: [lng, lat] } of cuerpo.waypoints.slice(1)) {
        const posicion = lineaTramo.findIndex((p, j) => j >= desde && calcularDistancia(p, [lat, lng]) < 1);
        if (posicion !== -1) desde = posicion;
        cortes.push(linea.length + desde);
      }
      linea.push(...lineaTramo);
      metros += cuerpo.routes[0].distance;
    }
    resultado = { linea, cortes, metros, porCalles: true };
  } catch {
    resultado = { linea: puntos, cortes: puntos.map((_, i) => i), metros: calcularDistanciaRecta(puntos), porCalles: false };
  }
  trazados.set(clave, resultado);
  return resultado;
}

const formatearDistanciaRecorrido = ({ metros, porCalles }) => formatearKm(metros) + (porCalles ? '' : ' (en línea recta: no se pudo consultar el trazado por calles)');

// RF-MAP-04: el recorrido de una ruta va en línea llena, con el color de la ruta
const ESTILO_RECORRIDO = { weight: 5, opacity: 0.85, interactive: false };

// RF-MAP-04: las paradas en orden de visita, con el color de la ruta, y la instalación de destino
function agregarParadasRuta(mapa, r, color) {
  r.paradas.forEach((p) =>
    L.circleMarker(obtenerPosicion(p), { radius: 5, color, fillColor: color, fillOpacity: 1, weight: 1 })
      .bindTooltip(`Parada ${p.orden} - contenedor #${p.id}`)
      .addTo(mapa)
  );
  L.marker(obtenerPosicion(r), {
    interactive: false,
    icon: L.divIcon({ className: '', html: generarMarcaInstalacion({ tipo: r.tipoInstalacion, tiposResiduo: r.residuosDestino }), iconSize: [40, 40], iconAnchor: [20, 20] }),
  }).addTo(mapa);
}

// días de la frecuencia; con los siete, "Todos los días"
function formatearFrecuencia(dias) {
  if (!dias) return 'Sin frecuencia';
  return dias.split(', ').length === 7 ? 'Todos los días' : dias;
}

const formatearParadas = (cantidad) => `${cantidad} ${cantidad === 1 ? 'contenedor' : 'contenedores'}`;

// RF-MAP-04: mapa fijo con las paradas y el destino, y el recorrido con la distancia total, que se escribe en idDistancia cuando llega de OSRM
async function mostrarRecorridoRuta(idMapa, idDistancia, r) {
  const puntos = obtenerPuntosRuta(r.paradas, r);
  const color = obtenerColorRuta(r.id);
  let mapa = null;
  if (typeof L === 'undefined') {
    document.getElementById(idMapa).textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
  } else {
    mapa = L.map(idMapa, OPCIONES_MAPA_FIJO);
    agregarMapaBase(mapa);
    agregarParadasRuta(mapa, r, color);
    mapa.fitBounds(L.latLngBounds(puntos), { padding: [24, 24] });
  }

  const trazado = await mostrarCargaMapa(mapa, trazarRecorrido(puntos));
  document.getElementById(idDistancia).textContent = formatearDistanciaRecorrido(trazado);
  if (mapa) L.polyline(trazado.linea, { ...ESTILO_RECORRIDO, color }).addTo(mapa);
}
