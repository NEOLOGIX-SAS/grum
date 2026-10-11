(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;

  // una función por columna, en el orden de los títulos de contenedores.php
  const CELDAS = [
    (c) => c.id,
    (c) => escaparHtml(c.tipo),
    (c) => `${c.latitud}, ${c.longitud}`,
    (c) => escaparHtml(c.estado),
    (c) => c.capacidad,
    (c) => (c.esRepuesto ? 'Repuesto' : 'Desplegado'),
    (c) => escaparHtml(c.fechaAlta),
    (c) => (c.ultimaRecogida ? escaparHtml(c.ultimaRecogida) : 'Sin recoger'),
  ];

  async function cargarContenedores() {
    const filtros = new URLSearchParams();
    const id = document.getElementById('filtroContId').value.trim();
    const tipo = document.getElementById('filtroContTipo').value;
    const estado = document.getElementById('filtroContEstado').value;
    if (id) filtros.set('id', id);
    if (tipo) filtros.set('tipo', tipo);
    if (estado) filtros.set('estado', estado);
    await cargarTabla('tablaContenedores', `${API_CONTENEDORES}?${filtros}`, CELDAS, 'No hay contenedores con esos filtros.');
  }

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
        cargarContenedores();
      } catch (error) {
        alert('No se pudo crear el contenedor: ' + error.message);
      }
    });

    document.getElementById('formFiltroContenedor').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarContenedores();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    iniciarContenedores();
    cargarContenedores();
  });
})();
