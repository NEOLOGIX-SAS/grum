(function () {
  'use strict';

  // contenedores (RF-CON-01): conectado a la api de contenedores
  const apiContenedores = `${urlApis}contenedores.php`;

  async function cargarContenedores() {
    const tabla = document.getElementById('tablaContenedores');
    const filtros = new URLSearchParams();
    const id = document.getElementById('filtroContId').value.trim();
    const tipo = document.getElementById('filtroContTipo').value;
    const estado = document.getElementById('filtroContEstado').value;
    if (id) filtros.set('id', id);
    if (tipo) filtros.set('tipo', tipo);
    if (estado) filtros.set('estado', estado);

    try {
      const contenedores = await llamarApi(`${apiContenedores}?${filtros}`);
      tabla.innerHTML = contenedores.length
        ? contenedores
            .map(
              (c) => `
        <tr>
          <td>${c.id}</td>
          <td>${escapeHtml(c.tipo)}</td>
          <td>${c.latitud}, ${c.longitud}</td>
          <td>${escapeHtml(c.estado)}</td>
          <td>${c.capacidad}</td>
          <td>${c.esRepuesto ? 'Repuesto' : 'Desplegado'}</td>
          <td>${escapeHtml(c.fechaAlta)}</td>
          <td>${c.ultimaRecogida ? escapeHtml(c.ultimaRecogida) : 'Sin recoger'}</td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="8">No hay contenedores con esos filtros.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="8">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function initContenedores() {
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
        const resultado = await enviarJson(apiContenedores, 'POST', datos);
        exito.textContent = `✓ Contenedor creado con ID ${resultado.id}.`;
        showSuccess(exito);
        form.reset();
        cargarContenedores();
      } catch (err) {
        alert('No se pudo crear el contenedor: ' + err.message);
      }
    });

    document.getElementById('formFiltroContenedor').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarContenedores();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initContenedores();
    cargarContenedores();
  });
})();
