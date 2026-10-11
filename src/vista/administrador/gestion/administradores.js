(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  let administradores = [];

  // RF-ADM-01 y RF-ADM-03: solo el raíz revoca, y nunca su propio rol
  const generarBotonesGestion = (a) =>
    esRaiz && !a.esRaiz ? `<div class="acciones-tabla">${generarBotonAccion('revocar', a.id_usuario, 'Revocar rol')}</div>` : '—';

  // una función por columna, en el orden de los títulos de administradores.php
  const CELDAS = [
    (a) => a.id_usuario,
    (a) =>
      `<a href="usuarios/usuario.php?id=${a.id_usuario}&desde=administradores" class="enlace-detalle">${escaparHtml(a.nombre)}</a>` +
      (a.esRaiz ? ' <span class="status-chip status-chip--resuelto">Raíz</span>' : ''),
    (a) => escaparHtml(a.email),
    (a) => escaparHtml(a.ci),
    (a) => a.fechaAlta,
    (a) => `<span class="status-chip status-chip--${CHIP_ESTADO_USUARIO[a.estado]}">${escaparHtml(a.estado)}</span>`,
    generarBotonesGestion,
  ];

  async function cargarAdministradores() {
    const filtros = new URLSearchParams({ accion: 'administradores', texto: document.getElementById('filtroTexto').value.trim() });
    administradores = await cargarTabla('tablaAdmins', `${API_USUARIOS}?${filtros}`, CELDAS, 'No hay administradores con esos filtros.');
  }

  // RF-ADM-02: los candidatos al alta son los usuarios activos sin rol de gestión, identificados por ID y nombre
  async function cargarCandidatos() {
    const select = document.getElementById('altaUsuario');
    try {
      const usuarios = (await llamarApi(`${API_USUARIOS}?accion=listar&rol=vecino`)).filter((u) => u.estado === 'Activo');
      select.innerHTML = usuarios.length
        ? usuarios.map((u) => `<option value="${u.id_usuario}">#${u.id_usuario} · ${escaparHtml(u.nombre)} (${escaparHtml(u.email)})</option>`).join('')
        : '<option value="">No hay usuarios disponibles</option>';
    } catch (error) {
      select.innerHTML = `<option value="">${escaparHtml(error.message)}</option>`;
    }
  }

  async function revocarRol(a) {
    const confirmado = await confirmar(
      { titulo: 'Revocar rol', boton: 'Revocar rol', peligro: true },
      `${a.nombre} deja de ser administrador y sigue usando el sistema como vecino.`
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'DELETE', { idUsuario: a.id_usuario });
      cargarAdministradores();
      cargarCandidatos();
    } catch (error) {
      alert('No se pudo revocar el rol: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formFiltroAdmins').addEventListener('submit', (e) => {
      e.preventDefault();
      cargarAdministradores();
    });

    document.getElementById('tablaAdmins').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-accion="revocar"]');
      if (!btn) return;
      revocarRol(administradores.find((a) => String(a.id_usuario) === btn.dataset.id));
    });

    // el alta sigue en el formulario del usuario, con el rol de administrador ya elegido, para completar su CI y carné
    if (esRaiz) {
      document.getElementById('formAltaAdmin').addEventListener('submit', (e) => {
        e.preventDefault();
        const idUsuario = document.getElementById('altaUsuario').value;
        window.location.href = `usuarios/modificar.php?id=${idUsuario}&desde=administradores&rol=administrador`;
      });
      cargarCandidatos();
    }

    cargarAdministradores();
  });
})();
