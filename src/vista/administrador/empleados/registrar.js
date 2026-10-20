(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formUsuario');

  // RF-OPE-01: la instalación se pide solo para el operario
  function actualizarCampos() {
    const esOperario = elegir('usrRol').value === 'operario';
    elegir('campoInstalacion').hidden = !esOperario;
    elegir('usrInstalacion').required = esOperario;
  }

  async function guardar(evento) {
    evento.preventDefault();
    const obtenerValor = (id) => elegir(id).value.trim();
    const datos = {
      nombre: obtenerValor('usrNombre'),
      email: obtenerValor('usrEmail'),
      rolGestion: elegir('usrRol').value,
      // la CI se acepta con puntos y guion, pero la api la espera solo con los 8 dígitos
      ci: obtenerValor('usrCi').replace(/\D/g, ''),
      vencimientoCarne: obtenerValor('usrCarne'),
      idInstalacion: elegir('usrInstalacion').value,
    };

    const errorCi = validarCi(datos.ci);
    if (errorCi) {
      alert(errorCi);
      return;
    }

    const exito = elegir('usrExito');
    try {
      const resultado = await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'POST', datos);
      // RF-USR-02: la contraseña generada se le muestra al administrador, y el aviso queda fijo para poder copiarla
      exito.textContent =
        `✓ Empleado creado con ID ${resultado.idUsuario}. Contraseña temporal: ${resultado.claveGenerada} ` +
        '(se le pide cambiarla al iniciar sesión).';
      exito.classList.add('is-visible');
      form.reset();
      actualizarCampos();
    } catch (error) {
      exito.classList.remove('is-visible');
      alert('No se pudieron guardar los datos: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    elegir('usrRol').addEventListener('change', actualizarCampos);
    form.addEventListener('submit', guardar);
  });
})();
