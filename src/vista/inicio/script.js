document.addEventListener('DOMContentLoaded', () => {

  // el encabezado muestra una sombra al hacer scroll
  const encabezado = document.getElementById('header');
  const actualizarEncabezado = () => {
    encabezado.classList.toggle('is-scrolled', window.scrollY > 8);
  };
  actualizarEncabezado();
  window.addEventListener('scroll', actualizarEncabezado, { passive: true });

  // menú móvil
  const nav = document.getElementById('nav');
  const btnNav = document.getElementById('navToggle');

  btnNav.addEventListener('click', () => {
    const estaAbierto = nav.classList.toggle('is-open');
    btnNav.setAttribute('aria-expanded', String(estaAbierto));
  });

  nav.querySelectorAll('a').forEach((enlace) => {
    enlace.addEventListener('click', () => {
      nav.classList.remove('is-open');
      btnNav.setAttribute('aria-expanded', 'false');
    });
  });

  // los elementos aparecen con una animación al entrar en pantalla
  const elementosRevelar = document.querySelectorAll('[data-revelar]');
  const prefiereMenosMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (prefiereMenosMovimiento || !('IntersectionObserver' in window)) {
    elementosRevelar.forEach((elemento) => elemento.classList.add('is-visible'));
  } else {
    const observador = new IntersectionObserver(
      (entradas) => {
        entradas.forEach((entrada) => {
          if (entrada.isIntersecting) {
            entrada.target.classList.add('is-visible');
            observador.unobserve(entrada.target);
          }
        });
      },
      { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }
    );

    elementosRevelar.forEach((elemento) => observador.observe(elemento));
  }

  // cifras, tipos de residuo y cronograma desde la API de la landing
  const formatoNum = new Intl.NumberFormat('es-UY');
  const chipsTipos = document.getElementById('chipsTipos');
  const cronograma = document.getElementById('cronograma');

  const ponerCifra = (nombre, valor) => {
    document.querySelectorAll(`[data-cifra="${nombre}"]`).forEach((elemento) => {
      elemento.textContent = valor;
    });
  };

  const crearElemento = (etiqueta, clase, texto) => {
    const elemento = document.createElement(etiqueta);
    elemento.className = clase;
    elemento.textContent = texto;
    return elemento;
  };

  // no se espera con await para que el resto de la página quede lista mientras llegan los datos
  async function mostrarDatosInicio() {
    try {
      const respuesta = await fetch('../../controlador/inicio/api/landing.php');
      if (!respuesta.ok) throw new Error(respuesta.status);
      const cuerpo = await respuesta.json();
      const datos = cuerpo.data;
      ponerCifra('contenedores', formatoNum.format(datos.contenedores.funcionales));
      ponerCifra('usuarios', formatoNum.format(datos.usuarios));
      ponerCifra('camiones', formatoNum.format(datos.camiones));
      ponerCifra('personal', formatoNum.format(datos.personal));
      ponerCifra('instalaciones', formatoNum.format(datos.instalaciones.total));
      ponerCifra('toneladas', formatoNum.format(Math.round(datos.instalaciones.kgRecibidos / 1000)));
      const { total, resueltas } = datos.incidencias;
      ponerCifra('generadas', formatoNum.format(total));
      if (total > 0) ponerCifra('resueltas', `${Math.round((resueltas / total) * 100)}%`);

      // textContent evita inyectar HTML con valores que vienen de la base
      Object.entries(datos.contenedores.porTipo).forEach(([tipo, cantidad]) => {
        chipsTipos.appendChild(crearElemento('span', 'chip chip-on', `${tipo} - ${formatoNum.format(cantidad)}`));
      });
      datos.recoleccion.cronograma.forEach(({ tipoResiduo, dias }) => {
        const fila = crearElemento('div', 'schedule-row', '');
        // las tres primeras letras del día bastan como abreviatura (lun, mar, mié...); el espacio duro antes del punto evita que un renglón empiece con él
        const textoDias = dias.length === 7 ? 'Todos los días' : dias.map((d) => d.slice(0, 3)).join(', ');
        fila.append(crearElemento('span', '', tipoResiduo), crearElemento('span', '', textoDias));
        cronograma.appendChild(fila);
      });

      if (!chipsTipos.children.length) chipsTipos.textContent = 'Todavía no hay contenedores en funcionamiento.';
      if (!cronograma.children.length) cronograma.textContent = 'Todavía no hay recolecciones programadas.';
    } catch (error) {
      chipsTipos.textContent = cronograma.textContent = 'No pudimos cargar los datos en este momento.';
    }
  }
  mostrarDatosInicio();

  // formulario de contacto, todavía sin backend
  const form = document.getElementById('contactForm');
  const msgExito = document.getElementById('formSuccess');

  if (form) {
    form.addEventListener('submit', (evento) => {
      evento.preventDefault();
      msgExito.classList.add('is-visible');
      form.reset();
    });
  }

});