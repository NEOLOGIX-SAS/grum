// ===========================================================
// GRUM — Mi cuenta · lógica en memoria (sin backend)
// ===========================================================

(function () {
  'use strict';

  // ---------- Estado en memoria ----------
  const state = {
    user: {
      name: 'Vecino1 perez',
      email: 'Vecino1@correo.uy',
      phone: '+598  00 000 000',
      barrio: 'Pocitos',
      address: 'Av. Brasil 2450',
    },
    prefs: {
      email: true,
      whatsapp: true,
      reminder: false,
      newsletter: false,
    },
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
    ],
  };

  let incidentCounter = 1042;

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

  // ---------- Header / sidebar ----------
  function renderUserSummary() {
    const ini = initials(state.user.name);
    document.getElementById('headerAvatar').textContent = ini;
    document.getElementById('sidebarAvatar').textContent = ini;
    document.getElementById('headerName').textContent = state.user.name;
    document.getElementById('sidebarName').textContent = state.user.name;
    document.getElementById('sidebarBarrio').textContent = state.user.barrio;
    document.getElementById('greetName').textContent = state.user.name.split(' ')[0];
  }

  // ---------- Navegación entre vistas ----------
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

    window.__setActiveView = setActiveView;
  }

  // ---------- Formulario de perfil ----------
  function fillProfileForm() {
    document.getElementById('p-name').value = state.user.name;
    document.getElementById('p-email').value = state.user.email;
    document.getElementById('p-phone').value = state.user.phone;
    document.getElementById('p-barrio').value = state.user.barrio;
    document.getElementById('p-address').value = state.user.address;
  }

  function initProfileForm() {
    const form = document.getElementById('profileForm');
    const success = document.getElementById('profileSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      state.user.name = document.getElementById('p-name').value.trim() || state.user.name;
      state.user.email = document.getElementById('p-email').value.trim();
      state.user.phone = document.getElementById('p-phone').value.trim();
      state.user.barrio = document.getElementById('p-barrio').value;
      state.user.address = document.getElementById('p-address').value.trim();

      renderUserSummary();
      showSuccess(success);
    });
  }

  // ---------- Preferencias ----------
  function fillPrefsForm() {
    document.getElementById('pref-email').checked = state.prefs.email;
    document.getElementById('pref-whatsapp').checked = state.prefs.whatsapp;
    document.getElementById('pref-reminder').checked = state.prefs.reminder;
    document.getElementById('pref-newsletter').checked = state.prefs.newsletter;
  }



  function toggleDarkMode() {
  document.body.classList.toggle('dark-mode');
  localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

document.addEventListener('DOMContentLoaded', () => {
  if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
  }
  document.getElementById('toggle-theme').addEventListener('click', toggleDarkMode);
});

  function initPrefsForm() {
    const form = document.getElementById('prefsForm');
    const success = document.getElementById('prefsSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      state.prefs.email = document.getElementById('pref-email').checked;
      state.prefs.whatsapp = document.getElementById('pref-whatsapp').checked;
      state.prefs.reminder = document.getElementById('pref-reminder').checked;
      state.prefs.newsletter = document.getElementById('pref-newsletter').checked;
      showSuccess(success);
    });
  }

  // ---------- Incidencias ----------
  function renderIncidents() {
    const list = document.getElementById('incidentList');
    const empty = document.getElementById('incidentEmpty');
    const badge = document.getElementById('navBadge');

    badge.textContent = state.incidents.length;

    if (!state.incidents.length) {
      list.innerHTML = '';
      empty.classList.add('is-visible');
      return;
    }

    empty.classList.remove('is-visible');

    list.innerHTML = state.incidents
      .slice()
      .reverse()
      .map((inc) => {
        const step = statusStepIndex(inc.status);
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
        </article>`;
      })
      .join('');
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function initIncidentForm() {
    const form = document.getElementById('incidentForm');
    const success = document.getElementById('incidentSuccess');

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      incidentCounter += 1;

      const newIncident = {
        id: `INC-${incidentCounter}`,
        type: document.getElementById('i-type').value,
        barrio: escapeHtml(document.getElementById('i-barrio').value.trim()),
        address: escapeHtml(document.getElementById('i-address').value.trim()),
        description: escapeHtml(document.getElementById('i-description').value.trim()),
        date: new Date().toLocaleDateString('es-UY'),
        status: 'recibido',
      };

      state.incidents.push(newIncident);
      renderIncidents();
      showSuccess(success);
      form.reset();

      window.setTimeout(() => window.__setActiveView('incidencias'), 900);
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
      window.location.href = 'index.html';
    });
  }

  // ---------- Menú móvil (reutiliza el header de la landing) ----------
  function initMobileNav() {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('nav');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', () => {
      const isOpen = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });
  }

  // ---------- Init ----------
  document.addEventListener('DOMContentLoaded', () => {
    renderUserSummary();
    fillProfileForm();
    fillPrefsForm();
    renderIncidents();

    initNav();
    initProfileForm();
    initPrefsForm();
    initIncidentForm();
    initAccountMenu();
    initMobileNav();
  });
})();
