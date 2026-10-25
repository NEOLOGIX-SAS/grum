(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;
  const API_INCIDENCIAS = `${URL_APIS}incidencias.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const API_RUTAS = `${URL_APIS}rutas.php`;

  const CENTRO_MVD = [-34.8836, -56.1819];
  const LIMITES_MVD = [
    [-35.0, -56.5],
    [-34.65, -55.95],
  ];

  const COLOR_MOTIVO = {
    Rotura: '#d64545',
    Desborde: '#e08a1e',
    'Basura fuera de lugar': '#c9a400',
    Vandalizado: '#b0359f',
    Otro: '#2c3930',
  };

  let mapa = null;
  let capas = null;
  let datos = { contenedores: [], instalaciones: [], rutas: [] };
  let marcasContenedor = new Map();
  let marcasInstalacion = new Map();
  let lineasRuta = new Map();
  let abiertasPorContenedor = new Map();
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
      <div class="mapa-leyenda-grupo"><strong>Incidencias por motivo</strong>${motivos}</div>`;
  }

  // ícono HTML con el texto y el color indicados; el tamaño depende del tipo de marca
  function crearIcono(clase, color, texto, tamanio) {
    return L.divIcon({
      className: '',
      html: `<span class="mapa-marca ${clase}" style="background:${color}">${escaparHtml(texto)}</span>`,
      iconSize: [tamanio, tamanio],
      iconAnchor: [tamanio / 2, tamanio / 2],
      popupAnchor: [0, -tamanio / 2],
    });
  }

  // RF-MAP-01: el detalle del contenedor que se toca en el mapa
  function generarPopupContenedor(c) {
    return `<div class="mapa-info">
       <h3>Contenedor #${c.id}</h3>
       <p><b>Tipo de residuo:</b> ${escaparHtml(c.tipo)}</p>
       <p><b>Estado operativo:</b> ${escaparHtml(c.estado)}</p>
       <p><b>Capacidad total:</b> ${escaparHtml(String(c.capacidad))}</p>
       <p><b>Uso:</b> ${c.esRepuesto ? 'Repuesto' : 'Desplegado'}</p>
       <p><b>Fecha de alta:</b> ${escaparHtml(c.fechaAlta)}</p>
       <p><b>Última recogida:</b> ${c.ultimaRecogida ? escaparHtml(c.ultimaRecogida) : 'Sin recoger'}</p>
       <p><b>Incidencias abiertas:</b> ${abiertasPorContenedor.get(Number(c.id)) ?? 0}</p>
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

  // RF-MAP-02: incidencias abiertas, ubicadas en su contenedor y con color según el motivo; desde su título se abre su consulta
  function dibujarIncidencias(incidencias) {
    capas.incidencias.clearLayers();
    incidencias.forEach((inc) => {
      L.marker(obtenerPosicion(inc), {
        icon: crearIcono('mapa-marca-incidencia', COLOR_MOTIVO[inc.motivo] ?? COLOR_MOTIVO.Otro, '!', 22),
        title: `Incidencia #${inc.id}`,
        zIndexOffset: 2000,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3><a href="../incidencias/ver.php?id=${inc.id}" class="enlace-detalle">Incidencia #${inc.id}</a></h3>
             <p><b>Motivo:</b> ${escaparHtml(inc.motivo)}</p>
             <p><b>Estado:</b> ${escaparHtml(inc.estado)}</p>
             <p><b>Contenedor:</b> #${inc.idContenedor}</p>
             <p><b>Reportada:</b> ${escaparHtml(inc.fecha)}</p>
             <p class="mapa-info-desc">${escaparHtml(inc.descripcion)}</p>
           </div>`
        )
        .addTo(capas.incidencias);
    });
  }

  // RF-MAP-03: instalaciones con color según su tipo de residuo, o "Varios" si reciben más de uno
  function dibujarInstalaciones(instalaciones) {
    capas.instalaciones.clearLayers();
    marcasInstalacion = new Map();
    instalaciones.forEach((ins) => {
      const residuos = (ins.tiposResiduo || '').split(', ').filter(Boolean);
      const color = residuos.length === 1 ? COLOR_RESIDUO[residuos[0]] ?? COLOR_VARIOS : COLOR_VARIOS;
      const porcentaje = Math.round((Number(ins.capacidadOcupada) / Number(ins.capacidadTotal)) * 100);

      const marca = L.marker(obtenerPosicion(ins), {
        icon: crearIcono('mapa-marca-instalacion', color, ins.tipo === 'Vertedero' ? 'V' : 'CA', 36),
        title: ins.nombre,
        zIndexOffset: 1000,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3>${escaparHtml(ins.nombre)}</h3>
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

  // RF-MAP-04: cada ruta guardada con su color, sus contenedores en orden de visita y la distancia total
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
             <h3>${escaparHtml(ruta.codigo)}</h3>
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
      abiertasPorContenedor = new Map();
      abiertas.forEach((i) => abiertasPorContenedor.set(i.idContenedor, (abiertasPorContenedor.get(i.idContenedor) ?? 0) + 1));
      datos = { contenedores, instalaciones, rutas };
      dibujarContenedores();
      dibujarIncidencias(abiertas);
      dibujarInstalaciones(instalaciones);
      mostrarAviso('');
      await dibujarRutas();
    } catch (error) {
      mostrarAviso('No se pudieron cargar los datos del mapa: ' + error.message);
    }
  }

  function iniciarMapa() {
    mapa = L.map('mapaAdmin', {
      center: CENTRO_MVD,
      zoom: 12,
      minZoom: 11,
      maxBounds: LIMITES_MVD,
      maxBoundsViscosity: 0.8,
      preferCanvas: true,
    });
    // los contenedores quedan sobre las rutas y debajo de las incidencias e instalaciones
    mapa.createPane('contenedores').style.zIndex = 450;

    // OpenStreetMap exige mostrar la atribución de sus datos
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(mapa);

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
