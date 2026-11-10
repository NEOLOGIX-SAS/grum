(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const NOMBRES_ROL = { cuadrillero: 'Cuadrillero', operario: 'Operario' };
  // estado de la tabla: sus filas cargadas sirven para revocar el rol
  let tabla;

  // el carné vencido suspende al empleado (RF-USR-04) y el que vence en 30 días o menos se marca como aviso (RF-USR-02)
  function generarCeldaCarne(e) {
    if (e.diasCarne > 30) return e.vencimientoCarne;
    let aviso = `Vence en ${e.diasCarne} día${e.diasCarne === 1 ? '' : 's'}`;
    if (e.diasCarne === 0) aviso = 'Vence hoy';
    if (e.diasCarne < 0) aviso = 'Vencido';
    return `${e.vencimientoCarne} <span class="status-chip status-chip-revision">${aviso}</span>`;
  }

  // modificar abre el formulario, que al guardar vuelve a esta tabla; revocar deja al empleado solo como vecino (RF-USR-05)
  function generarBotonesGestion(e) {
    return `<div class="acciones-tabla">
      <a href="../usuarios/modificar.php?id=${e.id_usuario}&desde=empleados" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a>
      ${generarBotonAccion('revocar', e.id_usuario, 'Revocar rol')}
    </div>`;
  }

  // una función por columna, en el orden de los títulos de empleados.php
  const CELDAS = [
    (e) => e.id_usuario,
    (e) => `<a href="../usuarios/ver.php?id=${e.id_usuario}&desde=empleados" class="enlace-detalle"><strong>${escaparHtml(e.nombre)}</strong></a>`,
    (e) => escaparHtml(e.ci),
    (e) => NOMBRES_ROL[e.rol],
    (e) => (e.rol === 'cuadrillero' ? (e.estaTrabajando ? 'Sí' : 'No') : '-'),
    (e) => (e.rol === 'operario' ? escaparHtml(e.instalacion) : '-'),
    generarCeldaCarne,
    (e) => `<span class="status-chip status-chip-${CHIP_ESTADO_USUARIO[e.estado]}">${escaparHtml(e.estado)}</span>`,
    generarBotonesGestion,
  ];

  async function revocarRol(e) {
    const confirmado = await confirmar(
      { titulo: 'Revocar rol', boton: 'Revocar rol', peligro: true },
      `${e.nombre} deja de ser ${e.rol} y sigue usando el sistema como vecino.`
    );
    if (!confirmado) return;
    try {
      await enviarJson(`${API_USUARIOS}?accion=rol-gestion`, 'DELETE', { idUsuario: e.id_usuario });
      recargarTabla('tablaEmpleados');
    } catch (error) {
      alert('No se pudo revocar el rol: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    tabla = iniciarBusqueda('tablaEmpleados', `${API_USUARIOS}?accion=empleados`, CELDAS, 'No se encontraron empleados.');

    document.getElementById('tablaEmpleados').addEventListener('click', (evento) => {
      const btn = evento.target.closest('[data-accion="revocar"]');
      if (!btn) return;
      revocarRol(tabla.filas.find((e) => String(e.id_usuario) === btn.dataset.id));
    });
  });
})();
