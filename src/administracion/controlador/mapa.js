(function () {
  'use strict';

  // Mapa de Montevideo (RF-MAP-01, RF-MAP-02, RF-MAP-03) con Leaflet y OpenStreetMap
  const apiContenedores = '../../scripts/apis/contenedores.php';
  const apiIncidencias = '../../scripts/apis/incidencias.php';
  const apiInstalaciones = '../../scripts/apis/instalaciones.php';
  const urlLogin = '../../inicio/vista/signin.php';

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

  let mapa = null;
  let capas = null;

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  async function llamarApi(url) {
    const res = await fetch(url);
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

  // RF-MAP-01: cada contenedor con su ID y un color según el tipo de residuo
  function dibujarContenedores(contenedores, incidencias) {
    capas.contenedores.clearLayers();
    contenedores.forEach((c) => {
      const abiertas = incidencias.filter((i) => i.idContenedor === Number(c.id)).length;
      L.marker(posicionDe(c), {
        icon: crearIcono('mapa-marca--contenedor', colorResiduo[c.tipo] ?? colorVarios, c.id, 28),
        title: `Contenedor ${c.id}`,
        zIndexOffset: 0,
      })
        .bindPopup(
          `<div class="mapa-info">
             <h3>Contenedor #${c.id}</h3>
             <p><b>Tipo de residuo:</b> ${escapeHtml(c.tipo)}</p>
             <p><b>Estado operativo:</b> ${escapeHtml(c.estado)}</p>
             <p><b>Capacidad total:</b> ${escapeHtml(String(c.capacidad))}</p>
             <p><b>Uso:</b> ${c.esRepuesto ? 'Repuesto' : 'Desplegado'}</p>
             <p><b>Fecha de alta:</b> ${escapeHtml(c.fechaAlta)}</p>
             <p><b>Última recogida:</b> ${c.ultimaRecogida ? escapeHtml(c.ultimaRecogida) : 'Sin recoger'}</p>
             <p><b>Incidencias abiertas:</b> ${abiertas}</p>
             <p class="mapa-info__coords">${c.latitud}, ${c.longitud}</p>
           </div>`
        )
        .addTo(capas.contenedores);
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

  function aplicarFiltroCapas() {
    document.querySelectorAll('#mapaCapas input[type="checkbox"]').forEach((check) => {
      if (check.checked) capas[check.value].addTo(mapa);
      else capas[check.value].remove();
    });
  }

  async function cargarCapas() {
    try {
      const [contenedores, incidencias, instalaciones] = await Promise.all([
        llamarApi(apiContenedores),
        llamarApi(`${apiIncidencias}?accion=todas`),
        llamarApi(apiInstalaciones),
      ]);
      const abiertas = incidencias.filter((i) => i.estado === 'Abierta');
      dibujarContenedores(contenedores, abiertas);
      dibujarIncidencias(abiertas);
      dibujarInstalaciones(instalaciones);
      mostrarAviso('');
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
    document.querySelector('.dash__nav-item[data-view="mapa"]').addEventListener('click', abrirVistaMapa);
  });
})();
