(function () {
  'use strict';

  const API_RUTAS = `${URL_APIS}rutas.php`;
  const CENTRO_MVD = [-34.8836, -56.1819];
  // el recorrido que se está armando va punteado
  const COLOR_BORRADOR = '#2c3930';

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formRuta');
  const idRuta = Number(form.dataset.id) || null;
  const limites = {
    minContenedores: Number(form.dataset.minContenedores),
    maxContenedores: Number(form.dataset.maxContenedores),
    maxCuadrilleros: Number(form.dataset.maxCuadrilleros),
  };

  // lo que se puede elegir, según el servidor
  let opciones = { cuadrilleros: [], camiones: [], destinos: [], incidencias: [], contenedores: [] };
  // la ruta que se modifica, tal como está guardada; en el alta queda en null
  let ruta = null;
  // contenedores en orden de visita
  let paradas = [];
  const cuadrilla = new Set();
  let coordinador = null;
  let mapa = null;
  let capas = null;
  const marcasContenedor = new Map();
  let temporizadorRecorrido = null;
  let versionRecorrido = 0;

  const esRecoleccion = () => elegir('rutaTipo').value === 'Recolección';
  const obtenerIncidencia = () => opciones.incidencias.find((i) => String(i.id) === elegir('rutaIncidencia').value) ?? null;
  const obtenerDestino = () => opciones.destinos.find((d) => String(d.id) === elegir('rutaDestino').value) ?? null;
  const tieneParada = (id) => paradas.some((p) => p.id === id);
  const formatearContenedores = (cantidad) => `${cantidad} ${cantidad === 1 ? 'contenedor' : 'contenedores'}`;

  // por defecto la ruta nueva sale en la próxima hora en punto
  function obtenerProximaHora() {
    const inicio = new Date();
    inicio.setHours(inicio.getHours() + 1, 0, 0, 0);
    return new Date(inicio.getTime() - inicio.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
  }

  function bloquear(mensaje) {
    elegir('rutaAviso').textContent = mensaje;
    form.hidden = true;
  }

  // llena un desplegable y conserva el valor previo si sigue estando entre las opciones
  function llenarSelect(select, filas, generarOpcion, mensajeVacio, valorPrevio) {
    select.innerHTML = filas.length ? filas.map(generarOpcion).join('') : `<option value="">${mensajeVacio}</option>`;
    if ([...select.options].some((opcion) => opcion.value === String(valorPrevio))) select.value = String(valorPrevio);
  }

  // CU-08 7c: destinos activos que reciben el residuo de la ruta
  function mostrarDestinos(valorPrevio = elegir('rutaDestino').value) {
    const residuo = elegir('rutaResiduo').value;
    const destinos = opciones.destinos.filter((d) => (d.tiposResiduo ?? '').split(', ').includes(residuo));
    llenarSelect(
      elegir('rutaDestino'),
      destinos,
      (d) => `<option value="${d.id}">${escaparHtml(d.nombre)} (${escaparHtml(d.tipo)})</option>`,
      `No hay instalaciones activas que reciban residuo ${residuo}`,
      valorPrevio
    );
    mostrarDestino();
  }

  // CU-08 7d: camiones disponibles sin otra ruta programada o en curso
  function mostrarCamiones(valorPrevio) {
    llenarSelect(
      elegir('rutaCamion'),
      opciones.camiones,
      (c) => `<option value="${c.matricula}">${c.matricula} (${escaparHtml(c.tipoCarga)}, ${escaparHtml(c.estado)})</option>`,
      'No hay camiones disponibles',
      valorPrevio
    );
  }

  // RF-INC-03: incidencias abiertas sin otra ruta; al modificar, solo las del residuo de la ruta (CU-07 5c')
  function mostrarIncidencias(valorPrevio) {
    const incidencias = ruta ? opciones.incidencias.filter((i) => i.tipoResiduo === ruta.tipoResiduo) : opciones.incidencias;
    llenarSelect(
      elegir('rutaIncidencia'),
      incidencias,
      (i) => `<option value="${i.id}">#${i.id} · ${escaparHtml(i.motivo)} · contenedor #${i.idContenedor} (${escaparHtml(i.tipoResiduo)})</option>`,
      'No hay incidencias abiertas sin ruta',
      valorPrevio
    );
  }

  // RF-RUT-03: el coordinador se elige entre los cuadrilleros seleccionados
  const CELDAS_CUADRILLA = [
    (c) => escaparHtml(c.nombre),
    (c) => c.ci,
    (c) =>
      `<input type="radio" name="rutaCoordinador" value="${c.id}" aria-label="Coordinador: ${escaparHtml(c.nombre)}"` +
      `${coordinador === c.id ? ' checked' : ''}${cuadrilla.has(c.id) ? '' : ' disabled'} />`,
    (c) => {
      const elegido = cuadrilla.has(c.id);
      return `<div class="acciones-tabla"><button type="button" class="btn ${elegido ? 'btn-accent' : 'btn-ghost'}" data-cuadrillero="${c.id}" aria-pressed="${elegido}">${elegido ? 'Seleccionado' : 'Seleccionar'}</button></div>`;
    },
  ];

  const mostrarCuadrilla = () => llenarTabla('tablaCuadrilleros', opciones.cuadrilleros, CELDAS_CUADRILLA, 'No hay cuadrilleros disponibles.');

  function alternarCuadrillero(id) {
    if (cuadrilla.has(id)) {
      cuadrilla.delete(id);
      if (coordinador === id) coordinador = null;
    } else if (cuadrilla.size >= limites.maxCuadrilleros) {
      alert(`La cuadrilla puede tener hasta ${limites.maxCuadrilleros} cuadrilleros.`);
      return;
    } else {
      cuadrilla.add(id);
    }
    mostrarCuadrilla();
  }

  function iniciarMapa() {
    if (typeof L === 'undefined') {
      elegir('mapaParadas').textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
      return;
    }
    mapa = L.map('mapaParadas').setView(CENTRO_MVD, 12);
    agregarMapaBase(mapa);
    capas = { recorrido: L.layerGroup().addTo(mapa), contenedores: L.layerGroup().addTo(mapa), destino: L.layerGroup().addTo(mapa) };
  }

  // RF-MAP-01: el contenedor con su ID y el color de su residuo; el que ya es parada queda resaltado
  const crearIconoContenedor = (c) =>
    L.divIcon({
      className: '',
      html: `<span class="mapa-marca mapa-marca-contenedor${tieneParada(c.id) ? ' is-seleccionado' : ''}" style="background:${COLOR_RESIDUO[c.tipo]}">${c.id}</span>`,
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });

  // en la recolección, los contenedores que se pueden elegir y las paradas que ya tiene la ruta; en la resolución, solo el de la incidencia
  function mostrarContenedores() {
    if (!mapa) return;
    capas.contenedores.clearLayers();
    marcasContenedor.clear();
    const residuo = elegir('rutaResiduo').value;
    const candidatos = esRecoleccion()
      ? [...opciones.contenedores.filter((c) => c.tipo === residuo), ...paradas.filter((p) => !opciones.contenedores.some((c) => c.id === p.id))]
      : paradas;
    candidatos.forEach((c) => {
      const marca = L.marker(obtenerPosicion(c), { icon: crearIconoContenedor(c), title: `Contenedor ${c.id}`, interactive: esRecoleccion() });
      marca.on('click', () => alternarParada(c)).addTo(capas.contenedores);
      marcasContenedor.set(c.id, marca);
    });
  }

  function mostrarDestino() {
    if (mapa) {
      capas.destino.clearLayers();
      const destino = obtenerDestino();
      if (destino) {
        const html = generarMarcaInstalacion({ tipo: destino.tipo, tiposResiduo: (destino.tiposResiduo ?? '').split(', ') });
        L.marker(obtenerPosicion(destino), { interactive: false, icon: L.divIcon({ className: '', html, iconSize: [40, 40], iconAnchor: [20, 20] }) }).addTo(
          capas.destino
        );
      }
    }
    actualizarRecorrido();
  }

  function encuadrarMapa() {
    const destino = obtenerDestino();
    const puntos = [...paradas.map(obtenerPosicion), ...(destino ? [obtenerPosicion(destino)] : [])];
    if (mapa && puntos.length) mapa.fitBounds(L.latLngBounds(puntos), { padding: [24, 24], maxZoom: 16 });
  }

  // una parada que dejó de estar funcional en la calle se marca, para quitarla antes de guardar
  const esParadaValida = (p) => !esRecoleccion() || opciones.contenedores.some((c) => c.id === p.id);

  const CELDAS_PARADAS = [
    (p) => p.orden,
    (p) => `#${p.id}${esParadaValida(p) ? '' : ' <span class="status-chip status-chip-baja">No funcional</span>'}`,
    (p) =>
      esRecoleccion()
        ? `<div class="acciones-tabla">${generarBotonAccion('subir', p.id, 'Subir', ' is-edit')}${generarBotonAccion('bajar', p.id, 'Bajar', ' is-edit')}${generarBotonAccion('eliminar', p.id, 'Quitar')}</div>`
        : 'Contenedor de la incidencia',
  ];

  function mostrarParadas() {
    const mensajeVacio = esRecoleccion() ? 'Todavía no hay paradas: elegilas en el mapa.' : 'Elegí la incidencia que resuelve la ruta.';
    llenarTabla('tablaParadas', paradas.map((p, i) => ({ ...p, orden: i + 1 })), CELDAS_PARADAS, mensajeVacio);
    actualizarRecorrido();
  }

  function alternarParada(c) {
    paradas = tieneParada(c.id) ? paradas.filter((p) => p.id !== c.id) : [...paradas, c];
    marcasContenedor.get(c.id)?.setIcon(crearIconoContenedor(c));
    mostrarParadas();
  }

  function moverParada(id, salto) {
    const i = paradas.findIndex((p) => p.id === id);
    const j = i + salto;
    if (j < 0 || j >= paradas.length) return;
    [paradas[i], paradas[j]] = [paradas[j], paradas[i]];
    mostrarParadas();
  }

  // orden de visita más corto que termina en la instalación (índice 0): una vuelta por vecino más cercano y mejora 2-opt,
  // de la que se saca el más largo de los dos tramos que tocan la instalación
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
    const visitas = orden.slice(1, -1);
    return d[0][visitas[0]] >= d[0][visitas[visitas.length - 1]] ? visitas : visitas.reverse();
  }

  function ordenarPorCercania() {
    const destino = obtenerDestino();
    if (!destino) {
      alert('Elegí primero la instalación de destino: el recorrido termina en ella.');
      return;
    }
    if (paradas.length < 2) return;
    paradas = ordenarRecorrido([obtenerPosicion(destino), ...paradas.map(obtenerPosicion)]).map((i) => paradas[i - 1]);
    mostrarParadas();
  }

  // cantidad de paradas y, cuando se conoce, la distancia total hasta el destino
  function mostrarResumen(distancia) {
    const cantidad = formatearContenedores(paradas.length);
    let texto = esRecoleccion() ? `${cantidad} (la ruta lleva entre ${limites.minContenedores} y ${limites.maxContenedores})` : cantidad;
    if (paradas.length && obtenerDestino()) texto += ` · Distancia total hasta el destino: ${distancia}`;
    elegir('rutaResumen').textContent = texto;
  }

  function actualizarRecorrido() {
    mostrarResumen('calculando…');
    clearTimeout(temporizadorRecorrido);
    temporizadorRecorrido = setTimeout(mostrarRecorrido, 350);
  }

  // RF-MAP-04: el recorrido de las paradas al destino, con la distancia total; si algo cambió mientras se esperaba a OSRM, el resultado se descarta
  async function mostrarRecorrido() {
    const version = ++versionRecorrido;
    const destino = obtenerDestino();
    capas?.recorrido.clearLayers();
    if (!destino || !paradas.length) return;
    const { linea, metros, porCalles } = await trazarRecorrido(obtenerPuntosRuta(paradas, destino));
    if (version !== versionRecorrido) return;
    mostrarResumen(formatearKm(metros) + (porCalles ? '' : ' (en línea recta: no se pudo consultar el trazado por calles)'));
    if (capas) L.polyline(linea, { color: COLOR_BORRADOR, weight: 4, dashArray: '8 8', interactive: false }).addTo(capas.recorrido);
  }

  // RF-RUT-01: la recolección elige sus contenedores en el mapa; la resolución, una incidencia, que define el residuo y la única parada
  function mostrarTipo() {
    const recoleccion = esRecoleccion();
    elegir('campoIncidencia').hidden = recoleccion;
    elegir('rutaIncidencia').required = !recoleccion;
    elegir('accionesParadas').hidden = !recoleccion;
    // en el alta, el residuo se elige solo en la recolección; en la modificación queda bloqueado
    if (!ruta) elegir('rutaResiduo').disabled = !recoleccion;
  }

  function elegirIncidencia() {
    const incidencia = obtenerIncidencia();
    paradas = incidencia ? [{ id: incidencia.idContenedor, tipo: incidencia.tipoResiduo, latitud: incidencia.latitud, longitud: incidencia.longitud }] : [];
    if (incidencia) elegir('rutaResiduo').value = incidencia.tipoResiduo;
    mostrarDestinos();
    mostrarContenedores();
    mostrarParadas();
    encuadrarMapa();
  }

  // al cambiar el tipo o el residuo en el alta, las paradas elegidas dejan de servir
  function reiniciarParadas() {
    mostrarTipo();
    if (!esRecoleccion()) {
      elegirIncidencia();
      return;
    }
    paradas = [];
    mostrarDestinos();
    mostrarContenedores();
    mostrarParadas();
  }

  async function cargarOpciones() {
    opciones = await llamarApi(`${API_RUTAS}?accion=opciones${idRuta ? `&id=${idRuta}` : ''}`);
  }

  function prepararAlta() {
    form.reset();
    elegir('rutaInicio').value = obtenerProximaHora();
    cuadrilla.clear();
    coordinador = null;
    mostrarCamiones('');
    mostrarCuadrilla();
    mostrarIncidencias('');
    reiniciarParadas();
  }

  // RF-RUT-02: la ruta que se modifica se carga tal como está guardada
  async function cargarRuta() {
    ruta = await llamarApi(`${API_RUTAS}?accion=detalle&id=${idRuta}`);
    if (ruta.estado !== 'Programada') {
      bloquear(`La ruta ${ruta.codigo} está "${ruta.estado}": solo se modifica una ruta programada, sin iniciar o finalizada pero con frecuencia.`);
      return;
    }
    elegir('rutaTipo').value = ruta.tipo;
    elegir('rutaResiduo').value = ruta.tipoResiduo;
    elegir('rutaInicio').value = ruta.inicioFormulario;
    const dias = ruta.dias ? ruta.dias.split(', ') : [];
    form.querySelectorAll('[name="rutaDia"]').forEach((casilla) => (casilla.checked = dias.includes(casilla.value)));
    cuadrilla.clear();
    ruta.cuadrilla.forEach((c) => cuadrilla.add(c.id));
    coordinador = ruta.cuadrilla.find((c) => c.esCoordinador)?.id ?? null;
    mostrarTipo();
    mostrarCamiones(ruta.matricula);
    mostrarCuadrilla();
    if (!esRecoleccion()) {
      mostrarIncidencias(ruta.idIncidencia);
      // CU-07 5a y 5d': la incidencia se cambia solo antes de la hora de inicio
      elegir('rutaIncidencia').disabled = !ruta.antesDelInicio;
    }
    paradas = ruta.paradas.map((p) => ({ ...p, tipo: ruta.tipoResiduo }));
    mostrarDestinos(ruta.idInstalacion);
    // RF-INS-03: si el destino dejó de estar activo, el desplegable ya no lo tiene y hay que elegir otro
    elegir('rutaNotaDestino').textContent =
      elegir('rutaDestino').value === String(ruta.idInstalacion)
        ? ''
        : `El destino que tenía la ruta (${ruta.instalacion}) está "${ruta.estadoInstalacion}": elegí otra instalación activa.`;
    mostrarContenedores();
    mostrarParadas();
    encuadrarMapa();
  }

  async function guardar(evento) {
    evento.preventDefault();
    const recoleccion = esRecoleccion();
    const datos = {
      tipo: elegir('rutaTipo').value,
      tipoResiduo: elegir('rutaResiduo').value,
      fechaInicio: elegir('rutaInicio').value,
      dias: [...form.querySelectorAll('[name="rutaDia"]:checked')].map((casilla) => casilla.value),
      idInstalacion: Number(elegir('rutaDestino').value),
      matricula: elegir('rutaCamion').value,
      cuadrilla: [...cuadrilla],
      coordinador,
      contenedores: recoleccion ? paradas.map((p) => p.id) : [],
      idIncidencia: recoleccion ? null : Number(elegir('rutaIncidencia').value),
    };
    try {
      if (idRuta) {
        const resultado = await enviarJson(`${API_RUTAS}?accion=modificar`, 'POST', { ...datos, idRuta });
        mostrarAvisoExito(`Ruta ${resultado.codigo} modificada.`);
        await cargarOpciones();
        await cargarRuta();
        return;
      }
      const resultado = await enviarJson(API_RUTAS, 'POST', datos);
      mostrarAvisoExito(`Ruta ${resultado.codigo} creada.`);
      // el camión y la cuadrilla elegidos ya no están disponibles para otra ruta
      await cargarOpciones();
      prepararAlta();
    } catch (error) {
      alert(`No se pudo ${idRuta ? 'modificar' : 'dar de alta'} la ruta: ${error.message}`);
    }
  }

  function iniciarFormulario() {
    elegir('rutaTipo').addEventListener('change', reiniciarParadas);
    elegir('rutaResiduo').addEventListener('change', reiniciarParadas);
    elegir('rutaIncidencia').addEventListener('change', elegirIncidencia);
    elegir('rutaDestino').addEventListener('change', mostrarDestino);
    elegir('btnOrdenar').addEventListener('click', ordenarPorCercania);
    elegir('btnAgregarTodos').addEventListener('click', () => {
      const residuo = elegir('rutaResiduo').value;
      paradas = [...paradas, ...opciones.contenedores.filter((c) => c.tipo === residuo && !tieneParada(c.id))];
      mostrarContenedores();
      mostrarParadas();
    });
    elegir('btnQuitarTodas').addEventListener('click', () => {
      paradas = [];
      mostrarContenedores();
      mostrarParadas();
    });

    elegir('tablaCuadrilleros').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-cuadrillero]');
      if (boton) alternarCuadrillero(Number(boton.dataset.cuadrillero));
    });
    elegir('tablaCuadrilleros').addEventListener('change', (evento) => {
      if (evento.target.name === 'rutaCoordinador') coordinador = Number(evento.target.value);
    });

    elegir('tablaParadas').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-accion]');
      if (!boton) return;
      const id = Number(boton.dataset.id);
      if (boton.dataset.accion === 'subir') moverParada(id, -1);
      if (boton.dataset.accion === 'bajar') moverParada(id, 1);
      if (boton.dataset.accion === 'eliminar') alternarParada(paradas.find((p) => p.id === id));
    });

    form.addEventListener('submit', guardar);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    iniciarMapa();
    iniciarFormulario();
    try {
      await cargarOpciones();
      if (idRuta) await cargarRuta();
      else prepararAlta();
    } catch (error) {
      bloquear(error.message);
    }
  });
})();
