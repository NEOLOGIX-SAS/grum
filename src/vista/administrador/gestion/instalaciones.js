(function () {
  'use strict';

  // instalaciones (RF-INS-01, RF-INS-02): conectado a la api de instalaciones
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;

  // una función por columna, en el orden de los títulos de instalaciones.php
  const CELDAS = [
    (i) => i.id,
    (i) => `${escapeHtml(i.nombre)}${i.razonSocial ? `<br><small>${escapeHtml(i.razonSocial)}</small>` : ''}`,
    (i) => escapeHtml(i.tipo),
    (i) => escapeHtml(i.estado),
    (i) => `${i.latitud}, ${i.longitud}`,
    (i) => `${i.capacidadOcupada} / ${i.capacidadTotal} (${Math.round((Number(i.capacidadOcupada) / Number(i.capacidadTotal)) * 100)}%)`,
    (i) => i.tolerancia,
    (i) => escapeHtml(i.tiposResiduo || ''),
    (i) => i.maquinaria,
    (i) => (i.rut ? escapeHtml(i.rut) : '—'),
  ];

  async function cargarInstalaciones() {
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

    await cargarTabla('tablaInstalaciones', `${API_INSTALACIONES}?${filtros}`, CELDAS, 'No hay instalaciones con esos filtros.');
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
        const resultado = await enviarJson(API_INSTALACIONES, 'POST', datos);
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
