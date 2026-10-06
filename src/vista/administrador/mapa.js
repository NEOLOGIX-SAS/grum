(function () {
  'use strict';

  // Mapa de Montevideo (RF-MAP-01 a RF-MAP-04) con Leaflet y OpenStreetMap
  const apiContenedores = '../../controlador/scripts/apis/contenedores.php';
  const apiIncidencias = '../../controlador/scripts/apis/incidencias.php';
  const apiInstalaciones = '../../controlador/scripts/apis/instalaciones.php';
  const apiCamiones = '../../controlador/scripts/apis/camiones.php';
  const apiRutas = '../../controlador/scripts/apis/rutas.php';
  const urlLogin = '../inicio/signin.php';
  // servicio público de OSRM para trazar el recorrido por las calles
  const urlOsrm = 'https://router.project-osrm.org/route/v1/driving/';
  const maxPuntosOsrm = 25;

  const centroMvd = [-34.8836, -56.1819];
  const limitesMvd = [
    [-35.0, -56.5],
    [-34.65, -55.95],
  ];

  const colorResiduo = { Orgánico: '#8a5a2b', Reciclable: '#2f6fd6', Mezclado: '#5f6b63' };
  const colorVarios = '#7b3fa0';
  const colorMotivo = {
    Rotura: '#d64545',
    Desborde: '#e08a1e',
    'Basura fuera de lugar': '#c9a400',
    Vandalizado: '#b0359f',
    Otro: '#2c3930',
  };
  const colorBorrador = '#2c3930';

  let mapa = null;
  let capas = null;
  let datos = { contenedores: [], instalaciones: [], camiones: [], rutas: [] };
  let marcasContenedor = new Map();
  let abiertasPorContenedor = new Map();
  const seleccion = new Set();
  let borrador = null;
  let timerBorrador = null;
  let versionRutas = 0;
  // los trazados ya pedidos a OSRM se guardan por clave para no volver a pedirlos
  const trazados = new Map();

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  async function llamarApi(url, opciones) {
    const res = await fetch(url, opciones);
    const cuerpo = await res.json().catch(() => ({}));
    if (res.status === 401) {
      window.location.href = urlLogin;
    }
    if (!res.ok || cuerpo.success === false) {
      throw new Error(cuerpo.message || 'Error de red');
    }
    return cuerpo.data;
  }

  function mostrarAviso(texto) {
    const aviso = document.getElementById('mapaAviso');
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  // cada ruta tiene un color distinto: el tono avanza por el ángulo áureo según su número
  const colorRuta = (id) => `hsl(${Math.round((id * 137.508) % 360)}, 75%, 40%)`;

  function renderLeyenda() {
    const item = (color, texto) =>
      `<span class="mapa-leyenda__item"><span class="mapa-leyenda__color" style="background:${color}"></span>${escapeHtml(texto)}</span>`;
    const residuos = Object.entries(colorResiduo).map(([tipo, color]) => item(color, tipo)).join('');
    const motivos = Object.entries(colorMotivo).map(([motivo, color]) => item(color, motivo)).join('');

    document.getElementById('mapaLeyenda').innerHTML = `
      <div class="mapa-leyenda__grupo"><strong>Tipo de residuo</strong>${residuos}${item(colorVarios, 'Varios (instalaciones)')}</div>
      <div class="mapa-leyenda__grupo"><strong>Incidencias por motivo</strong>${motivos}</div>`;
  }

  // ícono HTML con el texto y el color indicados; el tamaño depende del tipo de marca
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

  const formatoKm = (metros) => `${(metros / 1000).toFixed(2).replace('.', ',')} km`;

  // orden de visita más corto que sale de la instalación (índice 0) y vuelve a ella:
  // primero el vecino más cercano y después se mejora con 2-opt hasta que no haya cambios
  function ordenarRecorrido(puntos) {
    const n = puntos.length;
    const d = puntos.map((p) => puntos.map((q) => distancia(p, q)));

    const orden = [0];
    const pendientes = new Set(puntos.keys());
    pendientes.delete(0);
    while (pendientes.size) {
      const actual = orden[orden.length - 1];
      let cercano = null;
      pendientes.forEach((i) => {
        if (cercano === null || d[actual][i] < d[actual][cercano]) cercano = i;
      });
      orden.push(cercano);
      pendientes.delete(cercano);
    }
    orden.push(0);

    let mejora = true;
    while (mejora) {
      mejora = false;
      for (let i = 1; i < n - 1; i++) {
        for (let j = i + 1; j < n; j++) {
          const antes = d[orden[i - 1]][orden[i]] + d[orden[j]][orden[j + 1]];
          const despues = d[orden[i - 1]][orden[j]] + d[orden[i]][orden[j + 1]];
          if (despues + 1e-6 < antes) {
            orden.splice(i, j - i + 1, ...orden.slice(i, j + 1).reverse());
            mejora = true;
          }
        }
      }
    }
    return orden.slice(1, -1);
  }

  const distanciaRecta = (puntos) => puntos.slice(1).reduce((total, p, i) => total + distancia(puntos[i], p), 0);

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

  // RF-MAP-01: cada contenedor con su ID y un color según el tipo de residuo
  function popupContenedor(c) {
    return `<div class="mapa-info">
       <h3>Contenedor #${c.id}</h3>
       <p><b>Tipo de residuo:</b> ${escapeHtml(c.tipo)}</p>
       <p><b>Estado operativo:</b> ${escapeHtml(c.estado)}</p>
       <p><b>Capacidad total:</b> ${escapeHtml(String(c.capacidad))}</p>
       <p><b>Uso:</b> ${c.esRepuesto ? 'Repuesto' : 'Desplegado'}</p>
       <p><b>Fecha de alta:</b> ${escapeHtml(c.fechaAlta)}</p>
       <p><b>Última recogida:</b> ${c.ultimaRecogida ? escapeHtml(c.ultimaRecogida) : 'Sin recoger'}</p>
       <p><b>Incidencias abiertas:</b> ${abiertasPorContenedor.get(Number(c.id)) ?? 0}</p>
       <p class="mapa-info__coords">${c.latitud}, ${c.longitud}</p>
     </div>`;
  }

  function iconoContenedor(c) {
    const clase = seleccion.has(Number(c.id)) ? 'mapa-marca--contenedor is-seleccionado' : 'mapa-marca--contenedor';
    return crearIcono(clase, colorResiduo[c.tipo] ?? colorVarios, c.id, 28);
  }

  function dibujarContenedores() {
    capas.contenedores.clearLayers();
    marcasContenedor = new Map();
    datos.contenedores.forEach((c) => {
      const marca = L.marker(posicionDe(c), { icon: iconoContenedor(c), title: `Contenedor ${c.id}`, zIndexOffset: 0 }).addTo(
        capas.contenedores
      );
      // en modo selección el clic agrega o quita el contenedor de la ruta; si no, muestra su detalle
      marca.on('click', () => {
        if (elegir('rutaModo').checked) alternarContenedor(c);
        else L.popup({ offset: [0, -14] }).setLatLng(marca.getLatLng()).setContent(popupContenedor(c)).openOn(mapa);
      });
      marcasContenedor.set(Number(c.id), { marca, contenedor: c });
    });
  }

  // RF-MAP-02: incidencias abiertas, ubicadas en su contenedor y con color según el motivo
  function dibujarIncidencias(incidencias) {
    capas.incidencias.clearLayers();
    incidencias.forEach((inc) => {
      L.marker(posicionDe(inc), {
        icon: crearIcono('mapa-marca--incidencia', colorMotivo[inc.motivo] ?? colorMotivo.Otro, '!', 22),
        title: `Incidencia #${inc.id}`,
        zIndexOffset: 2000,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3>Incidencia #${inc.id}</h3>
             <p><b>Motivo:</b> ${escapeHtml(inc.motivo)}</p>
             <p><b>Estado:</b> ${escapeHtml(inc.estado)}</p>
             <p><b>Contenedor:</b> #${inc.idContenedor}</p>
             <p><b>Reportada:</b> ${escapeHtml(inc.fecha)}</p>
             <p class="mapa-info__desc">${escapeHtml(inc.descripcion)}</p>
           </div>`
        )
        .addTo(capas.incidencias);
    });
  }

  // RF-MAP-03: instalaciones con color según su tipo de residuo, o "Varios" si reciben más de uno
  function dibujarInstalaciones(instalaciones) {
    capas.instalaciones.clearLayers();
    instalaciones.forEach((ins) => {
      const residuos = (ins.tiposResiduo || '').split(', ').filter(Boolean);
      const color = residuos.length === 1 ? colorResiduo[residuos[0]] ?? colorVarios : colorVarios;
      const porcentaje = Math.round((Number(ins.capacidadOcupada) / Number(ins.capacidadTotal)) * 100);

      L.marker(posicionDe(ins), {
        icon: crearIcono('mapa-marca--instalacion', color, ins.tipo === 'Vertedero' ? 'V' : 'CA', 36),
        title: ins.nombre,
        zIndexOffset: 1000,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3>${escapeHtml(ins.nombre)}</h3>
             <p><b>ID:</b> ${ins.id} · <b>Tipo:</b> ${escapeHtml(ins.tipo)}</p>
             <p><b>Estado operativo:</b> ${escapeHtml(ins.estado)}</p>
             <p><b>Tipos de residuo:</b> ${escapeHtml(ins.tiposResiduo || '—')}</p>
             <p><b>Ocupación:</b> ${ins.capacidadOcupada} / ${ins.capacidadTotal} (${porcentaje}%)</p>
             <p><b>Tolerancia:</b> ${ins.tolerancia}</p>
             <p><b>Maquinaria:</b> ${ins.maquinaria}</p>
             <p class="mapa-info__coords">${ins.latitud}, ${ins.longitud}</p>
           </div>`
        )
        .addTo(capas.instalaciones);
    });
  }

  const puntosRuta = (ruta) => {
    const inicio = posicionDe(ruta);
    return [inicio, ...ruta.contenedores.map(posicionDe), inicio];
  };

  // RF-MAP-04: cada ruta guardada con su color, sus contenedores en orden de visita y la distancia total
  async function dibujarRutas() {
    const version = ++versionRutas;
    const leyenda = document.getElementById('mapaRutas');
    const recorridos = await Promise.all(datos.rutas.map((r) => trazarRecorrido(puntosRuta(r))));
    // si mientras tanto empezó otro dibujo de las rutas, este se descarta
    if (version !== versionRutas) return;

    capas.rutas.clearLayers();
    if (!datos.rutas.length) {
      leyenda.innerHTML = '';
      return;
    }
    datos.rutas.forEach((ruta, i) => {
      const { linea, metros, porCalles } = recorridos[i];
      const color = colorRuta(ruta.id);
      const orden = ruta.contenedores.map((c) => `#${c.id}`).join(' → ');

      L.polyline(linea, { color, weight: 5, opacity: 0.85 })
        .bindPopup(
          `<div class="mapa-info">
             <h3>${escapeHtml(ruta.codigo)}</h3>
             <p><b>Tipo de residuo:</b> ${escapeHtml(ruta.tipoResiduo)}</p>
             <p><b>Camión:</b> ${escapeHtml(ruta.matricula)}</p>
             <p><b>Instalación:</b> ${escapeHtml(ruta.instalacion)}</p>
             <p><b>Inicio:</b> ${escapeHtml(ruta.fechaInicio)}</p>
             <p><b>Frecuencia:</b> ${escapeHtml(ruta.dias || 'Sin frecuencia')}</p>
             <p><b>Distancia total:</b> ${formatoKm(metros)}${porCalles ? '' : ' (en línea recta)'}</p>
             <p class="mapa-info__desc"><b>Orden de visita:</b> ${orden}</p>
           </div>`
        )
        .addTo(capas.rutas);

      ruta.contenedores.forEach((c) => {
        L.circleMarker(posicionDe(c), { radius: 4, color, fillColor: color, fillOpacity: 1, weight: 1 })
          .bindTooltip(`${ruta.codigo} · parada ${c.orden}`)
          .addTo(capas.rutas);
      });
    });

    leyenda.innerHTML = `<div class="mapa-leyenda__grupo"><strong>Rutas</strong>${datos.rutas
      .map(
        (r, i) =>
          `<span class="mapa-leyenda__item"><span class="mapa-leyenda__linea" style="background:${colorRuta(r.id)}"></span>${escapeHtml(
            r.codigo
          )} (${formatoKm(recorridos[i].metros)})</span>`
      )
      .join('')}</div>`;
  }

  function aplicarFiltroCapas() {
    document.querySelectorAll('#mapaCapas input[type="checkbox"]').forEach((check) => {
      if (check.checked) capas[check.value].addTo(mapa);
      else capas[check.value].remove();
    });
  }

  // formulario de nueva ruta (RF-RUT-01): el recorrido se recalcula con cada cambio de la selección
  const elegir = (id) => document.getElementById(id);

  function llenarSelectsRuta() {
    const tipo = elegir('rutaResiduo').value;
    const instalaciones = datos.instalaciones.filter(
      (i) => i.estado === 'Activa' && (i.tiposResiduo || '').split(', ').includes(tipo)
    );
    const selInstalacion = elegir('rutaInstalacion');
    const previa = selInstalacion.value;
    selInstalacion.innerHTML = instalaciones.length
      ? instalaciones.map((i) => `<option value="${i.id}">${escapeHtml(i.nombre)} (${escapeHtml(i.tipo)})</option>`).join('')
      : '<option value="">No hay instalaciones activas para este residuo</option>';
    if (instalaciones.some((i) => String(i.id) === previa)) selInstalacion.value = previa;

    const camiones = datos.camiones.filter((c) => c.estado !== 'Dado de baja');
    const selCamion = elegir('rutaCamion');
    const camionPrevio = selCamion.value;
    selCamion.innerHTML = camiones.length
      ? camiones.map((c) => `<option value="${c.matricula}">${escapeHtml(c.matricula)} (${escapeHtml(c.estado)})</option>`).join('')
      : '<option value="">No hay camiones registrados</option>';
    if (camiones.some((c) => c.matricula === camionPrevio)) selCamion.value = camionPrevio;
  }

  function refrescarMarca(id) {
    const item = marcasContenedor.get(id);
    if (item) item.marca.setIcon(iconoContenedor(item.contenedor));
  }

  function alternarContenedor(c) {
    const id = Number(c.id);
    if (seleccion.has(id)) {
      seleccion.delete(id);
    } else if (c.tipo !== elegir('rutaResiduo').value) {
      mostrarAviso(`El contenedor #${id} es de residuo ${c.tipo}; la ruta es de ${elegir('rutaResiduo').value}.`);
      return;
    } else {
      seleccion.add(id);
    }
    mostrarAviso('');
    refrescarMarca(id);
    programarBorrador();
  }

  function limpiarSeleccion() {
    const ids = [...seleccion];
    seleccion.clear();
    ids.forEach(refrescarMarca);
    programarBorrador();
  }

  function programarBorrador() {
    clearTimeout(timerBorrador);
    timerBorrador = setTimeout(calcularBorrador, 350);
  }

  // calcula el orden de visita de la selección y lo dibuja punteado hasta que se guarde
  async function calcularBorrador() {
    if (!capas) return;
    const instalacion = datos.instalaciones.find((i) => String(i.id) === elegir('rutaInstalacion').value);
    const resumen = elegir('rutaResumen');
    const cantidad = seleccion.size;
    elegir('rutaSeleccion').textContent = cantidad
      ? `${cantidad} contenedor${cantidad === 1 ? '' : 'es'} seleccionado${cantidad === 1 ? '' : 's'}.`
      : 'Activá el modo selección y hacé clic en los contenedores del mapa para agregarlos o quitarlos de la ruta.';

    if (!instalacion || !cantidad) {
      borrador = null;
      capas.borrador.clearLayers();
      resumen.hidden = true;
      elegir('rutaGuardar').disabled = true;
      return;
    }

    const ids = [...seleccion];
    const puntos = [posicionDe(instalacion), ...ids.map((id) => posicionDe(marcasContenedor.get(id).contenedor))];
    const orden = ordenarRecorrido(puntos).map((i) => ids[i - 1]);
    const inicio = posicionDe(instalacion);
    const recorrido = [inicio, ...orden.map((id) => posicionDe(marcasContenedor.get(id).contenedor)), inicio];
    const claveActual = orden.join(',') + '|' + instalacion.id;
    borrador = { orden, clave: claveActual };

    resumen.hidden = false;
    resumen.textContent = 'Calculando el recorrido…';
    const { linea, metros, porCalles } = await trazarRecorrido(recorrido);
    // si la selección cambió mientras se esperaba a OSRM, este resultado ya no corresponde
    if (!borrador || borrador.clave !== claveActual) return;

    capas.borrador.clearLayers();
    L.polyline(linea, { color: colorBorrador, weight: 4, dashArray: '8 8' }).addTo(capas.borrador);
    resumen.textContent =
      `Recorrido: ${instalacion.nombre} → ${orden.map((id) => `#${id}`).join(' → ')} → ${instalacion.nombre}` +
      ` · Distancia total: ${formatoKm(metros)}${porCalles ? '' : ' (en línea recta, no se pudo consultar el trazado por calles)'}`;
    elegir('rutaGuardar').disabled = false;
  }

  async function guardarRuta(e) {
    e.preventDefault();
    if (!borrador) return;
    const boton = elegir('rutaGuardar');
    boton.disabled = true;
    const datosRuta = {
      idInstalacion: Number(elegir('rutaInstalacion').value),
      tipoResiduo: elegir('rutaResiduo').value,
      matricula: elegir('rutaCamion').value,
      fechaInicio: elegir('rutaInicio').value,
      dias: [...document.querySelectorAll('#rutaDias input:checked')].map((check) => check.value),
      contenedores: borrador.orden,
    };
    try {
      const resultado = await llamarApi(apiRutas, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datosRuta),
      });
      const exito = elegir('rutaExito');
      exito.textContent = `✓ Ruta ${resultado.codigo} guardada.`;
      exito.classList.add('is-visible');
      setTimeout(() => exito.classList.remove('is-visible'), 3200);
      limpiarSeleccion();
      datos.rutas = await llamarApi(apiRutas);
      dibujarRutas();
    } catch (err) {
      boton.disabled = false;
      alert('No se pudo guardar la ruta: ' + err.message);
    }
  }

  function initFormRuta() {
    // por defecto la ruta empieza en la próxima hora en punto
    const inicio = new Date();
    inicio.setHours(inicio.getHours() + 1, 0, 0, 0);
    const local = new Date(inicio.getTime() - inicio.getTimezoneOffset() * 60000);
    elegir('rutaInicio').value = local.toISOString().slice(0, 16);

    elegir('rutaResiduo').addEventListener('change', () => {
      limpiarSeleccion();
      llenarSelectsRuta();
    });
    elegir('rutaInstalacion').addEventListener('change', programarBorrador);
    elegir('rutaLimpiar').addEventListener('click', limpiarSeleccion);
    elegir('rutaTodos').addEventListener('click', () => {
      const tipo = elegir('rutaResiduo').value;
      datos.contenedores
        .filter((c) => c.tipo === tipo)
        .forEach((c) => {
          seleccion.add(Number(c.id));
          refrescarMarca(Number(c.id));
        });
      programarBorrador();
    });
    elegir('formRuta').addEventListener('submit', guardarRuta);
  }

  async function cargarCapas() {
    try {
      const [contenedores, incidencias, instalaciones, camiones, rutas] = await Promise.all([
        llamarApi(apiContenedores),
        llamarApi(`${apiIncidencias}?accion=todas`),
        llamarApi(apiInstalaciones),
        llamarApi(apiCamiones),
        llamarApi(apiRutas),
      ]);
      const abiertas = incidencias.filter((i) => i.estado === 'Abierta');
      abiertasPorContenedor = new Map();
      abiertas.forEach((i) => abiertasPorContenedor.set(i.idContenedor, (abiertasPorContenedor.get(i.idContenedor) ?? 0) + 1));
      datos = { contenedores, instalaciones, camiones, rutas };

      // la selección conserva solo los contenedores que siguen existiendo
      [...seleccion].forEach((id) => {
        if (!contenedores.some((c) => Number(c.id) === id)) seleccion.delete(id);
      });
      dibujarContenedores();
      dibujarIncidencias(abiertas);
      dibujarInstalaciones(instalaciones);
      llenarSelectsRuta();
      mostrarAviso('');
      programarBorrador();
      await dibujarRutas();
    } catch (err) {
      mostrarAviso('No se pudieron cargar los datos del mapa: ' + err.message);
    }
  }

  function iniciarMapa() {
    mapa = L.map('mapaAdmin', {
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

    capas = {
      contenedores: L.layerGroup(),
      incidencias: L.layerGroup(),
      instalaciones: L.layerGroup(),
      rutas: L.layerGroup(),
      borrador: L.layerGroup().addTo(mapa),
    };
    aplicarFiltroCapas();
    document.getElementById('mapaCapas').addEventListener('change', aplicarFiltroCapas);
  }

  // el mapa se crea la primera vez que se abre la vista y los datos se recargan en cada apertura
  function abrirVistaMapa() {
    if (typeof L === 'undefined') {
      mostrarAviso('No se pudo cargar el mapa. Revisá la conexión a internet.');
      return;
    }
    if (!mapa) iniciarMapa();
    // Leaflet necesita recalcular el tamaño porque el contenedor estaba oculto
    requestAnimationFrame(() => mapa.invalidateSize());
    cargarCapas();
  }

  document.addEventListener('DOMContentLoaded', () => {
    renderLeyenda();
    initFormRuta();
    document.querySelector('.dash__nav-item[data-view="mapa"]').addEventListener('click', abrirVistaMapa);
  });
})();
