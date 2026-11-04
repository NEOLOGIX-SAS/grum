(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/cuadrillero/api/rutas.php';

  const generarEnlaceRuta = (r) => `<a href="../rutas/ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`;

  // una función por columna, en el orden de los títulos de dashboard/index.php
  const CELDAS = [
    generarEnlaceRuta,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    (r) => r.proximoInicio,
    generarCeldaEstadoRuta,
    (r) => escaparHtml(r.matricula),
    (r) => escaparHtml(r.instalacion),
    (r) => (r.esCoordinador ? 'Vos' : escaparHtml(r.coordinador ?? SIN_DATOS)),
  ];

  function mostrarResumen(d) {
    const tarjetas = [
      { etiqueta: 'Rutas para hoy', valor: d.rutasHoy.length, destacada: d.rutasHoy.length > 0 },
      { etiqueta: 'Ruta en curso', valor: d.rutaEnCurso ?? 'Ninguna', destacada: d.rutaEnCurso !== null },
      { etiqueta: 'Rutas activas', valor: d.rutasActivas },
      { etiqueta: 'Incidencias por resolver', valor: d.incidenciasPorResolver },
    ];
    document.getElementById('statsGrid').innerHTML = tarjetas.map(generarTarjetaEstadistica).join('');
  }

  const generarGrupoAvisos = (titulo, rutas, generarTexto) =>
    rutas.length
      ? `<h3>${titulo} (${formatearNumero(rutas.length)})</h3>
        <ul class="lista-avisos">${rutas.map((r) => `<li>${generarEnlaceRuta(r)} ${generarTexto(r)}</li>`).join('')}</ul>`
      : '';

  // RF-RUT-04: el coordinador pasa el camión a "Disponible" cuando dejan de usarlo; RF-INS-03: la ruta con el destino no activo no puede iniciarse
  function mostrarAvisos({ camionesPorLiberar, destinosNoActivos }) {
    const grupos = [
      generarGrupoAvisos('Camiones por liberar', camionesPorLiberar, (r) => `terminó: pasá el camión ${escaparHtml(r.matricula)} a "Disponible" cuando dejen de usarlo.`),
      generarGrupoAvisos(
        'Rutas que no pueden iniciarse',
        destinosNoActivos,
        (r) => `va a ${escaparHtml(r.instalacion)}, que está "${escaparHtml(r.estadoInstalacion)}". Un administrador tiene que cambiar el destino.`
      ),
    ].join('');
    document.getElementById('dashboardAvisos').innerHTML = grupos || '<p>No hay avisos.</p>';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      const dashboard = await llamarApi(`${API_RUTAS}?accion=dashboard`);
      mostrarResumen(dashboard);
      llenarTabla('tablaRutasHoy', dashboard.rutasHoy, CELDAS, 'No tenés rutas para hoy.');
      mostrarAvisos(dashboard.avisos);
    } catch (error) {
      document.getElementById('dashboardAviso').textContent = error.message;
      llenarTabla('tablaRutasHoy', [], CELDAS, escaparHtml(error.message));
    }
  });
})();
