(function () {
  'use strict';

  // empleados (RF-USR-02, RF-USR-05, RF-CUA-02, RF-OPE-02): cuadrilleros y operarios, con su alta, modificación y revocación de rol
  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const API_INSTALACIONES = `${URL_APIS}instalaciones.php`;
  const NOMBRES_ROL = { cuadrillero: 'Cuadrillero', operario: 'Operario' };
  let empleados = [];

  // el carné vencido suspende al empleado (RF-USR-04) y el que vence en 30 días o menos se marca como aviso (RF-USR-02)
  function celdaCarne(e) {
    if (e.diasCarne > 30) return e.vencimientoCarne;
    let aviso = `Vence en ${e.diasCarne} día${e.diasCarne === 1 ? '' : 's'}`;
    if (e.diasCarne === 0) aviso = 'Vence hoy';
    if (e.diasCarne < 0) aviso = 'Vencido';
    return `${e.vencimientoCarne} <span class="status-chip status-chip--revision">${aviso}</span>`;
  }

  // modificar abre el formulario, que al guardar vuelve a esta tabla; revocar deja al empleado solo como vecino (RF-USR-05)
  function botonesGestion(e) {
    return `<div class="acciones-tabla">
      <a href="usuarios/modificar.php?id=${e.id_usuario}&desde=empleados" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${iconoAccion('modificar')}</a>
      ${botonAccion('revocar', e.id_usuario, 'Revocar rol')}
    </div>`;
  }

  // una función por columna, en el orden de los títulos de empleados.php
  const CELDAS = [
    (e) => e.id_usuario,
    (e) => `<a href="usuarios/usuario.php?id=${e.id_usuario}&desde=empleados" class="enlace-detalle">${escapeHtml(e.nombre)}</a>`,
    (e) => escapeHtml(e.email),
    (e) => escapeHtml(e.ci),
    (e) => NOMBRES_ROL[e.rol],
    (e) => (e.rol === 'operario' ? escapeHtml(e.instalacion) : '—'),
    (e) => (e.rol === 'cuadrillero' ? (e.estaTrabajando ? 'Sí' : 'No') : '—'),
    celdaCarne,
    (e) => `<span class="status-chip status-chip--${CHIP_ESTADO_USUARIO[e.estado]}">${escapeHtml(e.estado)}</span>`,
    botonesGestion,
  ];

  async function cargarEmpleados() {
    const filtros = new URLSearchParams({
      accion: 'empleados',
      texto: document.getElementById('filtroTexto').value.trim(),
      rol: document.getElementById('filtroRol').value,
      estaTrabajando: document.getElementById('filtroTrabajando').value,
      idInstalacion: document.getElementById('filtroInstalacion').value,
    });
    empleados = await cargarTabla('tablaEmpleados', `${API_USUARIOS}?${filtros}`, CELDAS, 'No hay empleados con esos filtros.');
  }

  // el filtro ofrece todas las instalaciones: un operario puede pertenecer a una que hoy esté fuera de servicio
  async function cargarInstalaciones() {
    try {
      const instalaciones = await llamarApi(API_INSTALACIONES);
      document.getElementById('filtroInstalacion').insertAdjacentHTML(
        'beforeend',
        instalaciones.map((i) => `<option value="${i.id}">#${i.id} · ${escapeHtml(i.nombre)}</option>`).join('')
      );
    } catch (err) {
      console.error(err);
    }
  }

  async function revocarRol(e) {
    const confirmado = await confirmar(
      { titulo: 'Revocar rol', boton: 'Revocar rol', peligro: true },
      `${e.nombre} deja de ser ${e.rol} y sigue usando el sistema como vecino.`
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'DELETE', { idUsuario: e.id_usuario });
      cargarEmpleados();
    } catch (err) {
      alert('No se pudo revocar el rol: ' + err.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formFiltroEmpleados').addEventListener('submit', (ev) => {
      ev.preventDefault();
      cargarEmpleados();
    });

    document.getElementById('tablaEmpleados').addEventListener('click', (ev) => {
      const btn = ev.target.closest('[data-accion="revocar"]');
      if (!btn) return;
      revocarRol(empleados.find((e) => String(e.id_usuario) === btn.dataset.id));
    });

    cargarInstalaciones();
    cargarEmpleados();
  });
})();
