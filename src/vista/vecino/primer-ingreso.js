(function () {
  'use strict';

  const API_PRIMER_INGRESO = '../../controlador/vecino/api/primer-ingreso.php';

  // las reglas de la contraseña las valida el servidor, que responde con el motivo si no la acepta
  document.addEventListener('DOMContentLoaded', () => {
    const formClave = document.getElementById('formClave');

    formClave.addEventListener('submit', async (evento) => {
      evento.preventDefault();

      try {
        await enviarJson(API_PRIMER_INGRESO, 'POST', { nueva: formClave.usr_pass.value, confirmar: formClave.usr_pass_confirm.value });
        window.location.href = 'incidencias/index.php';
      } catch (error) {
        alert('No se pudo cambiar la contraseña: ' + error.message);
      }
    });
  });
})();
