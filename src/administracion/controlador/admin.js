// ===========================================================
// GRUM — Panel de administración · lógica en memoria (sin backend)
// ===========================================================

(function () {
  'use strict';

  // ---------- Estado en memoria ----------
  const state = {
    admin: {
      name: 'Administrador GRUM',
    },
    users: [
      { id: 'U-001', name: 'Vecino1 perez', email: 'Vecino1@correo.uy', barrio: 'Pocitos', active: true },
      { id: 'U-002', name: 'Lucía Fernández', email: 'lucia.fernandez@correo.uy', barrio: 'Cordón', active: true },
      { id: 'U-003', name: 'Martín Silva', email: 'martin.silva@correo.uy', barrio: 'Carrasco', active: false },
    ],
    crews: [
      { id: 'CU-01', name: 'Cuadrilla Centro 1', members: 3, active: true },
      { id: 'CU-02', name: 'Cuadrilla Pocitos 1', members: 4, active: true },
    ],
    trucks: [
      { id: 'CA-01', plate: 'SBA 1234', capacity: 12, active: true },
      { id: 'CA-02', plate: 'SBB 5678', capacity: 10, active: true },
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
    incidents: [
      {
        id: 'INC-1042',
        type: 'Contenedor dañado',
        barrio: 'Pocitos',
        address: 'Av. Brasil y Ellauri',
        description: 'El contenedor de la esquina tiene la tapa rota.',
        date: '18/07/2026',
        status: 'resuelto',
      },
      {
        id: 'INC-1043',
        type: 'Recolección no realizada',
        barrio: 'Cordón',
        address: 'Constituyente y Yaguarón',
        description: 'No pasó el camión en el turno habitual.',
        date: '02/08/2026',
        status: 'revision',
      },
      {
        id: 'INC-1044',
        type: 'Residuos en la vía pública',
        barrio: 'Carrasco',
        address: 'Rambla República de México',
        description: 'Bolsas rotas y residuos esparcidos en la vereda.',
        date: '04/08/2026',
        status: 'recibido',
      },
    ],
  };

  let userCounter = 3;
  let crewCounter = 2;
  let truckCounter = 2;
  let routeCounter = 1;

  // ---------- Utilidades ----------
  function initials(name) {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((w) => w[0].toUpperCase())
      .join('');
  }

  function showSuccess(el) {
    el.classList.add('is-visible');
    window.clearTimeout(el._hideTimer);
    el._hideTimer = window.setTimeout(() => el.classList.remove('is-visible'), 3200);
  }

  function statusLabel(status) {
    return { recibido: 'Recibido', revision: 'En revisión', resuelto: 'Resuelto' }[status] || status;
  }

  function statusStepIndex(status) {
    return { recibido: 1, revision: 2, resuelto: 3 }[status] || 1;
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  // ---------- Header / sidebar ----------
  function renderAdminSummary() {
    const ini = initials(state.admin.name);
    document.getElementById('headerAvatar').textContent = ini;
    document.getElementById('sidebarAvatar').textContent = ini;
    document.getElementById('headerName').textContent = state.admin.name;
    document.getElementById('sidebarName').textContent = state.admin.name;
    document.getElementById('greetName').textContent = state.admin.name.split(' ')[0];
  }

  // ---------- Navegación entre vistas principales ----------
  function initNav() {
    const buttons = document.querySelectorAll('.dash__nav-item');
    const views = document.querySelectorAll('.view');

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => setActiveView(btn.dataset.view));
    });

    function setActiveView(name) {
      buttons.forEach((b) => b.classList.toggle('is-active', b.dataset.view === name));
      views.forEach((v) => v.classList.toggle('is-active', v.dataset.view === name));
    }
  }

  // ---------- Sub-navegación (Rutas y flota) ----------
  function initSubNav() {
    const subtabs = document.querySelectorAll('.subtab');
    const subviews = document.querySelectorAll('.subview');

    subtabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        subtabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        subviews.forEach((v) => v.classList.toggle('is-active', v.dataset.subview === tab.dataset.subview));
      });
    });
  }

  // ---------- Dashboard ----------
  function renderDashboard() {
    const grid = document.getElementById('statsGrid');
    const activeUsers = state.users.filter((u) => u.active).length;
    const activeCrews = state.crews.filter((c) => c.active).length;
    const activeTrucks = state.trucks.filter((t) => t.active).length;
    const activeRoutes = state.routes.filter((r) => r.active).length;
    const pendingIncidents = state.incidents.filter((i) => i.status !== 'resuelto').length;
    const resolvedIncidents = state.incidents.filter((i) => i.status === 'resuelto').length;

    const cards = [
      { label: 'Usuarios activos', value: activeUsers },
      { label: 'Cuadrillas activas', value: activeCrews },
      { label: 'Camiones activos', value: activeTrucks },
      { label: 'Rutas activas', value: activeRoutes },
      { label: 'Incidencias pendientes', value: pendingIncidents, accent: pendingIncidents > 0 },
      { label: 'Incidencias resueltas', value: resolvedIncidents },
    ];

    grid.innerHTML = cards
      .map(
        (c) => `
        <div class="stat-card">
          <div class="stat-card__label">${c.label}</div>
          <div class="stat-card__value${c.accent ? ' is-accent' : ''}">${c.value}</div>
        </div>`
      )
      .join('');

    const preview = document.getElementById('dashboardIncidentPreview');
    const latest = state.incidents.slice().reverse().slice(0, 3);
    preview.innerHTML = latest.map((inc) => incidentCardHtml(inc, false)).join('');
  }

  // ---------- Usuarios ----------
  function renderUsers() {
    document.getElementById('usersBadge').textContent = state.users.length;

    const body = document.getElementById('usersTableBody');
    body.innerHTML = state.users
      .map(
        (u) => `
        <tr>
          <td>${u.name}</td>
          <td>${u.email}</td>
          <td>${u.barrio}</td>
          <td><span class="status-chip status-chip--${u.active ? 'resuelto' : 'recibido'}">${u.active ? 'Activo' : 'Dado de baja'}</span></td>
          <td>
            <label class="switch">
              <input type="checkbox" data-user-toggle="${u.id}" ${u.active ? 'checked' : ''} />
              <span class="switch__track"></span>
            </label>
          </td>
        </tr>`
      )
      .join('');

    body.querySelectorAll('[data-user-toggle]').forEach((input) => {
      input.addEventListener('change', () => {
        const user = state.users.find((u) => u.id === input.dataset.userToggle);
        if (user) user.active = input.checked;
        renderUsers();
        renderDashboard();
      });
    });
  }

  function initUserForm() {
    const form = document.getElementById('userForm');
    const success = document.getElementById('userSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      userCounter += 1;
      state.users.push({
        id: `U-${String(userCounter).padStart(3, '0')}`,
        name: escapeHtml(document.getElementById('u-name').value.trim()),
        email: escapeHtml(document.getElementById('u-email').value.trim()),
        barrio: escapeHtml(document.getElementById('u-barrio').value.trim()),
        active: true,
      });
      renderUsers();
      renderDashboard();
      showSuccess(success);
      form.reset();
    });
  }

  // ---------- Cuadrillas ----------
  function renderCrews() {
    const list = document.getElementById('crewList');
    list.innerHTML = state.crews
      .map(
        (c) => `
        <div class="entity-row ${c.active ? '' : 'is-inactive'}">
          <div class="entity-row__main">
            <div class="entity-row__title">${c.name}</div>
            <div class="entity-row__meta">${c.id} · ${c.members} integrantes</div>
          </div>
          <div class="entity-row__actions">
            <label class="switch">
              <input type="checkbox" data-crew-toggle="${c.id}" ${c.active ? 'checked' : ''} />
              <span class="switch__track"></span>
            </label>
          </div>
        </div>`
      )
      .join('');

    list.querySelectorAll('[data-crew-toggle]').forEach((input) => {
      input.addEventListener('change', () => {
        const crew = state.crews.find((c) => c.id === input.dataset.crewToggle);
        if (crew) crew.active = input.checked;
        renderCrews();
        renderDashboard();
        fillRouteSelects();
      });
    });
  }

  function initCrewForm() {
    const form = document.getElementById('crewForm');
    const success = document.getElementById('crewSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      crewCounter += 1;
      state.crews.push({
        id: `CU-${String(crewCounter).padStart(2, '0')}`,
        name: escapeHtml(document.getElementById('c-name').value.trim()),
        members: Number(document.getElementById('c-members').value) || 1,
        active: true,
      });
      renderCrews();
      renderDashboard();
      fillRouteSelects();
      showSuccess(success);
      form.reset();
    });
  }

  // ---------- Camiones ----------
  function renderTrucks() {
    const list = document.getElementById('truckList');
    list.innerHTML = state.trucks
      .map(
        (t) => `
        <div class="entity-row ${t.active ? '' : 'is-inactive'}">
          <div class="entity-row__main">
            <div class="entity-row__title">${t.plate}</div>
            <div class="entity-row__meta">${t.id} · ${t.capacity} m³</div>
          </div>
          <div class="entity-row__actions">
            <label class="switch">
              <input type="checkbox" data-truck-toggle="${t.id}" ${t.active ? 'checked' : ''} />
              <span class="switch__track"></span>
            </label>
          </div>
        </div>`
      )
      .join('');

    list.querySelectorAll('[data-truck-toggle]').forEach((input) => {
      input.addEventListener('change', () => {
        const truck = state.trucks.find((t) => t.id === input.dataset.truckToggle);
        if (truck) truck.active = input.checked;
        renderTrucks();
        renderDashboard();
        fillRouteSelects();
      });
    });
  }

  function initTruckForm() {
    const form = document.getElementById('truckForm');
    const success = document.getElementById('truckSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      truckCounter += 1;
      state.trucks.push({
        id: `CA-${String(truckCounter).padStart(2, '0')}`,
        plate: escapeHtml(document.getElementById('t-plate').value.trim().toUpperCase()),
        capacity: Number(document.getElementById('t-capacity').value) || 1,
        active: true,
      });
      renderTrucks();
      renderDashboard();
      fillRouteSelects();
      showSuccess(success);
      form.reset();
    });
  }

  // ---------- Rutas ----------
  function fillRouteSelects() {
    const crewSelect = document.getElementById('r-crew');
    const truckSelect = document.getElementById('r-truck');

    const activeCrews = state.crews.filter((c) => c.active);
    const activeTrucks = state.trucks.filter((t) => t.active);

    crewSelect.innerHTML = activeCrews.length
      ? activeCrews.map((c) => `<option value="${c.id}">${c.name}</option>`).join('')
      : '<option value="" disabled selected>No hay cuadrillas activas</option>';

    truckSelect.innerHTML = activeTrucks.length
      ? activeTrucks.map((t) => `<option value="${t.id}">${t.plate}</option>`).join('')
      : '<option value="" disabled selected>No hay camiones activos</option>';

    const submitBtn = document.querySelector('#routeForm button[type="submit"]');
    submitBtn.disabled = !activeCrews.length || !activeTrucks.length;
  }

  function renderRoutes() {
    const list = document.getElementById('routeList');
    list.innerHTML = state.routes
      .map((r) => {
        const crew = state.crews.find((c) => c.id === r.crewId);
        const truck = state.trucks.find((t) => t.id === r.truckId);
        return `
        <div class="entity-row ${r.active ? '' : 'is-inactive'}">
          <div class="entity-row__main">
            <div class="entity-row__title">${r.name}</div>
            <div class="entity-row__meta">
              ${r.barrio} · ${r.days} · ${crew ? crew.name : 'Cuadrilla eliminada'} · ${truck ? truck.plate : 'Camión eliminado'}
            </div>
          </div>
          <div class="entity-row__actions">
            <label class="switch">
              <input type="checkbox" data-route-toggle="${r.id}" ${r.active ? 'checked' : ''} />
              <span class="switch__track"></span>
            </label>
          </div>
        </div>`;
      })
      .join('');

    list.querySelectorAll('[data-route-toggle]').forEach((input) => {
      input.addEventListener('change', () => {
        const route = state.routes.find((r) => r.id === input.dataset.routeToggle);
        if (route) route.active = input.checked;
        renderRoutes();
        renderDashboard();
      });
    });
  }

  function initRouteForm() {
    const form = document.getElementById('routeForm');
    const success = document.getElementById('routeSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const crewId = document.getElementById('r-crew').value;
      const truckId = document.getElementById('r-truck').value;
      if (!crewId || !truckId) {
        alert('Necesitás al menos una cuadrilla y un camión activos antes de crear una ruta.');
        return;
      }

      routeCounter += 1;
      state.routes.push({
        id: `RT-${String(routeCounter).padStart(2, '0')}`,
        name: escapeHtml(document.getElementById('r-name').value.trim()),
        barrio: document.getElementById('r-barrio').value,
        crewId,
        truckId,
        days: escapeHtml(document.getElementById('r-days').value.trim()),
        active: true,
      });
      renderRoutes();
      renderDashboard();
      showSuccess(success);
      form.reset();
      fillRouteSelects();
    });
  }

  // ---------- Incidencias ----------
  function incidentCardHtml(inc, withAdminActions) {
    const step = statusStepIndex(inc.status);
    const adminActions = withAdminActions
      ? `
        <div class="incident-card__admin-actions">
          <label for="status-${inc.id}" style="font-size:0.85rem; color:var(--moss);">Estado:</label>
          <select id="status-${inc.id}" data-incident-status="${inc.id}">
            <option value="recibido" ${inc.status === 'recibido' ? 'selected' : ''}>Recibido</option>
            <option value="revision" ${inc.status === 'revision' ? 'selected' : ''}>En revisión</option>
            <option value="resuelto" ${inc.status === 'resuelto' ? 'selected' : ''}>Resuelto</option>
          </select>
        </div>`
      : '';

    return `
      <article class="incident-card">
        <div class="incident-card__top">
          <div>
            <div class="incident-card__type">${inc.type}</div>
            <div class="incident-card__meta">${inc.barrio}${inc.address ? ' · ' + inc.address : ''} · ${inc.date} · ${inc.id}</div>
          </div>
          <span class="status-chip status-chip--${inc.status}">${statusLabel(inc.status)}</span>
        </div>
        <p class="incident-card__desc">${inc.description}</p>
        <div class="status-track" aria-hidden="true">
          <span class="status-track__step ${step >= 1 ? 'is-done' : ''}"></span>
          <span class="status-track__step ${step >= 2 ? 'is-done' : ''}"></span>
          <span class="status-track__step ${step >= 3 ? 'is-done' : ''}"></span>
        </div>
        ${adminActions}
      </article>`;
  }

  function renderIncidents() {
    const list = document.getElementById('incidentList');
    const empty = document.getElementById('incidentEmpty');
    const badge = document.getElementById('navBadge');

    const pending = state.incidents.filter((i) => i.status !== 'resuelto').length;
    badge.textContent = pending;

    if (!state.incidents.length) {
      list.innerHTML = '';
      empty.classList.add('is-visible');
      return;
    }

    empty.classList.remove('is-visible');

    list.innerHTML = state.incidents
      .slice()
      .reverse()
      .map((inc) => incidentCardHtml(inc, true))
      .join('');

    list.querySelectorAll('[data-incident-status]').forEach((select) => {
      select.addEventListener('change', () => {
        const inc = state.incidents.find((i) => i.id === select.dataset.incidentStatus);
        if (inc) inc.status = select.value;
        renderIncidents();
        renderDashboard();
      });
    });
  }

  // ---------- Menú de cuenta ----------
  function initAccountMenu() {
    const menu = document.getElementById('accountMenu');
    const trigger = document.getElementById('accountTrigger');

    trigger.addEventListener('click', () => {
      const isOpen = menu.classList.toggle('is-open');
      trigger.setAttribute('aria-expanded', String(isOpen));
    });

    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target)) {
        menu.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
      }
    });

    document.getElementById('logoutLink').addEventListener('click', (e) => {
      e.preventDefault();
      window.location.href = '../../inicio/vista/index.php';
    });
  }

  // ---------- Sidebar: colapso a íconos (desktop) ----------
  function initSidebarCollapse() {
    const layout = document.getElementById('dashLayout');
    const sidebar = document.getElementById('dashSidebar');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    if (!layout || !sidebar || !collapseBtn) return;

    function applyCollapsed(isCollapsed) {
      sidebar.classList.toggle('is-collapsed', isCollapsed);
      layout.classList.toggle('is-sidebar-collapsed', isCollapsed);
      document.body.classList.toggle('sidebar-collapsed', isCollapsed);
      collapseBtn.setAttribute('aria-expanded', String(!isCollapsed));
    }

    applyCollapsed(localStorage.getItem('sidebarCollapsed') === 'true');

    collapseBtn.addEventListener('click', () => {
      const isCollapsed = !sidebar.classList.contains('is-collapsed');
      applyCollapsed(isCollapsed);
      localStorage.setItem('sidebarCollapsed', isCollapsed);
    });
  }

  // ---------- Sidebar: panel deslizante con overlay (mobile) ----------
  function initSidebarMobile() {
    const sidebar = document.getElementById('dashSidebar');
    const toggle = document.getElementById('sidebarMobileToggle');
    const overlay = document.getElementById('dashOverlay');
    if (!sidebar || !toggle || !overlay) return;

    function closeSidebar() {
      sidebar.classList.remove('is-open');
      overlay.classList.remove('is-visible');
      toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', () => {
      const isOpen = sidebar.classList.toggle('is-open');
      overlay.classList.toggle('is-visible', isOpen);
      toggle.setAttribute('aria-expanded', String(isOpen));
    });

    overlay.addEventListener('click', closeSidebar);
    sidebar.querySelectorAll('.dash__nav-item').forEach((btn) => {
      btn.addEventListener('click', closeSidebar);
    });
  }

  // ---------- Menú móvil ----------
  function initMobileNav() {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', () => {
      const isOpen = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });
  }

  // ---------- Modo oscuro ----------
  function updateThemeButtonLabel(btn) {
    const isDark = document.body.classList.contains('dark-mode');
    btn.textContent = isDark ? 'Modo claro' : 'Modo oscuro';
  }

  function toggleDarkMode(btn) {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
    updateThemeButtonLabel(btn);
  }

  // ---------- Init ----------
  document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('darkMode') === 'true') {
      document.body.classList.add('dark-mode');
    }
    const themeBtn = document.getElementById('toggle-theme');
    updateThemeButtonLabel(themeBtn);
    themeBtn.addEventListener('click', () => toggleDarkMode(themeBtn));

    renderAdminSummary();

    fillRouteSelects();
    renderDashboard();
    renderUsers();
    renderCrews();
    renderTrucks();
    renderRoutes();
    renderIncidents();

    initNav();
    initSubNav();
    initUserForm();
    initCrewForm();
    initTruckForm();
    initRouteForm();
    initAccountMenu();
    initMobileNav();
    initSidebarCollapse();
    initSidebarMobile();
  });
})();
