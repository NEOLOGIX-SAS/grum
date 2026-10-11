'use strict';

// datos de prueba de cuadrillas y rutas, todavía sin conexión a la base
const DATOS_PRUEBA = {
  cuadrillas: [
    { id: 'CU-01', nombre: 'Cuadrilla Centro 1', integrantes: 3, activo: true },
    { id: 'CU-02', nombre: 'Cuadrilla Pocitos 1', integrantes: 4, activo: true },
  ],
  rutas: [
    {
      id: 'RT-01',
      nombre: 'Ruta Pocitos Norte',
      barrio: 'Pocitos',
      idCuadrilla: 'CU-02',
      idCamion: 'CA-02',
      dias: 'Lunes, Miércoles, Viernes',
      activo: true,
    },
  ],
};

// tablas de gestión: chip del estado de un usuario y botones de acción con ícono
const CHIP_ESTADO_USUARIO = { Activo: 'resuelto', Suspendido: 'revision', Eliminado: 'baja' };

const ICONOS_ACCION = {
  modificar: '<path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />',
  suspender: '<circle cx="12" cy="12" r="9" /><path d="M10 9v6M14 9v6" />',
  reactivar: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8" /><path d="M3 3v5h5" />',
  revocar: '<circle cx="9" cy="8" r="3.2" /><path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" /><path d="M16 11h6" />',
  eliminar: '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
};

const generarIconoAccion = (accion) =>
  `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">${ICONOS_ACCION[accion]}</svg>`;

const generarBotonAccion = (accion, id, titulo, clase = '') =>
  `<button type="button" class="icon-btn${clase}" data-accion="${accion}" data-id="${id}" title="${titulo}" aria-label="${titulo}">${generarIconoAccion(accion)}</button>`;

// estados de la incidencia: clase del chip y paso de la barra de avance
const CLASE_ESTADO = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: '' };
const PASO_ESTADO = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };
const estaPendiente = (inc) => inc.estado === 'Abierta' || inc.estado === 'En curso';

function formatearTiempo(minutos) {
  if (minutos === null) return '';
  if (minutos < 60) return `${minutos} min`;
  if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
  return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
}

function generarTarjetaIncidencia(inc, conAccionesAdmin) {
  const paso = PASO_ESTADO[inc.estado] || 0;
  const tiempo = inc.minutos === null ? '' : ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${formatearTiempo(inc.minutos)}`;
  const resolucion = inc.fechaResolucion ? ` · resuelta el ${escaparHtml(inc.fechaResolucion)}` : '';
  // el administrador solo puede cancelar incidencias abiertas o en curso (RF-INC-02)
  const acciones =
    conAccionesAdmin && estaPendiente(inc)
      ? `<div class="incident-card__admin-actions">
           <button type="button" class="btn btn--ghost" data-cancelar="${inc.id}">Cancelar incidencia</button>
         </div>`
      : '';

  return `
    <article class="incident-card">
      <div class="incident-card__top">
        <div>
          <div class="incident-card__type">${escaparHtml(inc.motivo)}</div>
          <div class="incident-card__meta">#${inc.id} · Contenedor ${inc.idContenedor} · ${escaparHtml(inc.fecha)}${resolucion}${tiempo}</div>
        </div>
        <span class="status-chip status-chip--${CLASE_ESTADO[inc.estado] ?? ''}">${escaparHtml(inc.estado)}</span>
      </div>
      <p class="incident-card__desc">${escaparHtml(inc.descripcion)}</p>
      <div class="status-track" aria-hidden="true">
        <span class="status-track__step ${paso >= 1 ? 'is-done' : ''}"></span>
        <span class="status-track__step ${paso >= 2 ? 'is-done' : ''}"></span>
        <span class="status-track__step ${paso >= 3 ? 'is-done' : ''}"></span>
      </div>
      ${acciones}
    </article>`;
}
