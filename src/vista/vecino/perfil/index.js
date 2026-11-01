(function () {
  'use strict';

  // modificar.php vuelve acá con ?guardado=datos al guardar los datos o con ?guardado=clave al cambiar la contraseña
  const AVISO_GUARDADO = { datos: 'Tus datos se actualizaron.', clave: 'Tu contraseña se cambió.' };

  document.addEventListener('DOMContentLoaded', () => {
    const guardado = new URLSearchParams(window.location.search).get('guardado');
    if (!Object.hasOwn(AVISO_GUARDADO, guardado)) return;
    mostrarAvisoExito(AVISO_GUARDADO[guardado]);
    // sin el parámetro, recargar la página no vuelve a mostrar el aviso
    history.replaceState(null, '', window.location.pathname);
  });
})();
