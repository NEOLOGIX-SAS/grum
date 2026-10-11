(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleUsuario');
  const NOMBRES_ROL = { vecino: 'Vecino', administrador: 'Administrador', cuadrillero: 'Cuadrillero', operario: 'Operario' };
  const SIN_DATOS = 'Sin datos';

  // cada bloque es una lista de pares título y valor; un dato que no existe se muestra como "sin datos"
  function llenarDatos(id, pares) {
    elegir(id).innerHTML = pares.map(([titulo, valor]) => `<div><dt>${titulo}</dt><dd>${valor ?? SIN_DATOS}</dd></div>`).join('');
  }

  const generarChipEstado = (estado) => `<span class="status-chip status-chip--${CHIP_ESTADO_USUARIO[estado]}">${escaparHtml(estado)}</span>`;

  // fecha de la última modificación y quién la hizo: el propio usuario o un administrador
  const describirCambio = (fecha, idModificador, modificador) =>
    fecha ? `${fecha} por ${escaparHtml(modificador)} (#${idModificador})` : 'Sin modificaciones';

  // RF-USR-04: el carné vencido suspende al empleado; RF-USR-02: aviso si vence dentro de 30 días
  function generarDetalleCarne(u) {
    if (u.carneVencido) return `${u.vencimientoCarne} <span class="status-chip status-chip--baja">Vencido</span>`;
    if (u.advertenciaCarne) return `${u.vencimientoCarne} <span class="status-chip status-chip--revision">${escaparHtml(u.advertenciaCarne)}</span>`;
    return u.vencimientoCarne;
  }

  const formatearRol = (rol, esRaiz) => NOMBRES_ROL[rol] + (esRaiz ? ' (raíz)' : '');

  const CELDAS_ROLES = [
    (r) => formatearRol(r.rol, r.esRaiz),
    (r) => r.fechaAlta ?? SIN_DATOS,
    (r) => r.fechaBaja ?? SIN_DATOS,
    (r) => r.estado ?? SIN_DATOS,
  ];

  // todos los roles del sistema en orden fijo: vecino es el rol base de toda cuenta (RF-USR-05) y los de gestión salen del historial
  function obtenerFilasRoles(u) {
    const vecino = { rol: 'vecino', fechaAlta: u.fechaCreacion, fechaBaja: u.fechaBaja, estado: u.fechaBaja ? 'Dado de baja' : 'Vigente' };
    const gestion = ['administrador', 'cuadrillero', 'operario'].map((rol) => {
      const r = u.roles.find((x) => x.rol === rol);
      return r ? { ...r, estado: r.fechaBaja ? 'Revocado' : 'Vigente' } : { rol };
    });
    return [vecino, ...gestion];
  }

  function mostrar(u) {
    llenarDatos('datosCuenta', [
      ['Nombre', escaparHtml(u.nombre)],
      ['Email', escaparHtml(u.email)],
      ['Estado', generarChipEstado(u.estado)],
      ['ID', u.id_usuario],
      ['Fecha de creación', u.fechaCreacion],
      ['Último acceso', u.ultimoAcceso ?? 'Nunca inició sesión'],
      ['Fecha de baja', u.fechaBaja],
      ['Cambio de contraseña pendiente', u.cambio_clave_pendiente ? 'Sí' : 'No'],
    ]);

    elegir('bloqueEmpleado').hidden = !u.esEmpleado;
    if (u.esEmpleado) llenarDatos('datosEmpleado', [['CI', escaparHtml(u.ci)], ['Vencimiento del carné de salud', generarDetalleCarne(u)]]);

    const vigente = u.roles.find((r) => !r.fechaBaja);
    const datosRol = [
      ['Rol actual', u.rolGestion ? formatearRol(u.rolGestion, u.esRaiz) : 'Ninguno, solo vecino'],
      ['Desde', vigente?.fechaAlta],
    ];
    if (u.rolGestion === 'cuadrillero') datosRol.push(['Está trabajando', u.estaTrabajando ? 'Sí' : 'No']);
    if (u.rolGestion === 'operario') datosRol.push(['Instalación', `#${u.idInstalacion} · ${escaparHtml(u.instalacion)}`]);
    llenarDatos('datosRol', datosRol);
    llenarTabla('tablaRoles', obtenerFilasRoles(u), CELDAS_ROLES, SIN_DATOS);

    const cambios = [['Datos de la cuenta', describirCambio(u.cuentaModificada, u.idModificadorCuenta, u.modificadorCuenta)]];
    if (u.esEmpleado) cambios.push(['Datos de empleado', describirCambio(u.empleadoModificado, u.idModificadorEmpleado, u.modificadorEmpleado)]);
    if (u.rolGestion === 'operario') cambios.push(['Instalación del operario', describirCambio(u.operarioModificado, u.idModificadorOperario, u.modificadorOperario)]);
    llenarDatos('datosCambios', cambios);

    // igual que en la tabla: el raíz y los usuarios eliminados no se modifican
    if (!u.esRaiz && u.estado !== 'Eliminado') {
      elegir('accionesDetalle').insertAdjacentHTML(
        'afterbegin',
        `<a href="modificar.php?id=${u.id_usuario}&desde=${vista.dataset.origen}" class="btn btn--accent">Modificar</a>`
      );
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      mostrar(await llamarApi(`${API_USUARIOS}?accion=detalle&id=${vista.dataset.id}`));
    } catch (error) {
      elegir('detalleAviso').textContent = error.message;
    }
  });
})();
