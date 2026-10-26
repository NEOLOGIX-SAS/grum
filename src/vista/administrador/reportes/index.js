(function () {
  'use strict';

  const API_REPORTES = `${URL_APIS}reportes.php`;

  let datos = null;
  let graficos = [];

  const formatearPorcentaje = (parte, total) => `${(total ? (parte / total) * 100 : 0).toLocaleString('es-UY', { maximumFractionDigits: 2 })}%`;
  const sumar = (valores) => valores.reduce((total, valor) => total + valor, 0);

  // colores de las series en su orden fijo (global.css), con los tonos del modo actual
  const listarColores = (cantidad) => Array.from({ length: cantidad }, (_, i) => obtenerVariableCss(`--grafico-${i + 1}`));

  // los ejes de las barras y las líneas arrancan en 0, con la grilla solo en horizontal
  const generarEjes = (opciones = {}) => ({
    x: { grid: { display: false }, ...opciones.x },
    y: { beginAtZero: true, ticks: { precision: 0 }, ...opciones.y },
  });

  const crearGrafico = (id, configuracion) => graficos.push(new Chart(document.getElementById(id), configuracion));

  // torta con la cantidad de cada parte en la leyenda, así se lee sin depender del color; al pasar el mouse muestra también el porcentaje
  function crearTorta(id, cantidades) {
    const valores = Object.values(cantidades);
    const total = sumar(valores);
    crearGrafico(id, {
      type: 'pie',
      data: {
        labels: Object.keys(cantidades).map((nombre, i) => `${nombre}: ${formatearNumero(valores[i])}`),
        datasets: [{ data: valores, backgroundColor: listarColores(valores.length), borderColor: obtenerVariableCss('--paper'), borderWidth: 2 }],
      },
      options: {
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: { label: (contexto) => ` ${contexto.label} (${formatearPorcentaje(contexto.raw, total)})` } },
        },
      },
    });
  }

  // una sola serie de barras: el título del bloque la nombra, así que no lleva leyenda
  function crearBarras(id, etiquetas, valores, opciones = {}) {
    crearGrafico(id, {
      type: 'bar',
      data: { labels: etiquetas, datasets: [{ data: valores, backgroundColor: listarColores(1)[0], borderRadius: 4, maxBarThickness: 48 }] },
      options: { plugins: { legend: { display: false }, tooltip: opciones.tooltip }, scales: generarEjes(opciones.ejes) },
    });
  }

  function mostrarGraficos({ motivos, dias, municipios, contenedores, camiones, rutasPorCamion }) {
    graficos.forEach((grafico) => grafico.destroy());
    graficos = [];
    // textos y líneas con los colores del panel en el modo actual
    Chart.defaults.font.family = obtenerVariableCss('--font-body');
    Chart.defaults.color = obtenerVariableCss('--moss');
    Chart.defaults.borderColor = obtenerVariableCss('--line');
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.locale = 'es-UY';
    const [primero, segundo] = listarColores(2);

    crearTorta('graficoMotivos', Object.fromEntries(motivos.map((m) => [m.motivo, m.cantidad])));

    crearGrafico('graficoDias', {
      type: 'line',
      data: {
        labels: dias.map((d) => d.dia),
        datasets: [
          { label: 'Reportadas', data: dias.map((d) => d.reportadas), borderColor: primero, backgroundColor: primero },
          { label: 'Resueltas', data: dias.map((d) => d.resueltas), borderColor: segundo, backgroundColor: segundo },
        ],
      },
      options: {
        interaction: { mode: 'index', intersect: false },
        elements: { line: { borderWidth: 2 }, point: { radius: 0, hoverRadius: 5 } },
        plugins: { legend: { position: 'bottom' } },
        scales: generarEjes(),
      },
    });

    // RF-REP-02: solo cuentan las resueltas; un motivo sin ninguna queda sin barra
    crearBarras(
      'graficoResolucion',
      motivos.map((m) => m.motivo),
      motivos.map((m) => (m.minutos === null ? null : m.minutos / 60)),
      {
        tooltip: { callbacks: { label: (contexto) => ` ${formatearTiempo(motivos[contexto.dataIndex].minutos)}` } },
        ejes: { y: { title: { display: true, text: 'Horas' } } },
      }
    );

    crearBarras('graficoMunicipios', Object.keys(municipios), Object.values(municipios), {
      tooltip: { callbacks: { title: (contextos) => `Municipio ${contextos[0].label}` } },
      ejes: { x: { title: { display: true, text: 'Municipio' } } },
    });

    crearTorta('graficoContenedores', contenedores);
    crearTorta('graficoCamiones', camiones);

    // RF-REP-02: la utilización de cada camión son sus rutas, apiladas por estado; un borde del color de la tarjeta separa las dos partes
    const separacion = { borderColor: obtenerVariableCss('--paper'), borderWidth: { top: 2 }, maxBarThickness: 48 };
    crearGrafico('graficoRutas', {
      type: 'bar',
      data: {
        labels: rutasPorCamion.map((r) => r.matricula),
        datasets: [
          { label: 'Programadas o en curso', data: rutasPorCamion.map((r) => r.activas), backgroundColor: primero, ...separacion },
          { label: 'Finalizadas', data: rutasPorCamion.map((r) => r.finalizadas), backgroundColor: segundo, ...separacion },
        ],
      },
      options: {
        interaction: { mode: 'index' },
        plugins: { legend: { position: 'bottom' } },
        scales: generarEjes({ x: { stacked: true }, y: { stacked: true } }),
      },
    });
  }

  // RF-REP-02: cada municipio se pinta más oscuro cuantas más incidencias tiene, con su letra y su cantidad encima
  function mostrarMapa(municipios) {
    const elemento = document.getElementById('mapaMunicipios');
    if (typeof L === 'undefined') {
      elemento.textContent = 'No se pudo cargar el mapa. Revisá la conexión a internet.';
      return;
    }
    const bordes = JSON.parse(elemento.dataset.municipios);
    const mayor = Math.max(1, ...Object.values(municipios));
    const color = listarColores(1)[0];
    // el zoom avanza de a décimas, así los municipios llenan el mapa en vez de quedar en el nivel entero anterior
    const mapa = L.map(elemento, { ...OPCIONES_MAPA_FIJO, zoomSnap: 0.1 });
    agregarMapaBase(mapa);
    const capa = L.featureGroup(
      Object.entries(bordes).map(([municipio, borde]) =>
        L.polygon(borde, { color, weight: 1, fillColor: color, fillOpacity: 0.1 + 0.6 * (municipios[municipio] / mayor) }).bindTooltip(
          `<strong>${municipio}</strong><br>${formatearNumero(municipios[municipio])}`,
          { permanent: true, direction: 'center' }
        )
      )
    ).addTo(mapa);
    mapa.fitBounds(capa.getBounds());
  }

  function mostrarReportes() {
    const { motivos, municipios, fueraDeMontevideo } = datos;
    const total = sumar(motivos.map((m) => m.cantidad));
    // RF-REP-02: el promedio general pondera el de cada motivo por sus resueltas
    const resueltas = sumar(motivos.map((m) => m.resueltas));
    const promedio = resueltas ? Math.round(sumar(motivos.map((m) => (m.minutos ?? 0) * m.resueltas)) / resueltas) : null;

    document.getElementById('reportesTotales').innerHTML = [
      ['Incidencias registradas', formatearNumero(total)],
      ['Tiempo promedio de resolución', promedio === null ? SIN_DATOS : formatearTiempo(promedio)],
    ]
      .map(([etiqueta, valor]) => `<div class="stat-card"><div class="stat-card-label">${etiqueta}</div><div class="stat-card-value">${valor}</div></div>`)
      .join('');

    llenarTabla(
      'tablaMotivos',
      motivos,
      [(m) => escaparHtml(m.motivo), (m) => formatearNumero(m.cantidad), (m) => formatearPorcentaje(m.cantidad, total)],
      'No hay incidencias.'
    );
    document.getElementById('fueraDeMontevideo').textContent = fueraDeMontevideo
      ? `Además, ${formatearNumero(fueraDeMontevideo)} incidencias son de contenedores que quedan fuera de los municipios de Montevideo.`
      : '';

    mostrarMapa(municipios);
    if (typeof Chart === 'undefined') {
      document.getElementById('reportesAviso').textContent = 'No se pudieron cargar los gráficos. Revisá la conexión a internet.';
      return;
    }
    mostrarGraficos(datos);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      datos = await llamarApi(API_REPORTES);
    } catch (error) {
      document.getElementById('reportesAviso').textContent = error.message;
      return;
    }
    mostrarReportes();
    // el botón del encabezado ya cambió el modo cuando llega este clic: los gráficos se vuelven a dibujar con los colores nuevos
    document.getElementById('btnModoOscuro').addEventListener('click', () => {
      if (typeof Chart !== 'undefined') mostrarGraficos(datos);
    });
  });
})();
