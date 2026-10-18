(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;
  const API_INCIDENCIAS = `${URL_APIS}incidencias.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const API_CAMIONES = `${URL_APIS}camiones.php`;
  const API_RUTAS = `${URL_APIS}rutas.php`;
  // servicio público de OSRM para trazar el recorrido por las calles
  const URL_OSRM = 'https://router.project-osrm.org/route/v1/driving/';
  const MAX_PUNTOS_OSRM = 25;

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
  const COLOR_BORRADOR = '#2c3930';

  let mapa = null;
  let capas = null;
  let datos = { contenedores: [], instalaciones: [], camiones: [], rutas: [] };
  let marcasContenedor = new Map();
  let marcasInstalacion = new Map();
  let abiertasPorContenedor = new Map();
  const seleccion = new Set();
  let borrador = null;
  let temporizadorBorrador = null;
  let versionRutas = 0;
  // los trazados ya pedidos a OSRM se guardan por clave para no volver a pedirlos
  const trazados = new Map();

  function mostrarAviso(texto) {
    const aviso = document.getElementById('mapaAviso');
    aviso.textContent = texto;
    aviso.hidden = !texto;
  }

  // cada ruta tiene un color distinto: el tono avanza por el ángulo áureo según su número
  const obtenerColorRuta = (id) => `hsl(${Math.round((id * 137.508) % 360)}, 75%, 40%)`;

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

  const obtenerPosicion = (fila) => [Number(fila.latitud), Number(fila.longitud)];

  // distancia en metros entre dos puntos [lat, lng] sobre la superficie terrestre
  function calcularDistancia([lat1, lng1], [lat2, lng2]) {
    const rad = Math.PI / 180;
    const dLat = (lat2 - lat1) * rad;
    const dLng = (lng2 - lng1) * rad;
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLng / 2) ** 2;
    return 2 * 6371000 * Math.asin(Math.sqrt(a));
  }

  const formatearKm = (metros) => `${(metros / 1000).toFixed(2).replace('.', ',')} km`;

  // orden de visita más corto desde la instalación (índice 0) y de vuelta: vecino más cercano y después mejora 2-opt
  function ordenarRecorrido(puntos) {
    const n = puntos.length;
    const d = puntos.map((p) => puntos.map((q) => calcularDistancia(p, q)));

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

  const calcularDistanciaRecta = (puntos) => puntos.slice(1).reduce((total, p, i) => total + calcularDistancia(puntos[i], p), 0);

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

  // RF-MAP-01: cada contenedor con su ID y un color según el tipo de residuo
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
    L.popup({ offset: [0, -14] }).setLatLng(marca.getLatLng()).setContent(generarPopupContenedor(c)).openOn(mapa);
  }

  // las consultas abren esta página con ?contenedor=ID o ?instalacion=ID: el mapa se centra en ese lugar y muestra su detalle
  function mostrarElementoPedido() {
    const parametros = new URLSearchParams(window.location.search);
    const contenedor = marcasContenedor.get(Number(parametros.get('contenedor')));
    const instalacion = marcasInstalacion.get(Number(parametros.get('instalacion')));
    if (contenedor) {
      mapa.setView(contenedor.marca.getLatLng(), 18);
      mostrarDetalleContenedor(contenedor.marca, contenedor.contenedor);
    } else if (instalacion) {
      mapa.setView(instalacion.getLatLng(), 17);
      instalacion.openPopup();
    } else {
      return;
    }
    document.getElementById('mapaAdmin').scrollIntoView({ block: 'center' });
  }

  function crearIconoContenedor(c) {
    const clase = seleccion.has(Number(c.id)) ? 'mapa-marca-contenedor is-seleccionado' : 'mapa-marca-contenedor';
    return crearIcono(clase, COLOR_RESIDUO[c.tipo] ?? COLOR_VARIOS, c.id, 28);
  }

  function dibujarContenedores() {
    capas.contenedores.clearLayers();
    marcasContenedor = new Map();
    datos.contenedores.forEach((c) => {
      const marca = L.marker(obtenerPosicion(c), { icon: crearIconoContenedor(c), title: `Contenedor ${c.id}`, zIndexOffset: 0 }).addTo(
        capas.contenedores
      );
      // en modo selección el clic agrega o quita el contenedor de la ruta; si no, muestra su detalle
      marca.on('click', () => {
        if (elegir('rutaModo').checked) alternarContenedor(c);
        else mostrarDetalleContenedor(marca, c);
      });
      marcasContenedor.set(Number(c.id), { marca, contenedor: c });
    });
  }

  // RF-MAP-02: incidencias abiertas, ubicadas en su contenedor y con color según el motivo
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
             <h3>Incidencia #${inc.id}</h3>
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

  const obtenerPuntosRuta = (ruta) => {
    const inicio = obtenerPosicion(ruta);
    return [inicio, ...ruta.contenedores.map(obtenerPosicion), inicio];
  };

  // RF-MAP-04: cada ruta guardada con su color, sus contenedores en orden de visita y la distancia total
  async function dibujarRutas() {
    const version = ++versionRutas;
    const leyenda = document.getElementById('mapaRutas');
    const recorridos = await Promise.all(datos.rutas.map((r) => trazarRecorrido(obtenerPuntosRuta(r))));
    // si mientras tanto empezó otro dibujo de las rutas, este se descarta
    if (version !== versionRutas) return;

    capas.rutas.clearLayers();
    if (!datos.rutas.length) {
      leyenda.innerHTML = '';
      return;
    }
    datos.rutas.forEach((ruta, i) => {
      const { linea, metros, porCalles } = recorridos[i];
      const color = obtenerColorRuta(ruta.id);
      const orden = ruta.contenedores.map((c) => `#${c.id}`).join(' → ');

      L.polyline(linea, { color, weight: 5, opacity: 0.85 })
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

  // formulario de nueva ruta (RF-RUT-01): el recorrido se recalcula con cada cambio de la selección
  const elegir = (id) => document.getElementById(id);

  function llenarSelectsRuta() {
    const tipo = elegir('rutaResiduo').value;
    const instalaciones = datos.instalaciones.filter(
      (i) => i.estado === 'Activa' && (i.tiposResiduo || '').split(', ').includes(tipo)
    );
    const selectInstalacion = elegir('rutaInstalacion');
    const previa = selectInstalacion.value;
    selectInstalacion.innerHTML = instalaciones.length
      ? instalaciones.map((i) => `<option value="${i.id}">${escaparHtml(i.nombre)} (${escaparHtml(i.tipo)})</option>`).join('')
      : '<option value="">No hay instalaciones activas para este residuo</option>';
    if (instalaciones.some((i) => String(i.id) === previa)) selectInstalacion.value = previa;

    const camiones = datos.camiones.filter((c) => c.estado !== 'Dado de baja');
    const selectCamion = elegir('rutaCamion');
    const camionPrevio = selectCamion.value;
    selectCamion.innerHTML = camiones.length
      ? camiones.map((c) => `<option value="${c.matricula}">${escaparHtml(c.matricula)} (${escaparHtml(c.estado)})</option>`).join('')
      : '<option value="">No hay camiones registrados</option>';
    if (camiones.some((c) => c.matricula === camionPrevio)) selectCamion.value = camionPrevio;
  }

  function refrescarMarca(id) {
    const marcaContenedor = marcasContenedor.get(id);
    if (marcaContenedor) marcaContenedor.marca.setIcon(crearIconoContenedor(marcaContenedor.contenedor));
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
    clearTimeout(temporizadorBorrador);
    temporizadorBorrador = setTimeout(calcularBorrador, 350);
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
    const puntos = [obtenerPosicion(instalacion), ...ids.map((id) => obtenerPosicion(marcasContenedor.get(id).contenedor))];
    const orden = ordenarRecorrido(puntos).map((i) => ids[i - 1]);
    const inicio = obtenerPosicion(instalacion);
    const recorrido = [inicio, ...orden.map((id) => obtenerPosicion(marcasContenedor.get(id).contenedor)), inicio];
    const claveActual = orden.join(',') + '|' + instalacion.id;
    borrador = { orden, clave: claveActual };

    resumen.hidden = false;
    resumen.textContent = 'Calculando el recorrido…';
    const { linea, metros, porCalles } = await trazarRecorrido(recorrido);
    // si la selección cambió mientras se esperaba a OSRM, este resultado ya no corresponde
    if (!borrador || borrador.clave !== claveActual) return;

    capas.borrador.clearLayers();
    L.polyline(linea, { color: COLOR_BORRADOR, weight: 4, dashArray: '8 8' }).addTo(capas.borrador);
    resumen.textContent =
      `Recorrido: ${instalacion.nombre} → ${orden.map((id) => `#${id}`).join(' → ')} → ${instalacion.nombre}` +
      ` · Distancia total: ${formatearKm(metros)}${porCalles ? '' : ' (en línea recta, no se pudo consultar el trazado por calles)'}`;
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
      dias: [...document.querySelectorAll('#rutaDias input:checked')].map((casilla) => casilla.value),
      contenedores: borrador.orden,
    };
    try {
      const resultado = await llamarApi(API_RUTAS, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datosRuta),
      });
      const exito = elegir('rutaExito');
      exito.textContent = `✓ Ruta ${resultado.codigo} guardada.`;
      exito.classList.add('is-visible');
      setTimeout(() => exito.classList.remove('is-visible'), 3200);
      limpiarSeleccion();
      datos.rutas = await llamarApi(API_RUTAS);
      dibujarRutas();
    } catch (error) {
      boton.disabled = false;
      alert('No se pudo guardar la ruta: ' + error.message);
    }
  }

  function iniciarFormRuta() {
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
        llamarApi(API_CONTENEDORES),
        llamarApi(`${API_INCIDENCIAS}?accion=todas`),
        llamarApi(API_INSTALACIONES),
        llamarApi(API_CAMIONES),
        llamarApi(API_RUTAS),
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

  document.addEventListener('DOMContentLoaded', () => {
    mostrarLeyenda();
    iniciarFormRuta();
    if (typeof L === 'undefined') {
      mostrarAviso('No se pudo cargar el mapa. Revisá la conexión a internet.');
      return;
    }
    iniciarMapa();
    cargarCapas().then(mostrarElementoPedido);
  });
})();
