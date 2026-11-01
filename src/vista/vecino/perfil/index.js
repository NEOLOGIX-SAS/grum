(function () {
  'use strict';

  const API_BAJA = '../../../controlador/vecino/api/perfil.php?accion=baja';
  // modificar.php vuelve acá con ?guardado=datos al guardar los datos o con ?guardado=clave al cambiar la contraseña
  const AVISO_GUARDADO = { datos: 'Tus datos se actualizaron.', clave: 'Tu contraseña se cambió.' };

  const elegir = (id) => document.getElementById(id);

  // RF-USR-07: el servidor rechaza la baja si la contraseña no coincide o si es un empleado con una incidencia o ruta activa asignada;
  // si la acepta, cierra la sesión
  async function darDeBaja(evento) {
    evento.preventDefault();
    try {
      await enviarJson(API_BAJA, 'POST', { clave: elegir('bajaClave').value });
    } catch (error) {
      alert(`No se pudo dar de baja la cuenta: ${error.message}`);
      return;
    }
    window.location.href = '../../inicio/signin.php';
  }

  document.addEventListener('DOMContentLoaded', () => {
    const guardado = new URLSearchParams(window.location.search).get('guardado');
    if (Object.hasOwn(AVISO_GUARDADO, guardado)) {
      mostrarAvisoExito(AVISO_GUARDADO[guardado]);
      // sin el parámetro, recargar la página no vuelve a mostrar el aviso
      history.replaceState(null, '', window.location.pathname);
    }

    // el administrador raíz no tiene el botón de baja
    const dialogo = elegir('dlgBaja');
    elegir('btnBaja')?.addEventListener('click', () => {
      elegir('formBaja').reset();
      dialogo.showModal();
    });
    elegir('btnCancelarBaja').addEventListener('click', () => dialogo.close());
    elegir('formBaja').addEventListener('submit', darDeBaja);
  });
})();
