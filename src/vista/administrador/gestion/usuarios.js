(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  // resultado de la búsqueda por texto y, de esos, los que se muestran según el rol elegido
  let encontrados = [];
  let usuarios = [];
  let rolElegido = '';
  const obtenerRol = (u) => u.rolGestion ?? 'vecino';

  // textos del pop-up de confirmación de cada acción
  const CONFIRMACIONES = {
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

  // botones de la columna gestión según el estado y el rol de cada usuario
  function generarBotonesGestion(u) {
    // el administrador raíz no se gestiona desde la tabla: no se modifica, suspende, elimina ni pierde su rol (RF-ADM-01)
    if (u.estado === 'Eliminado' || u.esRaiz) return '—';
    const botones = [
      `<a href="usuarios/modificar.php?id=${u.id_usuario}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a>`,
    ];
    if (u.estado === 'Activo') botones.push(generarBotonAccion('suspender', u.id_usuario, 'Suspender'));
    if (u.estado === 'Suspendido') botones.push(generarBotonAccion('reactivar', u.id_usuario, 'Reactivar', ' is-edit'));
    // RF-ADM-03: solo el raíz revoca el rol de administrador
    if (u.rolGestion && (u.rolGestion !== 'administrador' || esRaiz)) botones.push(generarBotonAccion('revocar', u.id_usuario, 'Revocar rol'));
    botones.push(generarBotonAccion('eliminar', u.id_usuario, 'Eliminar'));
    return `<div class="acciones-tabla">${botones.join('')}</div>`;
  }

  function formatearRol(u) {
    if (!u.rolGestion) return 'Vecino';
    return u.rolGestion[0].toUpperCase() + u.rolGestion.slice(1) + (u.esRaiz ? ' (raíz)' : '');
  }

  // una función por columna, en el orden de los títulos de usuarios.php
  const CELDAS = [
    (u) => u.id_usuario,
    (u) => `<a href="usuarios/usuario.php?id=${u.id_usuario}" class="enlace-detalle"><strong>${escaparHtml(u.nombre)}</strong></a>`,
    (u) => escaparHtml(u.email),
    formatearRol,
    (u) => `<span class="status-chip status-chip--${CHIP_ESTADO_USUARIO[u.estado]}">${escaparHtml(u.estado)}</span>`,
    (u) => u.fechaCreacion,
    (u) => u.fechaBaja ?? '—',
    generarBotonesGestion,
  ];

  // el filtro por rol se aplica sobre la búsqueda ya hecha, sin volver a consultar la api
  function mostrarUsuarios() {
    usuarios = rolElegido ? encontrados.filter((u) => obtenerRol(u) === rolElegido) : encontrados;
    llenarTabla('tablaUsuarios', usuarios, CELDAS, 'No hay usuarios con esos filtros.');
  }

  // cada botón del filtro de rol muestra cuántos usuarios de la búsqueda tienen ese rol
  function contarRoles() {
    document.querySelectorAll('#filtroRol [data-rol]').forEach((btn) => {
      const cantidad = btn.dataset.rol ? encontrados.filter((u) => obtenerRol(u) === btn.dataset.rol).length : encontrados.length;
      btn.querySelector('.segmentos__cuenta').textContent = cantidad;
    });
  }

  async function cargarUsuarios() {
    const filtros = new URLSearchParams({ accion: 'listar', texto: document.getElementById('filtroTexto').value.trim() });
    try {
      encontrados = await llamarApi(`${API_USUARIOS}?${filtros}`);
    } catch (error) {
      encontrados = [];
      contarRoles();
      llenarTabla('tablaUsuarios', [], CELDAS, escaparHtml(error.message));
      return;
    }
    contarRoles();
    mostrarUsuarios();
  }

  async function ejecutarAccion(accion, u) {
    if (!(await confirmar(CONFIRMACIONES[accion], CONFIRMACIONES[accion].mensaje(u)))) return;
    try {
      if (accion === 'revocar') {
        await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'DELETE', { idUsuario: u.id_usuario });
      } else {
        await enviarJson(`${API_USUARIOS}?accion=baja`, 'POST', { idUsuario: u.id_usuario, accionBaja: accion });
      }
      cargarUsuarios();
    } catch (error) {
      alert('No se pudo completar la acción: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formFiltroUsuarios').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarUsuarios();
    });

    document.getElementById('filtroRol').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-rol]');
      if (!btn) return;
      rolElegido = btn.dataset.rol;
      document.querySelectorAll('#filtroRol [data-rol]').forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
      mostrarUsuarios();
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
