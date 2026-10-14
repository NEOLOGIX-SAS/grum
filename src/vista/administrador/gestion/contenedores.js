(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;

  // RF-CON-04: el contenedor en funcionamiento que lleva más de 72 horas sin recoger lleva un aviso
  function generarCeldaRecogida(c) {
    const fecha = c.ultimaRecogida ? escaparHtml(c.ultimaRecogida) : 'Sin recoger';
    return c.sinRecoger ? `${fecha} <span class="status-chip status-chip-revision">+72 h</span>` : fecha;
  }

  // una función por columna, en el orden de los títulos de contenedores.php
  const CELDAS = [
    (c) => c.id,
    (c) => escaparHtml(c.tipo),
    (c) => escaparHtml(c.estado),
    (c) => (c.esRepuesto ? 'Repuesto' : 'Desplegado'),
    (c) => `${Number(c.capacidad).toLocaleString('es-UY')} litros`,
    (c) => `${c.latitud}, ${c.longitud}`,
    (c) => c.rutas,
    (c) => escaparHtml(c.fechaAlta),
    generarCeldaRecogida,
    () => '—',
  ];

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaContenedores', `${API_CONTENEDORES}?accion=listar`, CELDAS, 'No se encontraron contenedores.');
  });
})();
