'use strict';

// partes del formulario de una ruta que comparten el alta (nuevo.js) y la modificación (modificar.js): el destino y el camión, la cuadrilla,
// las paradas en el mapa con su orden de visita y la incidencia de una ruta de resolución; con el ID de una ruta, también se puede elegir lo que ya tiene
function iniciarFormularioRuta(idRuta) {
  const API_RUTAS = `${URL_APIS}rutas.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const CENTRO_MVD = [-34.8836, -56.1819];
  // el recorrido que se está armando va punteado
  const COLOR_BORRADOR = '#2c3930';
  // los contenedores que ya son paradas y los que ya están en otra ruta (variables de global.css)
  const COLOR_PARADA = obtenerVariableCss('--contenedor-parada');
  const COLOR_OTRA_RUTA = obtenerVariableCss('--contenedor-otra-ruta');
  const MENSAJE_SIN_DESTINOS = 'No se encontraron instalaciones.';
  const MENSAJE_SIN_CAMIONES = 'No se encontraron camiones.';
  const MENSAJE_SIN_CUADRILLEROS = 'No se encontraron cuadrilleros disponibles.';
  const MENSAJE_SIN_INCIDENCIAS = 'No se encontraron incidencias abiertas sin ruta.';

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formRuta');
  const limites = {
    minContenedores: Number(form.dataset.minContenedores),
    maxContenedores: Number(form.dataset.maxContenedores),
    maxCuadrilleros: Number(form.dataset.maxCuadrilleros),
  };
  const parametroRuta = idRuta ? `&id=${idRuta}` : '';

  // contenedores del residuo de la ruta que se pueden elegir como paradas, según el servidor
  let opciones = { contenedores: [] };
  // instalación de destino y camión elegidos en sus tablas
  let destino = null;
  let camion = null;
  // contenedores en orden de visita
  let paradas = [];
  // cuadrilleros elegidos con sus datos, por ID: siguen elegidos aunque una búsqueda los saque de la tabla
  const cuadrilla = new Map();
  let coordinador = null;
  // incidencia que resuelve una ruta de resolución; bloqueada, ya no se puede cambiar
  let incidencia = null;
  let incidenciaBloqueada = false;
  let mapa = null;
  let capas = null;
  const marcasContenedor = new Map();
  let temporizadorRecorrido = null;
  let versionRecorrido = 0;

  const esRecoleccion = () => elegir('rutaTipo').value === 'Recolección';
  const tieneParada = (id) => paradas.some((p) => p.id === id);
  const formatearContenedores = (cantidad) => `${cantidad} ${cantidad === 1 ? 'contenedor' : 'contenedores'}`;
  const generarChip = (clase, texto) => `<span class="status-chip status-chip-${clase}">${escaparHtml(texto)}</span>`;

  // botón de las tablas del formulario: verde y presionado si es el elegido; si no se puede elegir, deshabilitado y con el motivo al pasar el mouse
  function generarBotonSeleccionar(atributo, valor, elegido, motivo = null, textoElegido = 'Seleccionado') {
    const deshabilitado = motivo ? ` disabled title="${motivo}"` : '';
    return `<div class="acciones-tabla"><button type="button" class="btn ${elegido ? 'btn-accent' : 'btn-ghost'}" ${atributo}="${valor}" aria-pressed="${elegido}"${deshabilitado}>${elegido ? textoElegido : 'Seleccionar'}</button></div>`;
  }

  // la api de instalaciones resume como "Todos" a la instalación que recibe los tres residuos
  const listarResiduosDestino = (d) => (d.tiposResiduo === 'Todos' ? Object.keys(COLOR_RESIDUO) : (d.tiposResiduo ?? '').split(', ').filter(Boolean));

  // CU-08 7c: el destino tiene que estar activo y recibir el residuo de la ruta
  function obtenerMotivoDestino(d) {
    const residuo = elegir('rutaResiduo').value;
    if (d.estado !== 'Activa') return `Estado: ${d.estado}`;
    return listarResiduosDestino(d).includes(residuo) ? null : `No recibe residuo ${residuo}`;
  }

  const CELDAS_DESTINOS = [
    (d) => escaparHtml(d.nombre),
    (d) => generarChip(CHIP_ESTADO_INSTALACION[d.estado], d.estado),
    (d) => generarBotonSeleccionar('data-destino', d.id, String(destino?.id) === String(d.id), obtenerMotivoDestino(d)),
  ];

  // la tabla pide solo las instalaciones que se pueden elegir con el residuo de la ruta
  const obtenerUrlDestinos = () => `${API_INSTALACIONES}?accion=listar&estado=Activa&residuo=${encodeURIComponent(elegir('rutaResiduo').value)}`;
  const tablaDestinos = iniciarBusqueda('tablaDestinos', obtenerUrlDestinos(), CELDAS_DESTINOS, MENSAJE_SIN_DESTINOS);
  const mostrarDestinos = () => llenarTabla('tablaDestinos', tablaDestinos.filas, CELDAS_DESTINOS, MENSAJE_SIN_DESTINOS);

  const CELDAS_CAMIONES = [
    (c) => c.matricula,
    (c) => generarChip(CHIP_ESTADO_CAMION[c.estado], c.estado),
    (c) => generarBotonSeleccionar('data-camion', c.matricula, camion?.matricula === c.matricula),
  ];

  // CU-08 7d: la api manda solo los camiones disponibles sin otra ruta programada o en curso
  const tablaCamiones = iniciarBusqueda('tablaCamiones', `${API_RUTAS}?accion=camiones${parametroRuta}`, CELDAS_CAMIONES, MENSAJE_SIN_CAMIONES);
  const mostrarCamiones = () => llenarTabla('tablaCamiones', tablaCamiones.filas, CELDAS_CAMIONES, MENSAJE_SIN_CAMIONES);

  // lo elegido sigue elegido aunque una búsqueda lo saque de su tabla, así que se muestra debajo de cada tabla
  function mostrarDestinoCamion() {
    elegir('rutaDestinoElegido').textContent = destino ? `Instalación elegida: ${destino.nombre}` : 'Todavía no hay una instalación elegida.';
    elegir('rutaCamionElegido').textContent = camion ? `Camión elegido: ${camion.matricula}` : 'Todavía no hay un camión elegido.';
  }

  function elegirDestino(d) {
    destino = d;
    mostrarDestinos();
    mostrarDestinoCamion();
    mostrarDestino();
  }

  // al cambiar el residuo, la tabla vuelve a pedir sus instalaciones y un destino que ya no lo recibe deja de estar elegido
  function revisarDestino() {
    const url = obtenerUrlDestinos();
    if (url !== tablaDestinos.url) {
      tablaDestinos.url = url;
      recargarTabla('tablaDestinos');
    }
    elegirDestino(destino && !obtenerMotivoDestino(destino) ? destino : null);
  }

  function elegirCamion(c) {
    camion = c;
    mostrarCamiones();
    mostrarDestinoCamion();
  }

  // RF-RUT-03: el coordinador se elige entre los cuadrilleros seleccionados
  const CELDAS_CUADRILLA = [
    (c) => c.id,
    (c) => escaparHtml(c.nombre),
    (c) => c.ci,
    (c) =>
      `<input type="radio" name="rutaCoordinador" value="${c.id}" aria-label="Coordinador: ${escaparHtml(c.nombre)}"` +
      `${coordinador === c.id ? ' checked' : ''}${cuadrilla.has(c.id) ? '' : ' disabled'} />`,
    (c) => generarBotonSeleccionar('data-cuadrillero', c.id, cuadrilla.has(c.id)),
  ];

  // la tabla busca en la base; al elegir, se vuelven a dibujar las filas que ya llegaron
  const tablaCuadrilleros = iniciarBusqueda('tablaCuadrilleros', `${API_RUTAS}?accion=cuadrilleros${parametroRuta}`, CELDAS_CUADRILLA, MENSAJE_SIN_CUADRILLEROS);
  const mostrarCuadrilleros = () => llenarTabla('tablaCuadrilleros', tablaCuadrilleros.filas, CELDAS_CUADRILLA, MENSAJE_SIN_CUADRILLEROS);

  function mostrarCuadrillaElegida() {
    elegir('rutaCuadrillaElegida').textContent = cuadrilla.size
      ? `Cuadrilla elegida (${cuadrilla.size}): ${[...cuadrilla.values()].map((c) => c.nombre).join(', ')} · Coordina: ${cuadrilla.get(coordinador)?.nombre ?? 'sin elegir'}`
      : 'Todavía no hay cuadrilleros elegidos.';
  }

  function alternarCuadrillero(c) {
    if (cuadrilla.has(c.id)) {
      cuadrilla.delete(c.id);
      if (coordinador === c.id) coordinador = null;
    } else if (cuadrilla.size >= limites.maxCuadrilleros) {
      alert(`La cuadrilla puede tener hasta ${limites.maxCuadrilleros} cuadrilleros.`);
      return;
    } else {
      cuadrilla.set(c.id, c);
    }
    mostrarCuadrilleros();
    mostrarCuadrillaElegida();
  }

  // RF-INC-03: la incidencia elegida queda verde; si ya no se puede cambiar, los botones quedan deshabilitados
  const CELDAS_INCIDENCIAS = [
    (i) => i.id,
    (i) => escaparHtml(i.motivo),
    (i) => escaparHtml(i.tipoResiduo),
    (i) =>
      generarBotonSeleccionar('data-incidencia', i.id, incidencia?.id === i.id, incidenciaBloqueada ? 'La ruta ya pasó su hora de inicio' : null, 'Seleccionada'),
  ];

  const tablaIncidencias = iniciarBusqueda('tablaIncidencias', `${API_RUTAS}?accion=incidencias${parametroRuta}`, CELDAS_INCIDENCIAS, MENSAJE_SIN_INCIDENCIAS);
  const mostrarIncidencias = () => llenarTabla('tablaIncidencias', tablaIncidencias.filas, CELDAS_INCIDENCIAS, MENSAJE_SIN_INCIDENCIAS);

  function iniciarMapa() {
    if (typeof L === 'undefined') {
      elegir('mapaParadas').textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
      return;
    }
    // los contenedores son miles: se dibujan en un canvas, en un panel sobre el recorrido
    mapa = L.map('mapaParadas', { preferCanvas: true }).setView(CENTRO_MVD, 12);
    mapa.createPane('contenedores').style.zIndex = 450;
    // el mapa cambia de alto con la tarjeta que tiene al lado, por ejemplo cuando el resumen ocupa más líneas
    new ResizeObserver(() => mapa.invalidateSize()).observe(elegir('mapaParadas'));
    agregarMapaBase(mapa);
    capas = { recorrido: L.layerGroup().addTo(mapa), contenedores: L.layerGroup().addTo(mapa), destino: L.layerGroup().addTo(mapa) };
  }

  // RF-MAP-01: el contenedor con el color de su residuo; RF-CON-03: con el centro blanco si ya está en otra ruta; con borde amarillo si ya es parada
  function obtenerEstiloContenedor(c) {
    const color = COLOR_RESIDUO[c.tipo];
    if (tieneParada(c.id)) return { color: COLOR_PARADA, weight: 3, fillColor: color };
    return c.otraRuta ? { color, weight: 2, fillColor: COLOR_OTRA_RUTA } : { ...ESTILO_CONTENEDOR, fillColor: color };
  }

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
      const marca = L.circleMarker(obtenerPosicion(c), { pane: 'contenedores', interactive: esRecoleccion(), ...ESTILO_CONTENEDOR, ...obtenerEstiloContenedor(c) })
        .bindTooltip(`Contenedor #${c.id}${c.otraRuta ? ' · ya está en otra ruta' : ''}`)
        .on('click', () => alternarParada(c))
        .addTo(capas.contenedores);
      marcasContenedor.set(c.id, marca);
    });
  }

  // el destino elegido en el mapa, y el recorrido que termina en él
  function mostrarDestino() {
    if (mapa) {
      capas.destino.clearLayers();
      if (destino) {
        const html = generarMarcaInstalacion({ tipo: destino.tipo, tiposResiduo: listarResiduosDestino(destino) });
        L.marker(obtenerPosicion(destino), { interactive: false, icon: L.divIcon({ className: '', html, iconSize: [40, 40], iconAnchor: [20, 20] }) }).addTo(
          capas.destino
        );
      }
    }
    actualizarRecorrido();
  }

  function encuadrarMapa() {
    const puntos = [...paradas.map(obtenerPosicion), ...(destino ? [obtenerPosicion(destino)] : [])];
    if (mapa && puntos.length) mapa.fitBounds(L.latLngBounds(puntos), { padding: [24, 24], maxZoom: 16 });
  }

  // una parada que dejó de estar funcional en la calle se marca, para quitarla antes de guardar
  const esParadaValida = (p) => opciones.contenedores.some((c) => c.id === p.id);

  const CELDAS_PARADAS = [
    (p) => p.orden,
    (p) => `#${p.id}${esParadaValida(p) ? '' : ' <span class="status-chip status-chip-baja">No funcional</span>'}`,
    (p) =>
      `<div class="acciones-tabla">${generarBotonAccion('subir', p.id, 'Subir', ' is-edit')}${generarBotonAccion('bajar', p.id, 'Bajar', ' is-edit')}${generarBotonAccion('eliminar', p.id, 'Quitar')}</div>`,
  ];

  function mostrarParadas() {
    llenarTabla('tablaParadas', paradas.map((p, i) => ({ ...p, orden: i + 1 })), CELDAS_PARADAS, 'Todavía no hay paradas: elegilas en el mapa.');
    actualizarRecorrido();
  }

  function alternarParada(c) {
    paradas = tieneParada(c.id) ? paradas.filter((p) => p.id !== c.id) : [...paradas, c];
    marcasContenedor.get(c.id)?.setStyle(obtenerEstiloContenedor(c));
    mostrarParadas();
  }

  // RF-RUT-01: los contenedores de la zona que todavía no son paradas van al final del recorrido; si con ellos se pasa el máximo, no se agrega ninguno
  function agregarZona(zona) {
    const residuo = elegir('rutaResiduo').value;
    const nuevos = opciones.contenedores.filter((c) => c.tipo === residuo && !tieneParada(c.id) && zona.contains(obtenerPosicion(c)));
    if (!nuevos.length) return;
    if (paradas.length + nuevos.length > limites.maxContenedores) {
      alert(
        `En la zona hay ${formatearContenedores(nuevos.length)} sin elegir y la ruta ya tiene ${paradas.length}: lleva hasta ${limites.maxContenedores}. Elegí una zona más chica.`
      );
      return;
    }
    paradas = [...paradas, ...nuevos];
    nuevos.forEach((c) => marcasContenedor.get(c.id)?.setStyle(obtenerEstiloContenedor(c)));
    mostrarParadas();
  }

  // eligiendo una zona, arrastrar sobre el mapa dibuja un rectángulo en vez de moverlo
  const estaEligiendoZona = () => elegir('btnElegirZona').getAttribute('aria-pressed') === 'true';

  function activarZona(activa) {
    const boton = elegir('btnElegirZona');
    boton.setAttribute('aria-pressed', activa);
    boton.classList.toggle('btn-accent', activa);
    boton.classList.toggle('btn-ghost', !activa);
    elegir('mapaParadas').classList.toggle('is-eligiendo-zona', activa);
    if (!mapa) return;
    if (activa) mapa.dragging.disable();
    else mapa.dragging.enable();
  }

  function iniciarZona() {
    const elementoMapa = elegir('mapaParadas');
    let inicio = null;
    let rectangulo = null;
    let recienSoltada = false;
    elegir('btnElegirZona').addEventListener('click', () => activarZona(!estaEligiendoZona()));
    // la captura sigue el puntero aunque se suelte fuera del mapa
    elementoMapa.addEventListener('pointerdown', (evento) => {
      if (!mapa || !estaEligiendoZona() || evento.button !== 0) return;
      elementoMapa.setPointerCapture(evento.pointerId);
      inicio = mapa.mouseEventToLatLng(evento);
      rectangulo = L.rectangle(L.latLngBounds(inicio, inicio), { color: COLOR_BORRADOR, weight: 2, dashArray: '6 6', interactive: false }).addTo(mapa);
    });
    elementoMapa.addEventListener('pointermove', (evento) => rectangulo?.setBounds(L.latLngBounds(inicio, mapa.mouseEventToLatLng(evento))));
    elementoMapa.addEventListener('pointerup', () => {
      if (!rectangulo) return;
      const zona = rectangulo.getBounds();
      rectangulo.remove();
      rectangulo = null;
      recienSoltada = true;
      setTimeout(() => (recienSoltada = false));
      activarZona(false);
      agregarZona(zona);
    });
    // el clic con el que se suelta el rectángulo no elige ni quita el contenedor que quedó debajo
    elementoMapa.addEventListener(
      'click',
      (evento) => {
        if (recienSoltada) evento.stopPropagation();
      },
      true
    );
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
    if (!destino) {
      alert('Elegí primero la instalación de destino: el recorrido termina en ella.');
      return;
    }
    if (paradas.length < 2) return;
    paradas = ordenarRecorrido([obtenerPosicion(destino), ...paradas.map(obtenerPosicion)]).map((i) => paradas[i - 1]);
    mostrarParadas();
  }

  // cantidad de paradas, o la incidencia elegida, y la distancia total hasta el destino cuando se conoce
  function mostrarResumen(distancia) {
    let texto;
    if (esRecoleccion()) {
      texto = `${formatearContenedores(paradas.length)} (la ruta lleva entre ${limites.minContenedores} y ${limites.maxContenedores})`;
    } else {
      texto = incidencia ? `Incidencia #${incidencia.id}: parada en el contenedor #${incidencia.idContenedor}` : 'Elegí en la tabla la incidencia que resuelve la ruta.';
    }
    if (paradas.length && destino) texto += ` · Distancia total hasta el destino: ${distancia}`;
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
    capas?.recorrido.clearLayers();
    if (!destino || !paradas.length) return;
    const { linea, metros, porCalles } = await trazarRecorrido(obtenerPuntosRuta(paradas, destino));
    if (version !== versionRecorrido) return;
    mostrarResumen(formatearKm(metros) + (porCalles ? '' : ' (en línea recta: no se pudo consultar el trazado por calles)'));
    if (capas) L.polyline(linea, { color: COLOR_BORRADOR, weight: 4, dashArray: '8 8', interactive: false }).addTo(capas.recorrido);
  }

  // RF-INC-03: la incidencia de una ruta de resolución define su residuo y su única parada, el contenedor denunciado
  function elegirIncidencia(i) {
    incidencia = i;
    paradas = i ? [{ id: i.idContenedor, tipo: i.tipoResiduo, latitud: i.latitud, longitud: i.longitud }] : [];
    if (i) elegir('rutaResiduo').value = i.tipoResiduo;
    mostrarIncidencias();
    revisarDestino();
    mostrarContenedores();
    mostrarParadas();
    encuadrarMapa();
  }

  // RF-RUT-01: la recolección elige sus contenedores en el mapa; la resolución, una incidencia de la tabla
  function mostrarTipo() {
    const recoleccion = esRecoleccion();
    elegir('panelParadas').hidden = !recoleccion;
    elegir('panelIncidencias').hidden = recoleccion;
    elegir('accionesParadas').hidden = !recoleccion;
    activarZona(false);
  }

  // las paradas y la incidencia elegidas dejan de servir, por ejemplo al cambiar el tipo o el residuo en el alta
  function reiniciarParadas() {
    mostrarTipo();
    elegirIncidencia(null);
  }

  function vaciar() {
    destino = null;
    camion = null;
    cuadrilla.clear();
    coordinador = null;
    ['tablaDestinos', 'tablaCamiones', 'tablaCuadrilleros', 'tablaIncidencias'].forEach(recargarTabla);
    mostrarDestinoCamion();
    mostrarCuadrillaElegida();
    reiniciarParadas();
  }

  function iniciarEventos() {
    elegir('tablaDestinos').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-destino]');
      if (boton) elegirDestino(tablaDestinos.filas.find((d) => String(d.id) === boton.dataset.destino));
    });
    elegir('tablaCamiones').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-camion]');
      if (boton) elegirCamion(tablaCamiones.filas.find((c) => c.matricula === boton.dataset.camion));
    });
    elegir('btnOrdenar').addEventListener('click', ordenarPorCercania);
    iniciarZona();
    elegir('btnQuitarTodas').addEventListener('click', () => {
      paradas = [];
      mostrarContenedores();
      mostrarParadas();
    });

    elegir('tablaCuadrilleros').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-cuadrillero]');
      if (boton) alternarCuadrillero(tablaCuadrilleros.filas.find((c) => String(c.id) === boton.dataset.cuadrillero));
    });
    elegir('tablaCuadrilleros').addEventListener('change', (evento) => {
      if (evento.target.name !== 'rutaCoordinador') return;
      coordinador = Number(evento.target.value);
      mostrarCuadrillaElegida();
    });

    elegir('tablaIncidencias').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-incidencia]');
      if (boton) elegirIncidencia(tablaIncidencias.filas.find((i) => String(i.id) === boton.dataset.incidencia));
    });

    elegir('tablaParadas').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-accion]');
      if (!boton) return;
      const id = Number(boton.dataset.id);
      if (boton.dataset.accion === 'subir') moverParada(id, -1);
      if (boton.dataset.accion === 'bajar') moverParada(id, 1);
      if (boton.dataset.accion === 'eliminar') alternarParada(paradas.find((p) => p.id === id));
    });
  }

  iniciarMapa();
  iniciarEventos();
  mostrarDestinoCamion();
  mostrarCuadrillaElegida();

  return {
    // los contenedores del residuo elegido; si el residuo cambió mientras se esperaba la respuesta, se descarta
    async cargarOpciones() {
      const residuo = elegir('rutaResiduo').value;
      const respuesta = await llamarApi(`${API_RUTAS}?accion=opciones&residuo=${encodeURIComponent(residuo)}${parametroRuta}`);
      if (residuo === elegir('rutaResiduo').value) opciones = respuesta;
    },
    mostrarTipo,
    mostrarContenedores,
    mostrarParadas,
    encuadrarMapa,
    reiniciarParadas,
    vaciar,
    elegirIncidencia,
    // la cuadrilla guardada de la ruta que se modifica
    ponerCuadrilla(cuadrilleros, idCoordinador) {
      cuadrilla.clear();
      cuadrilleros.forEach((c) => cuadrilla.set(c.id, c));
      coordinador = idCoordinador;
      mostrarCuadrilleros();
      mostrarCuadrillaElegida();
    },
    ponerParadas(lista) {
      paradas = lista;
    },
    // el destino guardado de la ruta que se modifica; si dejó de estar activo no queda elegido y devuelve false
    ponerDestino(d) {
      destino = d;
      revisarDestino();
      return destino !== null;
    },
    ponerCamion: elegirCamion,
    // lo que falta elegir en una tabla antes de guardar; null si no falta nada
    obtenerFaltante() {
      if (!destino) return 'Elegí la instalación de destino en su tabla.';
      if (!camion) return 'Elegí el camión en su tabla.';
      return null;
    },
    // CU-07 5a y 5d': pasada la hora de inicio, la incidencia ya no se cambia
    bloquearIncidencia() {
      incidenciaBloqueada = true;
      mostrarIncidencias();
    },
    // los datos del formulario como los recibe la api
    obtenerDatos() {
      const recoleccion = esRecoleccion();
      return {
        tipo: elegir('rutaTipo').value,
        tipoResiduo: elegir('rutaResiduo').value,
        fechaInicio: elegir('rutaInicio').value,
        dias: [...form.querySelectorAll('[name="rutaDia"]:checked')].map((casilla) => casilla.value),
        idInstalacion: destino ? Number(destino.id) : 0,
        matricula: camion?.matricula ?? '',
        cuadrilla: [...cuadrilla.keys()],
        coordinador,
        contenedores: recoleccion ? paradas.map((p) => p.id) : [],
        idIncidencia: recoleccion ? null : incidencia?.id ?? null,
      };
    },
  };
}
