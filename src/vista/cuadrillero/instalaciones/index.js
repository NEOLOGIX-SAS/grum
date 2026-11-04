(function () {
  'use strict';

  const API_INSTALACIONES = '../../../controlador/cuadrillero/api/instalaciones.php';

  // una función por columna, en el orden de los títulos de instalaciones/index.php
  const CELDAS = [
    (i) => i.id,
    (i) => escaparHtml(i.nombre),
    (i) => escaparHtml(i.tipo),
    (i) => escaparHtml(i.tiposResiduo.join(', ') || '—'),
    (i) => formatearKilos(i.capacidadTotal),
    (i) => formatearKilos(i.capacidadOcupada),
    (i) => formatearKilos(i.tolerancia),
    (i) => `<div class="acciones-tabla"><button type="button" class="btn btn-ghost" data-ubicacion="${i.id}">Ver mapa</button></div>`,
  ];

  // el mapa se muestra con el pop-up ya abierto, para que Leaflet tome su tamaño, que es fijo
  function mostrarUbicacion(i) {
    document.getElementById('dlgUbicacionTitulo').textContent = i.nombre;
    document.getElementById('dlgUbicacionGoogle').href = `${URL_GOOGLE_MAPS}${i.latitud},${i.longitud}`;
    document.getElementById('dlgUbicacion').showModal();
    mostrarUbicacionInstalacion('mapaUbicacion', i);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    let instalaciones = [];
    try {
      instalaciones = await llamarApi(API_INSTALACIONES);
      llenarTabla('tablaInstalaciones', instalaciones, CELDAS, 'No hay instalaciones registradas.');
    } catch (error) {
      llenarTabla('tablaInstalaciones', [], CELDAS, escaparHtml(error.message));
    }

    document.getElementById('tablaInstalaciones').addEventListener('click', (evento) => {
      const boton = evento.target.closest('[data-ubicacion]');
      if (boton) mostrarUbicacion(instalaciones.find((i) => String(i.id) === boton.dataset.ubicacion));
    });
  });
})();
