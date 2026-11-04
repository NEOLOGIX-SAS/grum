(function () {
  'use strict';

  const API_RUTAS = '../../../controlador/operario/api/rutas.php?accion=listar';
  const inputMatricula = document.getElementById('inputMatricula');
  const recibirAviso = document.getElementById('recibirAviso');

  // una función por columna, en el orden de los títulos de rutas/index.php
  const CELDAS = [
    (r) => `<a href="ver.php?id=${r.id}" class="enlace-detalle"><strong>${r.codigo}</strong></a>`,
    (r) => escaparHtml(r.tipo),
    (r) => escaparHtml(r.tipoResiduo),
    generarCeldaEstadoRuta,
    (r) => escaparHtml(r.matricula),
    // la programada, cuándo sale; la que está en curso, cuándo salió, y va primero (su 0 queda antes que cualquier fecha) porque es la que
    // el operario espera; la finalizada y la cancelada ya no salen
    (r) => (r.estado === 'En curso' ? `<span data-orden="0">${r.ultimoInicio ?? '—'}</span>` : r.proximoInicio ?? '—'),
    (r) => (r.idIncidencia ? `Incidencia #${r.idIncidencia}` : formatearParadas(r.paradas)),
    (r) => escaparHtml(r.coordinador ?? SIN_DATOS),
  ];

  async function mostrarRutas() {
    try {
      const rutas = await llamarApi(API_RUTAS);
      llenarTabla('tablaRutas', rutas, CELDAS, 'No hay rutas hacia tu instalación.');
      return rutas;
    } catch (error) {
      llenarTabla('tablaRutas', [], CELDAS, escaparHtml(error.message));
      return null;
    }
  }

  // CU-10 paso 1: se vuelven a pedir las rutas, por si el camión salió después de abrir la página; un camión tiene una sola ruta en curso.
  // Excepción 1a: si no tiene ninguna hacia la instalación, se avisa
  async function recibirCamion(evento) {
    evento.preventDefault();
    recibirAviso.textContent = '';
    const matricula = validarMatricula(inputMatricula);
    if (!matricula) return;

    const rutas = await mostrarRutas();
    if (!rutas) return;
    const ruta = rutas.find((r) => r.matricula === matricula && r.estado === 'En curso');
    if (ruta) {
      location.href = `ver.php?id=${ruta.id}`;
      return;
    }
    recibirAviso.textContent = `No hay ninguna ruta en curso del camión ${matricula} hacia tu instalación.`;
  }

  document.addEventListener('DOMContentLoaded', () => {
    mostrarRutas();
    document.getElementById('formRecibir').addEventListener('submit', recibirCamion);
    inputMatricula.addEventListener('input', () => inputMatricula.setCustomValidity(''));
  });
})();
