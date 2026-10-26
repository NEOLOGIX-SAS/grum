(function () {
  'use strict';

  // incidencias de la vista previa
  const CANTIDAD_ULTIMAS = 3;

  // RF-REP-03: incidencias por estado, contenedores desbordados, camiones en mantenimiento y cuadrillas activas, con el resto del resumen
  function mostrarTarjetas(d) {
    const tarjetas = [
      { etiqueta: 'Incidencias abiertas', valor: d.incidencias.Abierta, destacada: d.incidencias.Abierta > 0 },
      { etiqueta: 'Incidencias en curso', valor: d.incidencias['En curso'] },
      { etiqueta: 'Incidencias resueltas', valor: d.incidencias.Resuelta },
      { etiqueta: 'Incidencias canceladas', valor: d.incidencias.Cancelada },
      { etiqueta: 'Contenedores desbordados', valor: d.desbordados },
      { etiqueta: 'Camiones en mantenimiento', valor: d.camionesMantenimiento },
      { etiqueta: 'Cuadrillas activas', valor: d.cuadrillasActivas },
      { etiqueta: 'Rutas activas', valor: d.rutasActivas },
      { etiqueta: 'Empleados', valor: d.empleados },
    ];

    document.getElementById('statsGrid').innerHTML = tarjetas
      .map(
        (c) => `
        <div class="stat-card">
          <div class="stat-card-label">${c.etiqueta}</div>
          <div class="stat-card-value${c.destacada ? ' is-accent' : ''}">${formatearNumero(c.valor)}</div>
        </div>`
      )
      .join('');
  }

  // un grupo de advertencias con sus primeras filas y, si hay más, cuántas faltan y dónde verlas
  function generarGrupoAvisos(titulo, grupo, generarFila, urlTodas) {
    if (!grupo.total) return '';
    const resto = grupo.total - grupo.lista.length;
    const filaResto = resto ? `<li><a href="${urlTodas}" class="enlace-detalle">y ${formatearNumero(resto)} más</a></li>` : '';
    return `<h3>${titulo} (${formatearNumero(grupo.total)})</h3>
      <ul class="lista-avisos">${grupo.lista.map((aviso) => `<li>${generarFila(aviso)}</li>`).join('')}${filaResto}</ul>`;
  }

  // RF-REP-01: advertencias de rutas, instalaciones e incidencias, y los contenedores que llevan más de 72 h sin recoger (RF-CON-04)
  function mostrarAvisos({ rutas, instalaciones, incidencias, sinRecoger }) {
    const generarEnlace = (url, texto) => `<a href="${url}" class="enlace-detalle"><strong>${texto}</strong></a>`;
    const grupos = [
      generarGrupoAvisos('Rutas', rutas, (r) => `${generarEnlace(`../rutas/ver.php?id=${r.id}`, r.codigo)} ${listarAvisosRuta(r).map(escaparHtml).join(' · ')}`, '../rutas/index.php'),
      generarGrupoAvisos(
        'Instalaciones',
        instalaciones,
        (i) =>
          `${generarEnlace(`../instalaciones/ver.php?id=${i.id}`, escaparHtml(i.nombre))} ${generarOcupacionInstalacion(i)}` +
          (i.estado === 'Activa' ? '' : ` <span class="status-chip status-chip-${CHIP_ESTADO_INSTALACION[i.estado]}">${escaparHtml(i.estado)}</span>`),
        '../instalaciones/index.php'
      ),
      generarGrupoAvisos(
        'Incidencias abiertas sin ruta de resolución',
        incidencias,
        (inc) => `${generarEnlace(`../incidencias/ver.php?id=${inc.id}`, `#${inc.id}`)} ${escaparHtml(inc.motivo)} · contenedor #${inc.idContenedor} · reportada el ${escaparHtml(inc.fecha)}`,
        '../incidencias/index.php'
      ),
      sinRecoger
        ? `<h3>Contenedores</h3><ul class="lista-avisos"><li>${generarEnlace('../contenedores/index.php', `${formatearNumero(sinRecoger)} contenedores`)} llevan más de 72 h sin recoger</li></ul>`
        : '',
    ].join('');
    document.getElementById('dashboardAvisos').innerHTML = grupos || '<p>No hay advertencias.</p>';
  }

  function mostrarUltimas(ultimas) {
    document.getElementById('dashboardIncidentPreview').innerHTML = ultimas.length
      ? ultimas.slice(0, CANTIDAD_ULTIMAS).map(generarTarjetaIncidencia).join('')
      : '<p>No hay incidencias reportadas.</p>';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    // las últimas incidencias son las de ID más alto; la api devuelve una de más cuando quedan otras
    const [dashboard, ultimas] = await Promise.allSettled([
      llamarApi(`${URL_APIS}reportes.php?accion=dashboard`),
      llamarApi(`${URL_APIS}incidencias.php?accion=listar&orden=id&sentido=desc&cantidad=${CANTIDAD_ULTIMAS}`),
    ]);
    if (dashboard.status === 'fulfilled') {
      mostrarTarjetas(dashboard.value);
      mostrarAvisos(dashboard.value.avisos);
    } else {
      document.getElementById('dashboardAviso').textContent = dashboard.reason.message;
    }
    mostrarUltimas(ultimas.status === 'fulfilled' ? ultimas.value : []);
  });
})();
