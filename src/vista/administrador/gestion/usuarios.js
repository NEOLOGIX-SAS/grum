(function () {
  'use strict';

  // usuarios y empleados: conectado a la api de usuarios
  const apiUsuarios = `${urlApis}usuarios.php`;
  const apiInstalaciones = `${urlApis}instalaciones.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  let rolListado = 'cuadrillero';

  function botonesEstado(u) {
    if (u.estado === 'Activo') {
      return `<button type="button" class="btn btn--ghost" data-baja="suspender" data-id="${u.id_usuario}">Suspender</button>
              <button type="button" class="btn btn--ghost" data-baja="eliminar" data-id="${u.id_usuario}">Dar de baja</button>`;
    }
    if (u.estado === 'Suspendido') {
      return `<button type="button" class="btn btn--ghost" data-baja="reactivar" data-id="${u.id_usuario}">Reactivar</button>`;
    }
    return '';
  }

  async function buscarUsuarios() {
    const texto = document.getElementById('buscarTexto').value.trim();
    const tabla = document.getElementById('tablaBusqueda');
    try {
      const usuarios = await llamarApi(`${apiUsuarios}?accion=buscar&texto=${encodeURIComponent(texto)}`);
      tabla.innerHTML = usuarios.length
        ? usuarios
            .map(
              (u) => `
        <tr>
          <td>${u.id_usuario}</td>
          <td>${escapeHtml(u.nombre)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${escapeHtml(u.estado)}</td>
          <td>
            <button type="button" class="btn btn--ghost" data-asignar="${u.id_usuario}">Asignar rol</button>
            ${botonesEstado(u)}
          </td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="5">No se encontraron usuarios.</td></tr>';
    } catch (err) {
      alert('No se pudo buscar: ' + err.message);
    }
  }

  async function cambiarEstado(idUsuario, accionBaja) {
    const avisos = {
      suspender: '¿Suspender a este usuario?',
      eliminar: '¿Dar de baja a este usuario? Esta acción no se puede deshacer.',
      reactivar: '¿Reactivar a este usuario?',
    };
    if (!confirm(avisos[accionBaja])) return;
    try {
      await enviarJson(`${apiUsuarios}?accion=baja`, 'POST', { idUsuario, accionBaja });
      buscarUsuarios();
    } catch (err) {
      alert('No se pudo cambiar el estado: ' + err.message);
    }
  }

  function initBuscar() {
    document.getElementById('formBuscar').addEventListener('submit', (e) => {
      e.preventDefault();
      buscarUsuarios();
    });

    document.getElementById('tablaBusqueda').addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      if (btn.dataset.asignar) {
        document.getElementById('empId').value = btn.dataset.asignar;
        document.getElementById('formEmpleado').scrollIntoView({ behavior: 'smooth' });
      } else if (btn.dataset.baja) {
        cambiarEstado(Number(btn.dataset.id), btn.dataset.baja);
      }
    });
  }

  // dígito verificador uruguayo: pesos 2,9,8,7,6,3,4 sobre los primeros 7 dígitos
  function digitoCi(ci) {
    const suma = [2, 9, 8, 7, 6, 3, 4].reduce((total, peso, i) => total + peso * Number(ci[i]), 0);
    return (10 - (suma % 10)) % 10;
  }

  const ciValida = (ci) => /^[0-9]{8}$/.test(ci) && digitoCi(ci) === Number(ci[7]);

  function initFormEmpleado() {
    const form = document.getElementById('formEmpleado');
    const selectRol = document.getElementById('empRol');
    const campoInstalacion = document.getElementById('campoInstalacion');
    const exito = document.getElementById('empExito');

    selectRol.addEventListener('change', () => {
      campoInstalacion.hidden = selectRol.value !== 'Operario';
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const valor = (id) => document.getElementById(id).value.trim();

      // solo se envían los campos completos: en una cuenta existente, los vacíos conservan su valor actual
      const datos = { rolGestion: selectRol.value };
      const campos = { idUsuario: 'empId', nombre: 'empNombre', email: 'empEmail', ci: 'empCi', vencimientoCarne: 'empCarne' };
      Object.entries(campos).forEach(([clave, id]) => {
        if (valor(id) !== '') datos[clave] = valor(id);
      });
      if (selectRol.value === 'Operario') datos.idInstalacion = valor('empInstalacion');
      // la CI se acepta con puntos y guion, pero la api la espera solo con los 8 dígitos
      if (datos.ci) datos.ci = datos.ci.replace(/\D/g, '');
      if (!datos.idUsuario && selectRol.value === 'Administrador') {
        alert('El rol de administrador solo se asigna a un usuario existente: indicá su ID.');
        return;
      }

      if (datos.ci && datos.ci.length !== 8) {
        alert(`La cédula tiene ${datos.ci.length} dígitos y debe tener 8 (incluido el dígito verificador).`);
        return;
      }
      if (datos.ci && !ciValida(datos.ci)) {
        alert(`El dígito verificador de la cédula no es correcto: con esos primeros 7 números, el último debería ser ${digitoCi(datos.ci)}.`);
        return;
      }

      try {
        const resultado = await enviarJson(`${apiUsuarios}?accion=rol-gestion`, 'POST', datos);
        exito.textContent = resultado.claveGenerada
          ? `✓ Empleado creado con ID ${resultado.idUsuario}. Contraseña temporal: ${resultado.claveGenerada} (se pide cambiarla al iniciar sesión).`
          : `✓ Rol asignado al usuario ${resultado.idUsuario}.`;
        exito.classList.add('is-visible');
        form.reset();
        campoInstalacion.hidden = true;
        cargarEmpleados();
        contarEmpleados();
      } catch (err) {
        exito.classList.remove('is-visible');
        alert('No se pudo dar de alta: ' + err.message);
      }
    });
  }

  async function cargarEmpleados() {
    const tabla = document.getElementById('tablaEmpleados');
    try {
      const empleados = await llamarApi(`${apiUsuarios}?accion=rol-gestion&rol=${rolListado}`);
      // revocar un administrador es exclusivo del raíz (RF-ADM-03)
      const puedeRevocar = rolListado !== 'administrador' || esRaiz;
      tabla.innerHTML = empleados.length
        ? empleados
            .map(
              (u) => `
        <tr>
          <td>${u.id_usuario}</td>
          <td>${escapeHtml(u.nombre)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${escapeHtml(u.ci)}</td>
          <td>${escapeHtml(u.vencimientoCarne)}</td>
          <td>${puedeRevocar ? `<button type="button" class="btn btn--ghost" data-revocar="${u.id_usuario}">Revocar rol</button>` : ''}</td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="6">No hay empleados con este rol.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="6">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function initEmpleados() {
    const pestanias = document.querySelectorAll('#rolSubtabs .subtab');
    pestanias.forEach((tab) => {
      tab.addEventListener('click', () => {
        pestanias.forEach((t) => t.classList.toggle('is-active', t === tab));
        rolListado = tab.dataset.rol;
        cargarEmpleados();
      });
    });

    document.getElementById('tablaEmpleados').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-revocar]');
      if (!btn || !confirm('¿Revocar el rol de gestión de este usuario? Seguirá usando el sistema como vecino.')) return;
      try {
        await enviarJson(`${apiUsuarios}?accion=rol-gestion`, 'DELETE', { idUsuario: Number(btn.dataset.revocar) });
        cargarEmpleados();
        contarEmpleados();
      } catch (err) {
        alert('No se pudo revocar el rol: ' + err.message);
      }
    });
  }

  // el alta de operario elige entre las instalaciones que no están fuera de servicio
  async function cargarSelectInstalaciones() {
    const select = document.getElementById('empInstalacion');
    try {
      const disponibles = (await llamarApi(apiInstalaciones)).filter((i) => i.estado !== 'Fuera de servicio');
      select.innerHTML = disponibles.length
        ? disponibles.map((i) => `<option value="${i.id}">#${i.id} · ${escapeHtml(i.nombre)}</option>`).join('')
        : '<option value="" disabled selected>No hay instalaciones: creá una primero</option>';
    } catch (err) {
      console.error(err);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    initBuscar();
    initFormEmpleado();
    initEmpleados();
    cargarEmpleados();
    cargarSelectInstalaciones();
  });
})();
