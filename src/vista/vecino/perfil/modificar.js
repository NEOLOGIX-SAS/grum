(function () {
  'use strict';

  const API_PERFIL = '../../../controlador/vecino/api/perfil.php';

  const elegir = (id) => document.getElementById(id);

  // RF-USR-04: si es empleado, el servidor conserva su nombre aunque llegue otro; al guardar vuelve al perfil, que muestra el aviso
  async function guardarDatos(evento) {
    evento.preventDefault();
    try {
      await enviarJson(API_PERFIL, 'POST', {
        nombre: elegir('perfilNombre').value.trim(),
        email: elegir('perfilEmail').value.trim(),
      });
      window.location.href = 'index.php?guardado=datos';
    } catch (error) {
      alert(`No se pudieron guardar los cambios: ${error.message}`);
    }
  }

  // las reglas de la contraseña nueva las valida el servidor, que responde con el motivo si no la acepta; al guardar vuelve al perfil, que muestra el aviso
  async function cambiarClave(evento) {
    evento.preventDefault();
    try {
      await enviarJson(`${API_PERFIL}?accion=clave`, 'POST', {
        actual: elegir('claveActual').value,
        nueva: elegir('claveNueva').value,
        confirmar: elegir('claveConfirmar').value,
      });
      window.location.href = 'index.php?guardado=clave';
    } catch (error) {
      alert(`No se pudo cambiar la contraseña: ${error.message}`);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    elegir('formPerfil').addEventListener('submit', guardarDatos);
    elegir('formClave').addEventListener('submit', cambiarClave);
  });
})();
