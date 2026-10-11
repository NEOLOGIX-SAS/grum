(function () {
  'use strict';

  // alta de empleados (RF-USR-02) y modificación de usuarios (RF-USR-04, RF-USR-05, RF-OPE-02)
  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  const NOMBRES_ROL = { cuadrillero: 'Cuadrillero', operario: 'Operario', administrador: 'Administrador' };

  const elegir = (id) => document.getElementById(id);
  const form = elegir('formUsuario');
  const idUsuario = Number(form.dataset.id) || null;
  // datos actuales del usuario que se modifica; queda en null en el alta
  let usuario = null;

  // dígito verificador uruguayo: pesos 2,9,8,7,6,3,4 sobre los primeros 7 dígitos
  function digitoCi(ci) {
    const suma = [2, 9, 8, 7, 6, 3, 4].reduce((total, peso, i) => total + peso * Number(ci[i]), 0);
    return (10 - (suma % 10)) % 10;
  }

  const ciValida = (ci) => /^[0-9]{8}$/.test(ci) && digitoCi(ci) === Number(ci[7]);

  function bloquear(mensaje) {
    elegir('usrResumen').textContent = mensaje;
    form.querySelectorAll('input, select, button').forEach((el) => (el.disabled = true));
  }

  // alta: cuadrillero u operario; sin rol: ninguno, cuadrillero, operario o, solo para el raíz, administrador (RF-ADM-02);
  // con rol: queda fijo, porque se tiene uno solo además de vecino (RF-USR-05)
  function llenarRoles() {
    const actual = usuario?.rolGestion;
    let roles = ['', 'cuadrillero', 'operario', ...(esRaiz ? ['administrador'] : [])];
    if (!idUsuario) roles = ['cuadrillero', 'operario'];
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

  // los datos de empleado se piden en el alta, si ya es empleado o si se le asigna un rol
  function actualizarCampos() {
    const rol = elegir('usrRol').value;
    const pideEmpleado = !idUsuario || Boolean(usuario?.esEmpleado) || rol !== '';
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
        ? disponibles.map((i) => `<option value="${i.id}">#${i.id} · ${escapeHtml(i.nombre)}</option>`).join('')
        : '<option value="">No hay instalaciones disponibles</option>';
      if (actual) select.value = actual;
    } catch (err) {
      select.innerHTML = `<option value="">${escapeHtml(err.message)}</option>`;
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
    if (idUsuario) {
      try {
        await cargarUsuario();
      } catch (err) {
        bloquear(err.message);
        return;
      }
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
    const valor = (id) => elegir(id).value.trim();
    const datos = {
      nombre: valor('usrNombre'),
      email: valor('usrEmail'),
      rolGestion: elegir('usrRol').value,
      // la CI se acepta con puntos y guion, pero la api la espera solo con los 8 dígitos
      ci: valor('usrCi').replace(/\D/g, ''),
      vencimientoCarne: valor('usrCarne'),
      idInstalacion: elegir('usrInstalacion').value,
    };

    if (!elegir('bloqueEmpleado').hidden) {
      if (datos.ci.length !== 8) {
        alert(`La cédula tiene ${datos.ci.length} dígitos y debe tener 8 (incluido el dígito verificador).`);
        return;
      }
      if (!ciValida(datos.ci)) {
        alert(`El dígito verificador de la cédula no es correcto: con esos primeros 7 números, el último debería ser ${digitoCi(datos.ci)}.`);
        return;
      }
    }

    const exito = elegir('usrExito');
    try {
      // al guardar una modificación se vuelve a la tabla desde la que se abrió la página
      if (idUsuario) {
        await enviarJson(`${API_USUARIOS}?accion=usuario`, 'POST', { ...datos, idUsuario });
        window.location.href = form.dataset.volver;
        return;
      }
      const resultado = await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'POST', datos);
      // RF-USR-02: la contraseña generada se le muestra al administrador, y el aviso queda fijo para poder copiarla
      exito.textContent =
        `✓ Empleado creado con ID ${resultado.idUsuario}. Contraseña temporal: ${resultado.claveGenerada} ` +
        '(se le pide cambiarla al iniciar sesión).';
      exito.classList.add('is-visible');
      form.reset();
      actualizarCampos();
    } catch (err) {
      exito.classList.remove('is-visible');
      alert('No se pudieron guardar los datos: ' + err.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    elegir('usrRol').addEventListener('change', actualizarCampos);
    form.addEventListener('submit', guardar);
    iniciar();
  });
})();
