/* ===========================================================
   GRUM — script.js
   Menú móvil, header al hacer scroll, reveal on scroll y form.
   =========================================================== */

document.addEventListener('DOMContentLoaded', () => {

  /* ---------- Header con sombra al hacer scroll ---------- */
  const header = document.getElementById('header');
  const onScroll = () => {
    header.classList.toggle('is-scrolled', window.scrollY > 8);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Menú móvil ---------- */
  const nav = document.getElementById('nav');
  const navToggle = document.getElementById('navToggle');

  navToggle.addEventListener('click', () => {
    const isOpen = nav.classList.toggle('is-open');
    navToggle.setAttribute('aria-expanded', String(isOpen));
  });

  nav.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      nav.classList.remove('is-open');
      navToggle.setAttribute('aria-expanded', 'false');
    });
  });

  /* ---------- Reveal on scroll ---------- */
  const revealEls = document.querySelectorAll('[data-reveal]');
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (prefersReducedMotion || !('IntersectionObserver' in window)) {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }
    );

    revealEls.forEach((el) => observer.observe(el));
  }

  // cifras, tipos de residuo y cronograma desde la API de la landing
  const formatoNum = new Intl.NumberFormat('es-UY');
  const chipsTipos = document.getElementById('chipsTipos');
  const cronograma = document.getElementById('cronograma');

  const ponerCifra = (nombre, valor) => {
    document.querySelectorAll(`[data-stat="${nombre}"]`).forEach((el) => {
      el.textContent = valor;
    });
  };

  const crearElemento = (etiqueta, clase, texto) => {
    const el = document.createElement(etiqueta);
    el.className = clase;
    el.textContent = texto;
    return el;
  };

  fetch('../../controlador/inicio/api/landing.php')
    .then((res) => (res.ok ? res.json() : Promise.reject(new Error(res.status))))
    .then((respuesta) => {
      const datos = respuesta.data;
      ponerCifra('contenedores', formatoNum.format(datos.contenedores.funcionales));
      ponerCifra('dias', datos.recoleccion.diasPorSemana);
      ponerCifra('instalaciones', formatoNum.format(datos.instalaciones.total));
      const { total, resueltas } = datos.incidencias;
      if (total > 0) ponerCifra('resueltas', `${Math.round((resueltas / total) * 100)}%`);

      // textContent evita inyectar HTML con valores que vienen de la base
      Object.entries(datos.contenedores.porTipo).forEach(([tipo, cantidad]) => {
        chipsTipos.appendChild(crearElemento('span', 'chip chip--on', `${tipo} · ${formatoNum.format(cantidad)}`));
      });
      datos.recoleccion.cronograma.forEach(({ tipoResiduo, dias }) => {
        const fila = crearElemento('div', 'schedule-row', '');
        // las tres primeras letras del día bastan como abreviatura: Lun, Mar, Mié, Jue, Vie, Sáb, Dom
        fila.append(crearElemento('span', '', tipoResiduo), crearElemento('span', '', dias.map((d) => d.slice(0, 3)).join(' · ')));
        cronograma.appendChild(fila);
      });

      if (!chipsTipos.children.length) chipsTipos.textContent = 'Todavía no hay contenedores en funcionamiento.';
      if (!cronograma.children.length) cronograma.textContent = 'Todavía no hay recolecciones programadas.';
    })
    .catch(() => {
      chipsTipos.textContent = cronograma.textContent = 'No pudimos cargar los datos en este momento.';
    });

  /* ---------- Formulario de contacto (sin backend todavía) ---------- */
  const form = document.getElementById('contactForm');
  const success = document.getElementById('formSuccess');

  if (form) {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      // TODO: conectar con el servicio de email / CRM real de GRUM.
      success.classList.add('is-visible');
      form.reset();
    });
  }

});