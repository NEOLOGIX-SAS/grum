// ===========================================================
// GRUM — Panel de Cuadrillero (Fix Menú, Modo Oscuro y BD)
// ===========================================================

(function () {
  'use strict';

  // Endpoints de tu API / Base de Datos
  const API_URL = '/api/cuadrilla';

  // Estado local sincronizado con la BD
  const state = {
    crewUser: null,
 assignedIncidents: [],
 containers: []
  };

  // --- 1. CONTROL DEL MENÚ DESPLEGABLE Y MODO OSCURO ---

  function initUIControls() {
    // --- MODO OSCURO ---
    const themeBtn = document.getElementById('toggle-theme') || document.querySelector('.theme-toggle-btn');

    // Cargar preferencia guardada
    if (localStorage.getItem('grum_theme') === 'dark') {
      document.body.classList.add('dark-theme');
    }

    if (themeBtn) {
      themeBtn.addEventListener('click', (e) => {
        e.preventDefault();
        document.body.classList.toggle('dark-theme');
        const isDark = document.body.classList.contains('dark-theme');
        localStorage.setItem('grum_theme', isDark ? 'dark' : 'light');
      });
    }

    // --- MENÚ LATERAL DESPLEGABLE (Móvil) ---
    const mobileToggle = document.getElementById('sidebarMobileToggle') || document.querySelector('.dash__mobile-toggle');
    const sidebar = document.getElementById('dashSidebar') || document.querySelector('.dash__sidebar');
    const overlay = document.getElementById('dashOverlay') || document.querySelector('.dash__overlay');

    if (mobileToggle && sidebar) {
      mobileToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = sidebar.classList.toggle('is-open');
        if (overlay) overlay.classList.toggle('is-visible', isOpen);
        mobileToggle.setAttribute('aria-expanded', isOpen);
      });
    }

    // Cerrar menú al hacer clic en el fondo oscuro (Overlay)
    if (overlay && sidebar) {
      overlay.addEventListener('click', () => {
        sidebar.classList.remove('is-open');
        overlay.classList.remove('is-visible');
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
      });
    }

    // --- BOTÓN COLAPSAR MENÚ (Escritorio) ---
    const collapseBtn = document.getElementById('sidebarCollapseBtn') || document.querySelector('.dash__collapse-btn');
    if (collapseBtn && sidebar) {
      collapseBtn.addEventListener('click', () => {
        const isCollapsed = sidebar.classList.toggle('is-collapsed');
        collapseBtn.setAttribute('aria-expanded', !isCollapsed);
      });
    }

    // --- MENÚ MI CUENTA (Header Dropdown) ---
    const accountTrigger = document.getElementById('accountTrigger') || document.querySelector('.account-menu__trigger');
    const accountDrop = document.getElementById('accountDrop') || document.querySelector('.account-menu__drop');

    if (accountTrigger && accountDrop) {
      accountTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = accountDrop.classList.toggle('is-visible');
        accountTrigger.setAttribute('aria-expanded', isOpen);
      });

      document.addEventListener('click', () => {
        accountDrop.classList.remove('is-visible');
        if (accountTrigger) accountTrigger.setAttribute('aria-expanded', 'false');
      });
    }
  }

  // --- 2. CARGA DE DATOS DESDE LA BASE DE DATOS ---

  async function loadDataFromDB() {
    try {
      // Perfil
      const userRes = await fetch(`${API_URL}/perfil.php`);
      if (userRes.ok) {
        state.crewUser = await userRes.json();
        updateUserUI();
      }

      // Incidencias
      const incRes = await fetch(`${API_URL}/incidencias.php`);
      if (incRes.ok) {
        state.assignedIncidents = await incRes.json();
        renderIncidents();
        renderDashboard();
      }

      // Contenedores
      const contRes = await fetch(`${API_URL}/contenedores.php`);
      if (contRes.ok) {
        state.containers = await contRes.json();
        renderContainers();
        renderDashboard();
      }

      // Ruta
      const routeRes = await fetch(`${API_URL}/ruta.php`);
      if (routeRes.ok) {
        const routeData = await routeRes.json();
        renderRoute(routeData);
      }

    } catch (error) {
      console.error('Error cargando datos de la BD:', error);
    }
  }

  function updateUserUI() {
    if (!state.crewUser) return;
    const name = state.crewUser.nombre || 'Cuadrilla';

    const greetName = document.getElementById('greetName');
    const headerName = document.getElementById('headerName');
    const sidebarName = document.getElementById('sidebarName');

    if (greetName) greetName.textContent = name;
    if (headerName) headerName.textContent = name;
    if (sidebarName) sidebarName.textContent = name;
  }

  // --- 3. RENDERS Y NAVEGACIÓN ENTRE VISTAS ---

  function renderDashboard() {
    const grid = document.getElementById('statsGrid');
    if (!grid) return;

    const pending = state.assignedIncidents.filter(i => i.estado !== 'resuelto').length;
    const resolved = state.assignedIncidents.filter(i => i.estado === 'resuelto').length;

    grid.innerHTML = `
    <div class="stat-card">
    <div class="stat-card__label">Incidencias Asignadas</div>
    <div class="stat-card__value is-accent">${pending}</div>
    </div>
    <div class="stat-card">
    <div class="stat-card__label">Incidencias Resueltas</div>
    <div class="stat-card__value">${resolved}</div>
    </div>
    <div class="stat-card">
    <div class="stat-card__label">Contenedores en Ruta</div>
    <div class="stat-card__value">${state.containers.length}</div>
    </div>
    `;

    const preview = document.getElementById('dashboardIncidentsPreview');
    if (preview) {
      preview.innerHTML = state.assignedIncidents
      .filter(i => i.estado !== 'resuelto')
      .map(inc => incidentCardHtml(inc, false))
      .join('');
    }
  }

  function incidentCardHtml(inc, canEdit) {
    const actionSelect = canEdit ? `
    <div class="incident-card__admin-actions">
    <label style="font-size:0.85rem;">Estado:</label>
    <select data-crew-status="${inc.id}">
    <option value="recibido" ${inc.estado === 'recibido' ? 'selected' : ''}>Recibido</option>
    <option value="revision" ${inc.estado === 'revision' ? 'selected' : ''}>En Curso</option>
    <option value="resuelto" ${inc.estado === 'resuelto' ? 'selected' : ''}>Resuelto</option>
    </select>
    </div>
    ` : '';

    return `
    <article class="incident-card">
    <div class="incident-card__top">
    <div>
    <div class="incident-card__type">${inc.tipo}</div>
    <div class="incident-card__meta">${inc.barrio || ''} · ${inc.direccion || ''} · ID: ${inc.id}</div>
    </div>
    <span class="status-chip status-chip--${inc.estado}">${inc.estado}</span>
    </div>
    <p class="incident-card__desc">${inc.descripcion || ''}</p>
    ${actionSelect}
    </article>
    `;
  }

  function renderIncidents() {
    const list = document.getElementById('crewIncidentList');
    const empty = document.getElementById('incidentEmpty');
    const badge = document.getElementById('incidentsBadge');

    if (!list) return;

    const pending = state.assignedIncidents.filter(i => i.estado !== 'resuelto').length;
    if (badge) badge.textContent = pending;

    if (!state.assignedIncidents.length) {
      list.innerHTML = '';
      if (empty) empty.classList.add('is-visible');
      return;
    }
    if (empty) empty.classList.remove('is-visible');

    list.innerHTML = state.assignedIncidents.map(inc => incidentCardHtml(inc, true)).join('');

    // Cambio de estado directo a la BD
    list.querySelectorAll('[data-crew-status]').forEach(select => {
      select.addEventListener('change', async () => {
        const id = select.dataset.crewStatus;
        const nuevoEstado = select.value;

        try {
          const res = await fetch(`${API_URL}/incidencias.php`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, estado: nuevoEstado })
          });

          if (res.ok) {
            const inc = state.assignedIncidents.find(i => String(i.id) === String(id));
            if (inc) inc.estado = nuevoEstado;
            renderIncidents();
            renderDashboard();
          }
        } catch (err) {
          console.error('Error al actualizar estado en BD:', err);
        }
      });
    });
  }

  function renderRoute(routeData) {
    const container = document.getElementById('routeDetails');
    if (!container || !routeData) return;

    container.innerHTML = `
    <h3>Detalles de la Ruta Asignada</h3>
    <br>
    <p><strong>Ruta:</strong> ${routeData.nombre}</p>
    <p><strong>Camión:</strong> ${routeData.camion}</p>
    <p><strong>Destino:</strong> ${routeData.destino}</p>
    `;
  }

  function renderContainers() {
    const tbody = document.getElementById('pickupTableBody');
    if (!tbody) return;

    tbody.innerHTML = state.containers.map(c => `
    <tr>
    <td><strong>${c.codigo}</strong></td>
    <td>${c.direccion}</td>
    <td>${c.ultima_recogida || 'Sin registrar'}</td>
    <td><span class="status-chip status-chip--resuelto">${c.estado}</span></td>
    </tr>
    `).join('');
  }

  function initPickupForm() {
    const form = document.getElementById('pickupForm');
    const success = document.getElementById('pickupSuccess');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const codigo = document.getElementById('p-container-id').value.trim().toUpperCase();
      const estado = document.getElementById('p-status').value;

      try {
        const res = await fetch(`${API_URL}/contenedores.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ codigo, estado })
        });

        if (res.ok) {
          if (success) {
            success.classList.add('is-visible');
            setTimeout(() => success.classList.remove('is-visible'), 3000);
          }
          form.reset();
                          loadDataFromDB();
        }
      } catch (err) {
        console.error('Error al guardar recolección:', err);
      }
    });
  }

  function initNav() {
    const buttons = document.querySelectorAll('.dash__nav-item');
    const views = document.querySelectorAll('.view');
    const sidebar = document.getElementById('dashSidebar') || document.querySelector('.dash__sidebar');
    const overlay = document.getElementById('dashOverlay') || document.querySelector('.dash__overlay');

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const viewName = btn.dataset.view;
        buttons.forEach((b) => b.classList.toggle('is-active', b.dataset.view === viewName));
        views.forEach((v) => v.classList.toggle('is-active', v.dataset.view === viewName));

        // Cerrar sidebar en dispositivos móviles al seleccionar una sección
        if (window.innerWidth <= 860 && sidebar) {
          sidebar.classList.remove('is-open');
          if (overlay) overlay.classList.remove('is-visible');
        }
      });
    });
  }

  // --- INICIALIZACIÓN GENERAL ---
  document.addEventListener('DOMContentLoaded', () => {
    initUIControls();
    initNav();
    initPickupForm();
    loadDataFromDB();
  });
})();
