(function () {
  'use strict';

  const API_INCIDENCIAS = '../../../controlador/vecino/api/incidencias.php';

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formIncidencia');

  async function reportar(evento) {
    evento.preventDefault();
    try {
      const incidencia = await enviarJson(API_INCIDENCIAS, 'POST', {
        motivo: elegir('incMotivo').value,
        idContenedor: elegir('incContenedor').value,
        descripcion: elegir('incDescripcion').value.trim(),
      });
      mostrarAvisoExito(`Incidencia #${incidencia.id} reportada. Podés seguir su estado en Mis incidencias.`);
      form.reset();
    } catch (error) {
      alert(`No se pudo enviar el reporte: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    form.addEventListener('submit', reportar);
  });
})();
