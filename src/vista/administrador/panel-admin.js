'use strict';

// datos de prueba de cuadrillas y rutas, todavía sin conexión a la base
const datosPrueba = {
  crews: [
    { id: 'CU-01', name: 'Cuadrilla Centro 1', members: 3, active: true },
    { id: 'CU-02', name: 'Cuadrilla Pocitos 1', members: 4, active: true },
  ],
  routes: [
    {
      id: 'RT-01',
      name: 'Ruta Pocitos Norte',
      barrio: 'Pocitos',
      crewId: 'CU-02',
      truckId: 'CA-02',
      days: 'Lunes, Miércoles, Viernes',
      active: true,
    },
  ],
};

// estados de la incidencia: clase del chip y paso de la barra de avance
const claseEstado = { Abierta: 'recibido', 'En curso': 'revision', Resuelta: 'resuelto', Cancelada: '' };
const pasoEstado = { Abierta: 1, 'En curso': 2, Resuelta: 3, Cancelada: 0 };
const estaPendiente = (inc) => inc.estado === 'Abierta' || inc.estado === 'En curso';

function formatoTiempo(minutos) {
  if (minutos === null) return '';
  if (minutos < 60) return `${minutos} min`;
  if (minutos < 1440) return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
  return `${Math.floor(minutos / 1440)} d ${Math.floor((minutos % 1440) / 60)} h`;
}

function incidentCardHtml(inc, withAdminActions) {
  const paso = pasoEstado[inc.estado] || 0;
  const tiempo = inc.minutos === null ? '' : ` · ${inc.estado === 'Resuelta' ? 'resuelta en' : 'abierta hace'} ${formatoTiempo(inc.minutos)}`;
  const resolucion = inc.fechaResolucion ? ` · resuelta el ${escapeHtml(inc.fechaResolucion)}` : '';
  // el administrador solo puede cancelar incidencias Abiertas o En curso (RF-INC-02)
  const acciones =
    withAdminActions && estaPendiente(inc)
      ? `<div class="incident-card__admin-actions">
           <button type="button" class="btn btn--ghost" data-cancelar="${inc.id}">Cancelar incidencia</button>
         </div>`
      : '';

  return `
    <article class="incident-card">
      <div class="incident-card__top">
        <div>
          <div class="incident-card__type">${escapeHtml(inc.motivo)}</div>
          <div class="incident-card__meta">#${inc.id} · Contenedor ${inc.idContenedor} · ${escapeHtml(inc.fecha)}${resolucion}${tiempo}</div>
        </div>
        <span class="status-chip status-chip--${claseEstado[inc.estado] ?? ''}">${escapeHtml(inc.estado)}</span>
      </div>
      <p class="incident-card__desc">${escapeHtml(inc.descripcion)}</p>
      <div class="status-track" aria-hidden="true">
        <span class="status-track__step ${paso >= 1 ? 'is-done' : ''}"></span>
        <span class="status-track__step ${paso >= 2 ? 'is-done' : ''}"></span>
        <span class="status-track__step ${paso >= 3 ? 'is-done' : ''}"></span>
      </div>
      ${acciones}
    </article>`;
}
