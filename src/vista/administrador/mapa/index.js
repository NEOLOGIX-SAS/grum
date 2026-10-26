(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;
  const API_INCIDENCIAS = `${URL_APIS}incidencias.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const API_RUTAS = `${URL_APIS}rutas.php`;

  // RF-MAP-02: color de cada motivo de incidencia, el mismo que tiene en la torta de Reportes
  const COLOR_MOTIVO = {
    Rotura: obtenerVariableCss('--grafico-1'),
    Desborde: obtenerVariableCss('--grafico-2'),
    'Basura fuera de lugar': obtenerVariableCss('--grafico-3'),
    Vandalizado: obtenerVariableCss('--grafico-4'),
    Otro: obtenerVariableCss('--grafico-5'),
  };
  // zona urbana en la que arranca el mapa
  const CENTRO_CIUDAD = [-34.8836, -56.1817];
  const ZOOM_CIUDAD = 13;

  let mapa = null;
  let capas = null;
  let datos = { contenedores: [], instalaciones: [], rutas: [] };
  let marcasContenedor = new Map();
  let marcasInstalacion = new Map();
  let lineasRuta = new Map();
  // incidencias abiertas de cada contenedor, de la más nueva a la más vieja
  let incidenciasPorContenedor = new Map();
  let versionRutas = 0;

  function mostrarAviso(texto) {
    const aviso = document.getElementById('mapaAviso');
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  function mostrarLeyenda() {
    const generarElementoLeyenda = (color, texto) =>
      `<span class="mapa-leyenda-item"><span class="mapa-leyenda-color" style="background:${color}"></span>${escaparHtml(texto)}</span>`;
    const residuos = Object.entries(COLOR_RESIDUO).map(([tipo, color]) => generarElementoLeyenda(color, tipo)).join('');
    const motivos = Object.entries(COLOR_MOTIVO).map(([motivo, color]) => generarElementoLeyenda(color, motivo)).join('');

    document.getElementById('mapaLeyenda').innerHTML = `
      <div class="mapa-leyenda-grupo"><strong>Tipo de residuo</strong>${residuos}${generarElementoLeyenda(COLOR_VARIOS, 'Varios (instalaciones)')}</div>
      <div class="mapa-leyenda-grupo"><strong>Incidencias por motivo</strong>${motivos}
        <span class="mapa-leyenda-item">Con número: varias en el mismo contenedor</span></div>`;
  }

  const generarEnlace = (url, texto) => `<a href="${url}" class="enlace-detalle">${texto}</a>`;

  // RF-MAP-01: el detalle del contenedor que se toca en el mapa
  function generarPopupContenedor(c) {
    return `<div class="mapa-info">
       <h3>${generarEnlace(`../contenedores/ver.php?id=${c.id}`, `Contenedor #${c.id}`)}</h3>
       <p><b>Tipo de residuo:</b> ${escaparHtml(c.tipo)}</p>
       <p><b>Estado operativo:</b> ${escaparHtml(c.estado)}</p>
       <p><b>Capacidad total:</b> ${Number(c.capacidad).toLocaleString('es-UY')} litros</p>
       <p><b>Uso:</b> ${c.esRepuesto ? 'Repuesto' : 'Desplegado'}</p>
       <p><b>Fecha de alta:</b> ${escaparHtml(c.fechaAlta)}</p>
       <p><b>Última recogida:</b> ${c.ultimaRecogida ? escaparHtml(c.ultimaRecogida) : 'Sin recoger'}</p>
       <p><b>Incidencias abiertas:</b> ${incidenciasPorContenedor.get(Number(c.id))?.length ?? 0}</p>
       <p class="mapa-info-coords">${c.latitud}, ${c.longitud}</p>
     </div>`;
  }

  function mostrarDetalleContenedor(marca, c) {
    L.popup().setLatLng(marca.getLatLng()).setContent(generarPopupContenedor(c)).openOn(mapa);
  }

  // las consultas abren esta página con ?contenedor=ID, ?instalacion=ID o ?ruta=ID: el mapa se centra en ese lugar o recorrido y muestra su detalle
  function mostrarElementoPedido() {
    const parametros = new URLSearchParams(window.location.search);
    const contenedor = marcasContenedor.get(Number(parametros.get('contenedor')));
    const instalacion = marcasInstalacion.get(Number(parametros.get('instalacion')));
    const ruta = lineasRuta.get(Number(parametros.get('ruta')));
    if (contenedor) {
      mapa.setView(contenedor.marca.getLatLng(), 18);
      mostrarDetalleContenedor(contenedor.marca, contenedor.contenedor);
    } else if (instalacion) {
      mapa.setView(instalacion.getLatLng(), 17);
      instalacion.openPopup();
    } else if (ruta) {
      mapa.fitBounds(ruta.getBounds(), { padding: [24, 24] });
      ruta.openPopup();
    } else {
      return;
    }
    document.getElementById('mapaAdmin').scrollIntoView({ block: 'center' });
  }

  function dibujarContenedores() {
    capas.contenedores.clearLayers();
    marcasContenedor = new Map();
    // círculos dibujados en un canvas: miles de marcas HTML trancan el navegador
    datos.contenedores.forEach((c) => {
      const marca = L.circleMarker(obtenerPosicion(c), { pane: 'contenedores', ...ESTILO_CONTENEDOR, fillColor: COLOR_RESIDUO[c.tipo] ?? COLOR_VARIOS })
        .bindTooltip(`Contenedor #${c.id}`)
        .addTo(capas.contenedores);
      marca.on('click', () => mostrarDetalleContenedor(marca, c));
      marcasContenedor.set(Number(c.id), { marca, contenedor: c });
    });
  }

  // con un solo motivo, su color; con varios, una porción de cada color según cuántas incidencias tiene
  function generarFondoIncidencias(lista) {
    const cantidades = new Map();
    lista.forEach((i) => cantidades.set(i.motivo, (cantidades.get(i.motivo) ?? 0) + 1));
    if (cantidades.size === 1) return COLOR_MOTIVO[lista[0].motivo];
    let desde = 0;
    const porciones = [...cantidades].map(([motivo, cantidad]) => {
      const hasta = desde + (cantidad / lista.length) * 360;
      const porcion = `${COLOR_MOTIVO[motivo]} ${desde}deg ${hasta}deg`;
      desde = hasta;
      return porcion;
    });
    return `conic-gradient(${porciones.join(', ')})`;
  }

  // RF-MAP-02: una incidencia muestra su detalle; varias, la lista con el motivo y la fecha de cada una
  function generarPopupIncidencias(lista) {
    const [inc] = lista;
    const contenedor = generarEnlace(`../contenedores/ver.php?id=${inc.idContenedor}`, `#${inc.idContenedor}`);
    if (lista.length === 1) {
      return `<div class="mapa-info">
         <h3>${generarEnlace(`../incidencias/ver.php?id=${inc.id}`, `Incidencia #${inc.id}`)}</h3>
         <p><b>Motivo:</b> ${escaparHtml(inc.motivo)}</p>
         <p><b>Estado:</b> ${escaparHtml(inc.estado)}</p>
         <p><b>Contenedor:</b> ${contenedor}</p>
         <p><b>Reportada:</b> ${escaparHtml(inc.fecha)}</p>
         <p class="mapa-info-desc">${escaparHtml(inc.descripcion)}</p>
       </div>`;
    }
    const filas = lista
      .map(
        (i) => `<li><span class="mapa-leyenda-color" style="background:${COLOR_MOTIVO[i.motivo]}"></span>
          ${generarEnlace(`../incidencias/ver.php?id=${i.id}`, `#${i.id}`)} ${escaparHtml(i.motivo)} · ${escaparHtml(i.fecha)}</li>`
      )
      .join('');
    return `<div class="mapa-info">
       <h3>${lista.length} incidencias abiertas</h3>
       <p><b>Contenedor:</b> ${contenedor}</p>
       <ul class="mapa-info-lista">${filas}</ul>
     </div>`;
  }

  // RF-MAP-02: las incidencias abiertas de un contenedor van en una sola marca, con "!" o cuántas son; el ancla la corre arriba a la derecha,
  // así no tapa el punto del contenedor, que sigue respondiendo al clic
  function dibujarIncidencias() {
    capas.incidencias.clearLayers();
    incidenciasPorContenedor.forEach((lista) => {
      L.marker(obtenerPosicion(lista[0]), {
        icon: L.divIcon({
          className: '',
          html: `<span class="mapa-marca mapa-marca-incidencia" style="background:${generarFondoIncidencias(lista)}">${lista.length === 1 ? '!' : lista.length}</span>`,
          iconSize: [22, 22],
          iconAnchor: [-1, 23],
          popupAnchor: [12, -23],
        }),
        title: lista.length === 1 ? `Incidencia #${lista[0].id}` : `${lista.length} incidencias abiertas`,
        zIndexOffset: 2000,
      })
        .bindPopup(generarPopupIncidencias(lista))
        .addTo(capas.incidencias);
    });
  }

  // RF-MAP-03: instalaciones con color según su tipo de residuo, o "Varios" si reciben más de uno
  function dibujarInstalaciones(instalaciones) {
    capas.instalaciones.clearLayers();
    marcasInstalacion = new Map();
    instalaciones.forEach((ins) => {
      const residuos = (ins.tiposResiduo || '').split(', ').filter(Boolean);
      const porcentaje = Math.floor((Number(ins.capacidadOcupada) / Number(ins.capacidadTotal)) * 100);

      const marca = L.marker(obtenerPosicion(ins), {
        icon: L.divIcon({ className: '', html: generarMarcaInstalacion({ tipo: ins.tipo, tiposResiduo: residuos }, false), iconSize: [36, 36], iconAnchor: [18, 18], popupAnchor: [0, -18] }),
        title: ins.nombre,
        zIndexOffset: 1000,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3>${generarEnlace(`../instalaciones/ver.php?id=${ins.id}`, escaparHtml(ins.nombre))}</h3>
             <p><b>ID:</b> ${ins.id} · <b>Tipo:</b> ${escaparHtml(ins.tipo)}</p>
             <p><b>Estado operativo:</b> ${escaparHtml(ins.estado)}</p>
             <p><b>Tipos de residuo:</b> ${escaparHtml(ins.tiposResiduo || '—')}</p>
             <p><b>Ocupación:</b> ${ins.capacidadOcupada} / ${ins.capacidadTotal} (${porcentaje}%)</p>
             <p><b>Tolerancia:</b> ${ins.tolerancia}</p>
             <p><b>Maquinaria:</b> ${ins.maquinaria}</p>
             <p class="mapa-info-coords">${ins.latitud}, ${ins.longitud}</p>
           </div>`
        )
        .addTo(capas.instalaciones);
      marcasInstalacion.set(Number(ins.id), marca);
    });
  }

  // RF-MAP-04: cada ruta programada o en curso con su color, sus contenedores en orden de visita y la distancia total
  async function dibujarRutas() {
    const version = ++versionRutas;
    const leyenda = document.getElementById('mapaRutas');
    const recorridos = await Promise.all(datos.rutas.map((r) => trazarRecorrido(obtenerPuntosRuta(r.contenedores, r))));
    // si mientras tanto empezó otro dibujo de las rutas, este se descarta
    if (version !== versionRutas) return;

    capas.rutas.clearLayers();
    lineasRuta = new Map();
    if (!datos.rutas.length) {
      leyenda.innerHTML = '';
      return;
    }
    datos.rutas.forEach((ruta, i) => {
      const { linea, metros, porCalles } = recorridos[i];
      const color = obtenerColorRuta(ruta.id);
      const orden = ruta.contenedores.map((c) => `#${c.id}`).join(' → ');

      const lineaRuta = L.polyline(linea, { color, weight: 5, opacity: 0.85 })
        .bindPopup(
          `<div class="mapa-info">
             <h3>${generarEnlace(`../rutas/ver.php?id=${ruta.id}`, escaparHtml(ruta.codigo))}</h3>
             <p><b>Estado:</b> ${ruta.iniciada ? 'En curso' : 'Programada'}</p>
             <p><b>Tipo de residuo:</b> ${escaparHtml(ruta.tipoResiduo)}</p>
             <p><b>Camión:</b> ${escaparHtml(ruta.matricula)}</p>
             <p><b>Instalación:</b> ${escaparHtml(ruta.instalacion)}</p>
             <p><b>Inicio:</b> ${escaparHtml(ruta.fechaInicio)}</p>
             <p><b>Frecuencia:</b> ${escaparHtml(ruta.dias || 'Sin frecuencia')}</p>
             <p><b>Distancia total:</b> ${formatearKm(metros)}${porCalles ? '' : ' (en línea recta)'}</p>
             <p class="mapa-info-desc"><b>Orden de visita:</b> ${orden}</p>
           </div>`
        )
        .addTo(capas.rutas);
      lineasRuta.set(ruta.id, lineaRuta);

      ruta.contenedores.forEach((c) => {
        L.circleMarker(obtenerPosicion(c), { radius: 4, color, fillColor: color, fillOpacity: 1, weight: 1 })
          .bindTooltip(`${ruta.codigo} · parada ${c.orden}`)
          .addTo(capas.rutas);
      });
    });

    leyenda.innerHTML = `<div class="mapa-leyenda-grupo"><strong>Rutas</strong>${datos.rutas
      .map(
        (r, i) =>
          `<span class="mapa-leyenda-item"><span class="mapa-leyenda-linea" style="background:${obtenerColorRuta(r.id)}"></span>${escaparHtml(
            r.codigo
          )} (${formatearKm(recorridos[i].metros)})</span>`
      )
      .join('')}</div>`;
  }

  function aplicarFiltroCapas() {
    document.querySelectorAll('#mapaCapas input[type="checkbox"]').forEach((casilla) => {
      if (casilla.checked) capas[casilla.value].addTo(mapa);
      else capas[casilla.value].remove();
    });
  }

  async function cargarCapas() {
    try {
      const [contenedores, abiertas, instalaciones, rutas] = await Promise.all([
        llamarApi(API_CONTENEDORES),
        llamarApi(`${API_INCIDENCIAS}?accion=abiertas`),
        llamarApi(API_INSTALACIONES),
        llamarApi(API_RUTAS),
      ]);
      incidenciasPorContenedor = new Map();
      abiertas.forEach((i) => {
        if (!incidenciasPorContenedor.has(i.idContenedor)) incidenciasPorContenedor.set(i.idContenedor, []);
        incidenciasPorContenedor.get(i.idContenedor).push(i);
      });
      datos = { contenedores, instalaciones, rutas };
      dibujarContenedores();
      dibujarIncidencias();
      dibujarInstalaciones(instalaciones);
      mostrarAviso('');
      await dibujarRutas();
    } catch (error) {
      mostrarAviso('No se pudieron cargar los datos del mapa: ' + error.message);
    }
  }

  // el mapa arranca en la ciudad, no se aleja más que Montevideo entero ni se sale de sus límites (los mismos que valida el servidor)
  function iniciarMapa() {
    const elemento = document.getElementById('mapaAdmin');
    const limites = L.latLngBounds(JSON.parse(elemento.dataset.limites));
    mapa = L.map(elemento, { maxBounds: limites.pad(0.1), maxBoundsViscosity: 0.8, preferCanvas: true }).setView(CENTRO_CIUDAD, ZOOM_CIUDAD);
    mapa.setMinZoom(mapa.getBoundsZoom(limites));
    // los contenedores quedan sobre las rutas y debajo de las incidencias e instalaciones
    mapa.createPane('contenedores').style.zIndex = 450;
    agregarMapaBase(mapa);

    capas = {
      contenedores: L.layerGroup(),
      incidencias: L.layerGroup(),
      instalaciones: L.layerGroup(),
      rutas: L.layerGroup(),
    };
    aplicarFiltroCapas();
    document.getElementById('mapaCapas').addEventListener('change', aplicarFiltroCapas);
  }

  document.addEventListener('DOMContentLoaded', () => {
    mostrarLeyenda();
    if (typeof L === 'undefined') {
      mostrarAviso('No se pudo cargar el mapa. Revisá la conexión a internet.');
      return;
    }
    iniciarMapa();
    // el indicador de carga queda hasta que llegan los datos y se trazan las rutas
    mostrarCargaMapa(mapa, cargarCapas()).then(mostrarElementoPedido);
  });
})();
