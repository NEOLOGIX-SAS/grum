(function () {
  'use strict';

  // instalaciones (RF-INS-01, RF-INS-02): conectado a la api de instalaciones
  const apiInstalaciones = `${urlApis}instalaciones.php`;

  async function cargarInstalaciones() {
    const tabla = document.getElementById('tablaInstalaciones');
    const filtros = new URLSearchParams();
    const valores = {
      id: document.getElementById('filtroInsId').value.trim(),
      nombre: document.getElementById('filtroInsNombre').value.trim(),
      tipo: document.getElementById('filtroInsTipo').value,
      estado: document.getElementById('filtroInsEstado').value,
      tipoResiduo: document.getElementById('filtroInsResiduo').value,
    };
    Object.entries(valores).forEach(([clave, valor]) => {
      if (valor) filtros.set(clave, valor);
    });

    try {
      const instalaciones = await llamarApi(`${apiInstalaciones}?${filtros}`);
      tabla.innerHTML = instalaciones.length
        ? instalaciones
            .map((i) => {
              const porcentaje = Math.round((Number(i.capacidadOcupada) / Number(i.capacidadTotal)) * 100);
              return `
        <tr>
          <td>${i.id}</td>
          <td>${escapeHtml(i.nombre)}${i.razonSocial ? `<br><small>${escapeHtml(i.razonSocial)}</small>` : ''}</td>
          <td>${escapeHtml(i.tipo)}</td>
          <td>${escapeHtml(i.estado)}</td>
          <td>${i.latitud}, ${i.longitud}</td>
          <td>${i.capacidadOcupada} / ${i.capacidadTotal} (${porcentaje}%)</td>
          <td>${i.tolerancia}</td>
          <td>${escapeHtml(i.tiposResiduo || '')}</td>
          <td>${i.maquinaria}</td>
          <td>${i.rut ? escapeHtml(i.rut) : '—'}</td>
        </tr>`;
            })
            .join('')
        : '<tr><td colspan="10">No hay instalaciones con esos filtros.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="10">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function initInstalaciones() {
    const form = document.getElementById('formInstalacion');
    const exito = document.getElementById('insExito');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const tiposResiduo = [...form.querySelectorAll('input[name="insResiduo"]:checked')].map((c) => c.value);
      if (!tiposResiduo.length) {
        alert('Elegí al menos un tipo de residuo.');
        return;
      }
      const datos = {
        tipo: document.getElementById('insTipo').value,
        nombre: document.getElementById('insNombre').value.trim(),
        latitud: document.getElementById('insLatitud').value,
        longitud: document.getElementById('insLongitud').value,
        capacidadTotal: document.getElementById('insCapTotal').value,
        capacidadOcupada: document.getElementById('insCapOcupada').value,
        tolerancia: document.getElementById('insTolerancia').value,
        tiposResiduo,
        razonSocial: document.getElementById('insRazon').value.trim(),
        rut: document.getElementById('insRut').value.trim(),
      };
      try {
        const resultado = await enviarJson(apiInstalaciones, 'POST', datos);
        exito.textContent = `✓ Instalación creada con ID ${resultado.id} (estado: ${resultado.estado}).`;
        showSuccess(exito);
        form.reset();
        cargarInstalaciones();
      } catch (err) {
        alert('No se pudo crear la instalación: ' + err.message);
      }
    });

    document.getElementById('formFiltroInstalacion').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarInstalaciones();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initInstalaciones();
    cargarInstalaciones();
  });
})();
