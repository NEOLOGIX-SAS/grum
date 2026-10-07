(function () {
  'use strict';

  // RF-MAP-04: recorrido de la ruta con sus contenedores en orden de visita, la distancia total y la instalación de destino
  // servicio público de OSRM para trazar el recorrido por las calles
  const urlOsrm = 'https://router.project-osrm.org/route/v1/driving/';
  const maxPuntosOsrm = 25;

  const centroMvd = [-34.8836, -56.1819];
  const limitesMvd = [
    [-35.0, -56.5],
    [-34.65, -55.95],
  ];
  const colorResiduo = { Orgánico: '#8a5a2b', Reciclable: '#2f6fd6', Mezclado: '#5f6b63' };
  const colorDestino = '#7b3fa0';
  const colorRecorrido = '#2c7a4b';

  let mapa = null;
  let capa = null;
  let version = 0;
  // los trazados ya pedidos a OSRM se guardan por clave para no volver a pedirlos
  const trazados = new Map();

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function mostrarAviso(texto) {
    const aviso = document.getElementById('mapaAviso');
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  function crearIcono(clase, color, texto, tamanio) {
    return L.divIcon({
      className: '',
      html: `<span class="mapa-marca ${clase}" style="background:${color}">${escapeHtml(texto)}</span>`,
      iconSize: [tamanio, tamanio],
      iconAnchor: [tamanio / 2, tamanio / 2],
      popupAnchor: [0, -tamanio / 2],
    });
  }

  const posicionDe = (fila) => [Number(fila.latitud), Number(fila.longitud)];

  // distancia en metros entre dos puntos [lat, lng] sobre la superficie terrestre
  function distancia([lat1, lng1], [lat2, lng2]) {
    const rad = Math.PI / 180;
    const dLat = (lat2 - lat1) * rad;
    const dLng = (lng2 - lng1) * rad;
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLng / 2) ** 2;
    return 2 * 6371000 * Math.asin(Math.sqrt(a));
  }

  const distanciaRecta = (puntos) => puntos.slice(1).reduce((total, p, i) => total + distancia(puntos[i], p), 0);
  const formatoKm = (metros) => `${(metros / 1000).toFixed(2).replace('.', ',')} km`;

  // pide a OSRM el camino por calles en tramos; si falla, el recorrido se dibuja en línea recta
  async function trazarRecorrido(puntos) {
    const clave = puntos.map((p) => p.join(',')).join(';');
    if (trazados.has(clave)) return trazados.get(clave);

    let resultado;
    try {
      const linea = [];
      let metros = 0;
      for (let i = 0; i < puntos.length - 1; i += maxPuntosOsrm - 1) {
        const tramo = puntos.slice(i, i + maxPuntosOsrm);
        const coords = tramo.map(([lat, lng]) => `${lng},${lat}`).join(';');
        const control = new AbortController();
        const timer = setTimeout(() => control.abort(), 8000);
        const res = await fetch(`${urlOsrm}${coords}?overview=full&geometries=geojson`, { signal: control.signal });
        clearTimeout(timer);
        const cuerpo = await res.json();
        if (cuerpo.code !== 'Ok') throw new Error(cuerpo.code);
        linea.push(...cuerpo.routes[0].geometry.coordinates.map(([lng, lat]) => [lat, lng]));
        metros += cuerpo.routes[0].distance;
      }
      resultado = { linea, metros, porCalles: true };
    } catch {
      resultado = { linea: puntos, metros: distanciaRecta(puntos), porCalles: false };
    }
    trazados.set(clave, resultado);
    return resultado;
  }

  function iniciarMapa() {
    mapa = L.map('mapaRuta', {
      center: centroMvd,
      zoom: 12,
      minZoom: 11,
      maxBounds: limitesMvd,
      maxBoundsViscosity: 0.8,
    });
    // OpenStreetMap exige mostrar la atribución de sus datos
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(mapa);
    capa = L.layerGroup().addTo(mapa);
  }

  // la ruta sale de la instalación, visita los contenedores en orden y vuelve a ella
  async function mostrarRuta(ruta) {
    if (typeof L === 'undefined') {
      mostrarAviso('No se pudo cargar el mapa. Revisá la conexión a internet.');
      return;
    }
    const contenedorMapa = document.getElementById('mapaRuta');
    contenedorMapa.hidden = false;
    if (!mapa) iniciarMapa();
    // Leaflet necesita recalcular el tamaño porque el contenedor estaba oculto
    mapa.invalidateSize();
    mostrarAviso('');

    const actual = ++version;
    const destino = posicionDe(ruta);
    const puntos = [destino, ...ruta.contenedores.map(posicionDe), destino];
    document.getElementById('mapaTitulo').textContent = `Recorrido de ${ruta.codigo}`;
    document.getElementById('mapaResumen').textContent = 'Calculando el recorrido…';

    const { linea, metros, porCalles } = await trazarRecorrido(puntos);
    // si mientras tanto se eligió otra ruta, este dibujo se descarta
    if (actual !== version) return;

    capa.clearLayers();
    L.polyline(linea, { color: colorRecorrido, weight: 5, opacity: 0.85 }).addTo(capa);

    L.marker(destino, { icon: crearIcono('mapa-marca--instalacion', colorDestino, 'D', 36), title: ruta.instalacion, zIndexOffset: 1000 })
      .bindPopup(
        `<div class="mapa-info">
           <h3>${escapeHtml(ruta.instalacion)}</h3>
           <p><b>Instalación de destino</b></p>
           <p><b>Estado operativo:</b> ${escapeHtml(ruta.estadoInstalacion)}</p>
           <p class="mapa-info__coords">${escapeHtml(ruta.latitud)}, ${escapeHtml(ruta.longitud)}</p>
         </div>`
      )
      .addTo(capa);

    ruta.contenedores.forEach((c) => {
      L.marker(posicionDe(c), {
        icon: crearIcono('mapa-marca--contenedor', colorResiduo[ruta.tipoResiduo] ?? colorDestino, c.orden, 28),
        title: `Contenedor ${c.id}`,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3>Contenedor #${c.id}</h3>
             <p><b>Parada:</b> ${c.orden} de ${ruta.contenedores.length}</p>
             <p><b>Última recogida:</b> ${c.ultimaRecogida ? escapeHtml(c.ultimaRecogida) : 'Sin registrar'}</p>
             <p class="mapa-info__coords">${escapeHtml(c.latitud)}, ${escapeHtml(c.longitud)}</p>
           </div>`
        )
        .addTo(capa);
    });

    mapa.fitBounds(L.latLngBounds(puntos), { padding: [30, 30] });
    document.getElementById('mapaResumen').textContent =
      `${ruta.contenedores.length} contenedor(es) · Distancia total: ${formatoKm(metros)}${porCalles ? '' : ' (en línea recta)'}` +
      ` · Destino: ${ruta.instalacion} (${ruta.latitud}, ${ruta.longitud})`;
  }

  document.addEventListener('ruta:ver', (e) => mostrarRuta(e.detail));
})();
