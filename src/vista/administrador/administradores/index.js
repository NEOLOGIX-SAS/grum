(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const esRaiz = document.body.dataset.esRaiz === '1';
  // estado de la tabla: sus filas cargadas sirven para revocar el rol
  let tabla;

  // RF-ADM-01 y RF-ADM-03: solo el raíz modifica a otros administradores y les revoca el rol; a él nadie lo modifica ni le revoca el rol
  function generarBotonesGestion(a) {
    if (!esRaiz || a.esRaiz) return '—';
    return `<div class="acciones-tabla">
      <a href="../usuarios/modificar.php?id=${a.id_usuario}&desde=administradores" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a>
      ${generarBotonAccion('revocar', a.id_usuario, 'Revocar rol')}
    </div>`;
  }

  // una función por columna, en el orden de los títulos de administradores.php
  const CELDAS = [
    (a) => a.id_usuario,
    (a) => `<a href="../usuarios/ver.php?id=${a.id_usuario}&desde=administradores" class="enlace-detalle"><strong>${escaparHtml(a.nombre)}</strong></a>` + (a.esRaiz ? ' <span class="status-chip status-chip-resuelto">Raíz</span>' : ''),
    (a) => escaparHtml(a.email),
    (a) => escaparHtml(a.ci),
    (a) => a.fechaAlta,
    (a) => `<span class="status-chip status-chip-${CHIP_ESTADO_USUARIO[a.estado]}">${escaparHtml(a.estado)}</span>`,
    generarBotonesGestion,
  ];

  async function revocarRol(a) {
    const confirmado = await confirmar(
      { titulo: 'Revocar rol', boton: 'Revocar rol', peligro: true },
      `${a.nombre} deja de ser administrador y sigue usando el sistema como vecino.`
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'DELETE', { idUsuario: a.id_usuario });
      recargarTabla('tablaAdmins');
    } catch (error) {
      alert('No se pudo revocar el rol: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    tabla = iniciarBusqueda('tablaAdmins', `${API_USUARIOS}?accion=administradores`, CELDAS, 'No se encontraron administradores.');

    document.getElementById('tablaAdmins').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-accion="revocar"]');
      if (!btn) return;
      revocarRol(tabla.filas.find((a) => String(a.id_usuario) === btn.dataset.id));
    });
  });
})();
