(function () {
  'use strict';

  // detalle de un usuario (RF-USR-01 a RF-USR-05, RF-ADM-02, RF-CUA-01, RF-OPE-01): cuenta, datos de empleado, rol con su historial y registro de cambios
  const apiUsuarios = `${urlApis}usuarios.php`;
  const elegir = (id) => document.getElementById(id);
  const vista = elegir('detalleUsuario');
  const nombresRol = { vecino: 'Vecino', administrador: 'Administrador', cuadrillero: 'Cuadrillero', operario: 'Operario' };
  const sinDatos = 'Sin datos';

  // cada bloque es una lista de pares título y valor; un dato que no existe se muestra como "sin datos"
  function llenarDatos(id, pares) {
    elegir(id).innerHTML = pares.map(([titulo, valor]) => `<div><dt>${titulo}</dt><dd>${valor ?? sinDatos}</dd></div>`).join('');
  }

  const chipEstado = (estado) => `<span class="status-chip status-chip--${chipEstadoUsuario[estado]}">${escapeHtml(estado)}</span>`;

  // fecha de la última modificación y quién la hizo: el propio usuario o un administrador
  const cambio = (fecha, idModificador, modificador) =>
    fecha ? `${fecha} por ${escapeHtml(modificador)} (#${idModificador})` : 'Sin modificaciones';

  // RF-USR-04: el carné vencido suspende al empleado; RF-USR-02: aviso si vence dentro de 30 días
  function carne(u) {
    if (u.carneVencido) return `${u.vencimientoCarne} <span class="status-chip status-chip--baja">Vencido</span>`;
    if (u.advertenciaCarne) return `${u.vencimientoCarne} <span class="status-chip status-chip--revision">${escapeHtml(u.advertenciaCarne)}</span>`;
    return u.vencimientoCarne;
  }

  const textoRol = (rol, esRaiz) => nombresRol[rol] + (esRaiz ? ' (raíz)' : '');

  const celdasRoles = [
    (r) => textoRol(r.rol, r.esRaiz),
    (r) => r.fechaAlta ?? sinDatos,
    (r) => r.fechaBaja ?? sinDatos,
    (r) => r.estado ?? sinDatos,
  ];

  // todos los roles del sistema en orden fijo: vecino es el rol base de toda cuenta (RF-USR-05) y los de gestión salen del historial
  function filasRoles(u) {
    const vecino = { rol: 'vecino', fechaAlta: u.fechaCreacion, fechaBaja: u.fechaBaja, estado: u.fechaBaja ? 'Dado de baja' : 'Vigente' };
    const gestion = ['administrador', 'cuadrillero', 'operario'].map((rol) => {
      const r = u.roles.find((x) => x.rol === rol);
      return r ? { ...r, estado: r.fechaBaja ? 'Revocado' : 'Vigente' } : { rol };
    });
    return [vecino, ...gestion];
  }

  function mostrar(u) {
    llenarDatos('datosCuenta', [
      ['Nombre', escapeHtml(u.nombre)],
      ['Email', escapeHtml(u.email)],
      ['Estado', chipEstado(u.estado)],
      ['ID', u.id_usuario],
      ['Fecha de creación', u.fechaCreacion],
      ['Último acceso', u.ultimoAcceso ?? 'Nunca inició sesión'],
      ['Fecha de baja', u.fechaBaja],
      ['Cambio de contraseña pendiente', u.cambio_clave_pendiente ? 'Sí' : 'No'],
    ]);

    elegir('bloqueEmpleado').hidden = !u.esEmpleado;
    if (u.esEmpleado) llenarDatos('datosEmpleado', [['CI', escapeHtml(u.ci)], ['Vencimiento del carné de salud', carne(u)]]);

    const vigente = u.roles.find((r) => !r.fechaBaja);
    const datosRol = [
      ['Rol actual', u.rolGestion ? textoRol(u.rolGestion, u.esRaiz) : 'Ninguno, solo vecino'],
      ['Desde', vigente?.fechaAlta],
    ];
    if (u.rolGestion === 'cuadrillero') datosRol.push(['Está trabajando', u.estaTrabajando ? 'Sí' : 'No']);
    if (u.rolGestion === 'operario') datosRol.push(['Instalación', `#${u.idInstalacion} · ${escapeHtml(u.instalacion)}`]);
    llenarDatos('datosRol', datosRol);
    llenarTabla('tablaRoles', filasRoles(u), celdasRoles, sinDatos);

    const cambios = [['Datos de la cuenta', cambio(u.cuentaModificada, u.idModificadorCuenta, u.modificadorCuenta)]];
    if (u.esEmpleado) cambios.push(['Datos de empleado', cambio(u.empleadoModificado, u.idModificadorEmpleado, u.modificadorEmpleado)]);
    if (u.rolGestion === 'operario') cambios.push(['Instalación del operario', cambio(u.operarioModificado, u.idModificadorOperario, u.modificadorOperario)]);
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
      mostrar(await llamarApi(`${apiUsuarios}?accion=detalle&id=${vista.dataset.id}`));
    } catch (err) {
      elegir('detalleAviso').textContent = err.message;
    }
  });
})();
