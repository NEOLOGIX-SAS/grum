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

  function iniciarContenedores() {
    const form = document.getElementById('formContenedor');
    const exito = document.getElementById('contExito');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const datos = {
        tipo: document.getElementById('contTipo').value,
        estado: document.getElementById('contEstado').value,
        latitud: document.getElementById('contLatitud').value,
        longitud: document.getElementById('contLongitud').value,
        capacidad: document.getElementById('contCapacidad').value,
        esRepuesto: document.getElementById('contRepuesto').checked,
      };
      try {
        const resultado = await enviarJson(API_CONTENEDORES, 'POST', datos);
        exito.textContent = `✓ Contenedor creado con ID ${resultado.id}.`;
        mostrarExito(exito);
        form.reset();
        recargarTabla('tablaContenedores');
      } catch (error) {
        alert('No se pudo crear el contenedor: ' + error.message);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarContenedores();
    iniciarBusqueda('tablaContenedores', `${API_CONTENEDORES}?accion=listar`, CELDAS, 'No se encontraron contenedores.');
  });
})();
