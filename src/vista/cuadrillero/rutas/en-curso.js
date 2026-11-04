(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/cuadrillero/api/rutas.php';
  // RF-CON-02: la calle más cercana al contenedor sale del servicio de direcciones de la IDE Uruguay, el mismo con el que el vecino busca esquinas
  const URL_DIRECCIONES = 'https://direcciones.ide.uy/api/v1/geocode/reverse';
  // milisegundos que se espera al servicio; sin él, quedan el ID y el mapa
  const ESPERA_DIRECCIONES = 8000;
  // palabras que van en minúscula en el nombre de una calle, salvo al principio
  const PALABRAS_MINUSCULA = ['de', 'del', 'el', 'la', 'las', 'los', 'y'];
  // zoom máximo al acercarse al contenedor actual, para que se vean las calles de alrededor aunque el siguiente esté muy cerca
  const ZOOM_MAX_PARADA = 17;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('rutaEnCurso');
  const URL_DETALLE = `${API_RUTAS}?accion=detalle&id=${vista.dataset.id}`;

  // la ruta con sus datos al último pedido y cuántas paradas se dejaron atrás (las anteriores a la actual); null hasta mostrarla
  let ruta = null;
  let visitadas = null;
  // el mapa, sus capas (las recogidas y la parada actual, y las líneas del recorrido) y el trazado por calles cuando llega de OSRM
  let mapa = null;
  let capaEstado = null;
  let capaLineas = null;
  let trazado = null;
  // calle de cada contenedor ya consultado, por ID, para no volver a pedirla
  const calles = new Map();

  // el servicio devuelve el nombre en mayúsculas: "AVENIDA 18 DE JULIO" queda "Avenida 18 de Julio"
  const formatearCalle = (nombre) =>
    nombre
      .toLocaleLowerCase('es')
      .replace(/\S+/g, (palabra, posicion) => (posicion > 0 && PALABRAS_MINUSCULA.includes(palabra) ? palabra : palabra[0].toLocaleUpperCase('es') + palabra.slice(1)));

  async function mostrarCalle(p) {
    let calle = 'No se pudo consultar: guiate por el mapa';
    try {
      const respuesta = await fetch(`${URL_DIRECCIONES}?latitud=${p.latitud}&longitud=${p.longitud}&limit=1`, { signal: AbortSignal.timeout(ESPERA_DIRECCIONES) });
      const [direccion] = await respuesta.json();
      calle = formatearCalle(direccion.nomVia);
      calles.set(p.id, calle);
    } catch {
      // queda el aviso, y se vuelve a intentar la próxima vez que se muestre el contenedor
    }
    // mientras se esperaba al servicio pudo haber cambiado el contenedor actual
    const elemento = elegir('calleActual');
    if (elemento?.dataset.id === String(p.id)) {
      elemento.textContent = calle;
      elemento.title = calle;
    }
  }

  function mostrarParadaActual(r, actual) {
    const total = r.paradas.length;
    const recogidas = r.paradas.filter((p) => p.recogida).length;
    if (actual) {
      elegir('tituloActual').textContent = 'Contenedor actual';
      elegir('avanceRuta').textContent = `Parada ${actual.orden} de ${total}`;
      llenarDatos('datosParadaActual', [
        ['Contenedor', `#${actual.id}`],
        ['Calle', `<span class="calle-actual" id="calleActual" data-id="${actual.id}" title="${escaparHtml(calles.get(actual.id) ?? '')}">${escaparHtml(calles.get(actual.id) ?? 'Buscando…')}</span>`],
        ['Recogidos', `${recogidas} de ${total}`],
      ]);
      elegir('accionParada').innerHTML = `<div class="parada-actual-botones">
          <button type="button" class="btn btn-accent btn-recogido" data-contenedor="${actual.id}">Recogido</button>
          <button type="button" class="btn btn-ghost btn-saltear" data-saltear="${actual.id}">Saltear</button>
        </div>`;
      if (!calles.has(actual.id)) mostrarCalle(actual);
      return;
    }

    // RF-RUT-04: después de la última parada, el camión va al destino, donde el operario finaliza la ruta
    const salteados = total - recogidas;
    elegir('tituloActual').textContent = 'Camino al destino';
    elegir('avanceRuta').textContent = 'Llegaste a la última parada';
    llenarDatos('datosParadaActual', [
      ['Destino', `Llevá el camión a ${escaparHtml(r.instalacion)}: el operario finaliza la ruta al recibirlo`],
      ['Sin recoger', salteados ? `${formatearParadas(salteados)} ${salteados === 1 ? 'salteado' : 'salteados'}, se marcan en la tabla de paradas` : 'Ninguno'],
      ['Recogidos', `${recogidas} de ${total}`],
    ]);
    elegir('accionParada').innerHTML = '';
  }

  // RF-INC-02: en la ruta de resolución, la cuadrilla marca la incidencia como resuelta cuando la arregla
  function mostrarIncidencia(r) {
    if (!r.idIncidencia) return;
    elegir('bloqueIncidencia').hidden = false;
    llenarDatos('datosIncidencia', [
      ['ID', `<a href="../incidencias/ver.php?id=${r.idIncidencia}" class="enlace-detalle"><strong>#${r.idIncidencia}</strong></a>`],
      ['Motivo', escaparHtml(r.motivoIncidencia)],
      ['Estado', `<span class="status-chip status-chip-${CHIP_ESTADO_INCIDENCIA[r.estadoIncidencia]}">${r.estadoIncidencia}</span>`],
      ['Descripción', escaparHtml(r.descripcionIncidencia)],
    ]);
    elegir('accionesIncidencia').innerHTML =
      r.estadoIncidencia === 'En curso' ? '<button type="button" class="btn btn-accent" data-accion="resolver">Marcar como resuelta</button>' : '';
  }

  // la vista se acerca al contenedor actual y al punto que le sigue (la próxima parada o el destino); después de la última, a ella y al destino
  function ajustarZoom() {
    if (!mapa) return;
    const puntos = obtenerPuntosRuta(ruta.paradas, ruta);
    const desde = Math.min(visitadas, puntos.length - 2);
    mapa.fitBounds(L.latLngBounds(puntos.slice(desde, desde + 2)), { padding: [48, 48], maxZoom: ZOOM_MAX_PARADA });
  }

  // RF-MAP-04: el recorrido hasta la última parada que se dejó atrás va en línea llena, y el que falta, punteado y más fino
  function mostrarLineas() {
    if (!mapa || !trazado) return;
    capaLineas.clearLayers();
    const color = obtenerColorRuta(ruta.id);
    const corte = trazado.cortes[Math.max(visitadas - 1, 0)];
    if (corte > 0) L.polyline(trazado.linea.slice(0, corte + 1), { ...ESTILO_RECORRIDO, color }).addTo(capaLineas);
    L.polyline(trazado.linea.slice(corte), { ...ESTILO_RECORRIDO, color, weight: 3, dashArray: '6 8' }).addTo(capaLineas);
  }

  // sobre el recorrido, las paradas recogidas van en gris y la actual resalta
  function mostrarEstadoMapa(r, actual) {
    if (!mapa) return;
    capaEstado.clearLayers();
    const gris = obtenerVariableCss('--moss');
    r.paradas
      .filter((p) => p.recogida)
      .forEach((p) =>
        L.circleMarker(obtenerPosicion(p), { radius: 5, color: gris, fillColor: gris, fillOpacity: 1, weight: 1 })
          .bindTooltip(`Parada ${p.orden} - contenedor #${p.id}, recogido a las ${p.recogida}`)
          .addTo(capaEstado)
      );
    if (actual) {
      L.marker(obtenerPosicion(actual), {
        icon: L.divIcon({ className: '', html: '<span class="mapa-marca mapa-marca-actual"></span>', iconSize: [22, 22], iconAnchor: [11, 11] }),
      })
        .bindTooltip(`Parada ${actual.orden} - contenedor #${actual.id}, el actual`)
        .addTo(capaEstado);
    }
    mostrarLineas();
  }

  // CU-09 paso 6: las paradas anteriores a la actual que no se recogieron son las salteadas; si se salteó una sin querer, se marca acá
  function generarEstadoParada(p) {
    if (p.recogida) return `Recogido a las ${p.recogida}`;
    // los chips siguen a los de los estados de las rutas: la actual, como una en curso; la pendiente, como una programada; la salteada, en rojo
    if (p.orden === ruta.paradaActual) return '<span class="status-chip status-chip-revision">Actual</span>';
    if (p.orden > ruta.paradaActual) return '<span class="status-chip status-chip-recibido">Pendiente</span>';
    return `<div class="acciones-tabla estado-parada">
        <span class="status-chip status-chip-baja">Salteado</span>
        <button type="button" class="btn btn-ghost" data-contenedor="${p.id}">Recogido</button>
      </div>`;
  }

  const CELDAS_PARADAS = [(p) => p.orden, (p) => `#${p.id}`, generarEstadoParada];

  function mostrarEstado(r) {
    // la ruta que no salió o que ya finalizó se consulta en su página, donde el coordinador la inicia o libera el camión
    if (r.estado !== 'En curso') {
      location.replace(`ver.php?id=${r.id}`);
      return;
    }
    ruta = r;
    // las paradas van de 1 en 1 desde la primera, así que las anteriores a la actual son tantas como su orden menos uno; pasada la última, no hay actual
    const visitadasAntes = visitadas;
    visitadas = Math.min(r.paradaActual - 1, r.paradas.length);
    const actual = r.paradas[visitadas] ?? null;
    mostrarParadaActual(r, actual);
    mostrarIncidencia(r);
    mostrarEstadoMapa(r, actual);
    // al mostrar la ruta y al pasar a otro contenedor, la vista lo sigue
    if (visitadas !== visitadasAntes) ajustarZoom();
    llenarTabla('tablaParadas', r.paradas, CELDAS_PARADAS, 'La ruta no tiene paradas.');
  }

  async function actualizar() {
    try {
      mostrarEstado(await llamarApi(URL_DETALLE));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  }

  // RF-CON-02: la recogida se guarda con la hora de ahora; el salteo pasa al siguiente sin registrar nada. Si la ruta finalizó mientras tanto,
  // al actualizar se pasa a su página
  async function enviarParada(boton, accion, exito, fallo) {
    const idContenedor = Number(boton.dataset.contenedor ?? boton.dataset.saltear);
    boton.disabled = true;
    try {
      await enviarJson(`${API_RUTAS}?accion=${accion}`, 'POST', { idRuta: ruta.id, idContenedor });
      mostrarAvisoExito(`Contenedor #${idContenedor} ${exito}.`);
    } catch (error) {
      alert(`${fallo}: ${error.message}`);
    }
    boton.disabled = false;
    actualizar();
  }

  // RF-MAP-04: el mapa se mueve y se acerca dentro de Montevideo, con las paradas, el destino y la distancia total
  async function mostrarRecorrido(r) {
    llenarDatos('datosRecorrido', [
      ['Paradas', formatearParadas(r.paradas.length)],
      ['Distancia total', '<span id="distanciaRuta">Calculando…</span>'],
      ['Camión', escaparHtml(r.matricula)],
      ['Destino', escaparHtml(r.instalacion)],
    ]);
    const elemento = elegir('mapaRuta');
    if (typeof L === 'undefined') {
      elemento.textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
    } else {
      const limites = L.latLngBounds(JSON.parse(elemento.dataset.limites));
      mapa = L.map(elemento, { maxBounds: limites.pad(0.1), maxBoundsViscosity: 0.8 });
      agregarMapaBase(mapa);
      capaLineas = L.layerGroup().addTo(mapa);
      agregarParadasRuta(mapa, r, obtenerColorRuta(r.id));
      capaEstado = L.layerGroup().addTo(mapa);
    }

    trazado = await mostrarCargaMapa(mapa, trazarRecorrido(obtenerPuntosRuta(r.paradas, r)));
    elegir('distanciaRuta').textContent = formatearDistanciaRecorrido(trazado);
    mostrarLineas();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    vista.addEventListener('click', async (evento) => {
      const boton = evento.target.closest('button[data-contenedor], button[data-saltear], button[data-accion="resolver"]');
      if (!boton) return;
      if (boton.dataset.contenedor) enviarParada(boton, 'recogida', 'recogido', 'No se pudo registrar la recogida');
      else if (boton.dataset.saltear) enviarParada(boton, 'saltear', 'salteado', 'No se pudo saltear el contenedor');
      else if (await resolverIncidencia(ruta.idIncidencia)) actualizar();
    });
    elegir('btnAjustarZoom').addEventListener('click', ajustarZoom);

    try {
      const r = await llamarApi(URL_DETALLE);
      if (r.estado === 'En curso') mostrarRecorrido(r);
      mostrarEstado(r);
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
