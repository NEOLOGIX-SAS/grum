(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  const NOMBRES_ROL = { cuadrillero: 'Cuadrillero', operario: 'Operario', administrador: 'Administrador' };

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formUsuario');
  const idUsuario = Number(form.dataset.id);
  // datos actuales del usuario que se modifica
  let usuario = null;

  function bloquear(mensaje) {
    elegir('usrResumen').textContent = mensaje;
    form.querySelectorAll('input, select, button').forEach((elemento) => (elemento.disabled = true));
  }

  // sin rol: ninguno, cuadrillero, operario o, solo para el raíz, administrador (RF-ADM-02);
  // con rol: queda fijo, porque se tiene uno solo además de vecino (RF-USR-05)
  function llenarRoles() {
    const actual = usuario?.rolGestion;
    let roles = ['', 'cuadrillero', 'operario', ...(esRaiz ? ['administrador'] : [])];
    if (actual) roles = [actual];

    const select = elegir('usrRol');
    select.innerHTML = roles
      .map((r) => `<option value="${r}">${r ? NOMBRES_ROL[r] : 'Sin rol de gestión (solo vecino)'}</option>`)
      .join('');
    select.disabled = Boolean(actual);
    elegir('usrAvisoRol').hidden = !actual;
    // el rol que llega elegido (por ejemplo desde el alta de administradores) se aplica solo si está entre las opciones
    if (roles.includes(form.dataset.rol)) select.value = form.dataset.rol;
  }

  // los datos de empleado se piden si ya es empleado o si se le asigna un rol
  function actualizarCampos() {
    const rol = elegir('usrRol').value;
    const pideEmpleado = Boolean(usuario?.esEmpleado) || rol !== '';
    elegir('bloqueEmpleado').hidden = !pideEmpleado;
    elegir('usrCi').required = pideEmpleado;
    elegir('usrCarne').required = pideEmpleado;
    elegir('campoInstalacion').hidden = rol !== 'operario';
    elegir('usrInstalacion').required = rol === 'operario';
  }

  async function cargarInstalaciones() {
    const select = elegir('usrInstalacion');
    const actual = usuario?.idInstalacion ?? null;
    try {
      // una instalación fuera de servicio no recibe operarios nuevos, pero la actual del operario se sigue mostrando
      const disponibles = (await llamarApi(API_INSTALACIONES)).filter(
        (i) => i.estado !== 'Fuera de servicio' || Number(i.id) === actual
      );
      select.innerHTML = disponibles.length
        ? disponibles.map((i) => `<option value="${i.id}">#${i.id} - ${escaparHtml(i.nombre)}</option>`).join('')
        : '<option value="">No hay instalaciones disponibles</option>';
      if (actual) select.value = actual;
    } catch (error) {
      select.innerHTML = `<option value="">${escaparHtml(error.message)}</option>`;
    }
  }

  async function cargarUsuario() {
    usuario = await llamarApi(`${API_USUARIOS}?accion=usuario&id=${idUsuario}`);
    elegir('usrNombre').value = usuario.nombre;
    elegir('usrEmail').value = usuario.email;
    elegir('usrCi').value = usuario.ci ?? '';
    elegir('usrCarne').value = usuario.vencimientoIso ?? '';
    // RF-USR-02: aviso si el carné vence dentro de 30 días
    elegir('usrAvisoCarne').textContent = usuario.advertenciaCarne ?? '';
    elegir('usrAvisoCarne').hidden = !usuario.advertenciaCarne;
    elegir('usrResumen').textContent = `Estado: ${usuario.estado}. Los cambios quedan registrados a tu nombre.`;
  }

  async function iniciar() {
    try {
      await cargarUsuario();
    } catch (error) {
      bloquear(error.message);
      return;
    }
    llenarRoles();
    actualizarCampos();
    await cargarInstalaciones();
    if (usuario?.esRaiz) {
      bloquear('El administrador raíz no se puede modificar.');
    }
    // RF-USR-07: un usuario eliminado conserva sus datos, pero ya no se modifica
    if (usuario?.estado === 'Eliminado') {
      bloquear('Este usuario está eliminado: sus datos se conservan, pero no se pueden modificar.');
    }
  }

  async function guardar(e) {
    e.preventDefault();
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

    const errorCi = elegir('bloqueEmpleado').hidden ? '' : validarCi(datos.ci);
    if (errorCi) {
      alert(errorCi);
      return;
    }

    try {
      await enviarJson(`${API_USUARIOS}?accion=usuario`, 'POST', { ...datos, idUsuario });
      // al guardar se vuelve a la tabla desde la que se abrió la página
      window.location.href = form.dataset.volver;
    } catch (error) {
      alert('No se pudieron guardar los datos: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    elegir('usrRol').addEventListener('change', actualizarCampos);
    form.addEventListener('submit', guardar);
    iniciar();
  });
})();
