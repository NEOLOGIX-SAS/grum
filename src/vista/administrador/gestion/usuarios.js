(function () {
  'use strict';

  // usuarios (RF-USR-02, RF-USR-05, RF-USR-07, RF-ADM-03): listado general con sus acciones de gestión
  const apiUsuarios = `${urlApis}usuarios.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  let usuarios = [];

  const chipEstado = { Activo: 'resuelto', Suspendido: 'revision', Eliminado: 'recibido' };

  const iconos = {
    modificar: '<path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />',
    suspender: '<circle cx="12" cy="12" r="9" /><path d="M10 9v6M14 9v6" />',
    reactivar: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8" /><path d="M3 3v5h5" />',
    revocar: '<circle cx="9" cy="8" r="3.2" /><path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" /><path d="M16 11h6" />',
    eliminar: '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
  };

  // textos del pop-up de confirmación de cada acción
  const confirmaciones = {
    suspender: {
      titulo: 'Suspender usuario',
      boton: 'Suspender',
      peligro: true,
      mensaje: (u) => `${u.nombre} no podrá iniciar sesión hasta que lo reactives.`,
    },
    reactivar: {
      titulo: 'Reactivar usuario',
      boton: 'Reactivar',
      peligro: false,
      mensaje: (u) => `${u.nombre} podrá volver a iniciar sesión.`,
    },
    revocar: {
      titulo: 'Revocar rol',
      boton: 'Revocar rol',
      peligro: true,
      mensaje: (u) => `${u.nombre} deja de ser ${u.rolGestion} y sigue usando el sistema como vecino.`,
    },
    eliminar: {
      titulo: 'Eliminar usuario',
      boton: 'Eliminar',
      peligro: true,
      mensaje: (u) =>
        `${u.nombre} pasa a estado Eliminado${u.rolGestion ? ` y pierde su rol de ${u.rolGestion}` : ''}. ` +
        'Sus datos se conservan, pero la cuenta no se puede reactivar.',
    },
  };

  const icono = (accion) =>
    `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">${iconos[accion]}</svg>`;

  const boton = (accion, u, titulo, clase = '') =>
    `<button type="button" class="icon-btn${clase}" data-accion="${accion}" data-id="${u.id_usuario}" title="${titulo}" aria-label="${titulo}">${icono(accion)}</button>`;

  // botones de la columna gestión según el estado y el rol de cada usuario
  function botonesGestion(u) {
    if (u.estado === 'Eliminado') return '—';
    const botones = [
      `<a href="usuario.php?id=${u.id_usuario}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${icono('modificar')}</a>`,
    ];
    // RF-ADM-01: el administrador raíz no se suspende, no se elimina y no pierde su rol
    if (!u.esRaiz) {
      if (u.estado === 'Activo') botones.push(boton('suspender', u, 'Suspender'));
      if (u.estado === 'Suspendido') botones.push(boton('reactivar', u, 'Reactivar', ' is-edit'));
      // RF-ADM-03: solo el raíz revoca el rol de administrador
      if (u.rolGestion && (u.rolGestion !== 'administrador' || esRaiz)) botones.push(boton('revocar', u, 'Revocar rol'));
      botones.push(boton('eliminar', u, 'Eliminar'));
    }
    return `<div class="acciones-tabla">${botones.join('')}</div>`;
  }

  function textoRol(u) {
    if (!u.rolGestion) return 'Vecino';
    return u.rolGestion[0].toUpperCase() + u.rolGestion.slice(1) + (u.esRaiz ? ' (raíz)' : '');
  }

  async function cargarUsuarios() {
    const tabla = document.getElementById('tablaUsuarios');
    const filtros = new URLSearchParams({
      accion: 'listar',
      texto: document.getElementById('filtroTexto').value.trim(),
      rol: document.getElementById('filtroRol').value,
    });
    try {
      usuarios = await llamarApi(`${apiUsuarios}?${filtros}`);
      tabla.innerHTML = usuarios.length
        ? usuarios
            .map(
              (u) => `
        <tr>
          <td>${u.id_usuario}</td>
          <td>${escapeHtml(u.nombre)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${textoRol(u)}</td>
          <td><span class="status-chip status-chip--${chipEstado[u.estado]}">${escapeHtml(u.estado)}</span></td>
          <td>${u.fechaCreacion}</td>
          <td>${u.fechaBaja ?? '—'}</td>
          <td>${botonesGestion(u)}</td>
        </tr>`
            )
            .join('')
        : '<tr><td colspan="8">No hay usuarios con esos filtros.</td></tr>';
    } catch (err) {
      tabla.innerHTML = `<tr><td colspan="8">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  // pop-up de confirmación: resuelve true solo si se eligió el botón de confirmar
  function confirmar({ titulo, boton, peligro }, mensaje) {
    const dialogo = document.getElementById('dlgConfirmar');
    const btnConfirmar = document.getElementById('dlgBoton');
    document.getElementById('dlgTitulo').textContent = titulo;
    document.getElementById('dlgMensaje').textContent = mensaje;
    btnConfirmar.textContent = boton;
    btnConfirmar.className = `btn ${peligro ? 'btn--peligro' : 'btn--accent'}`;
    dialogo.returnValue = '';
    dialogo.showModal();
    return new Promise((resolve) => {
      dialogo.addEventListener('close', () => resolve(dialogo.returnValue === 'confirmar'), { once: true });
    });
  }

  async function ejecutarAccion(accion, u) {
    if (!(await confirmar(confirmaciones[accion], confirmaciones[accion].mensaje(u)))) return;
    try {
      if (accion === 'revocar') {
        await enviarJson(`${apiUsuarios}?accion=rol-gestion`, 'DELETE', { idUsuario: u.id_usuario });
      } else {
        await enviarJson(`${apiUsuarios}?accion=baja`, 'POST', { idUsuario: u.id_usuario, accionBaja: accion });
      }
      cargarUsuarios();
      contarEmpleados();
    } catch (err) {
      alert('No se pudo completar la acción: ' + err.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formFiltroUsuarios').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarUsuarios();
    });

    document.getElementById('tablaUsuarios').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-accion]');
      if (!btn) return;
      const u = usuarios.find((x) => String(x.id_usuario) === btn.dataset.id);
      ejecutarAccion(btn.dataset.accion, u);
    });

    cargarUsuarios();
  });
})();
