<!DOCTYPE html>
<html lang="es-UY">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GRUM — Gestión de Residuos Urbanos de Montevideo</title>
  <meta name="description"
    content="GRUM coordina la recolección, clasificación y disposición de los residuos urbanos de Montevideo, barrio por barrio." />
  <link rel="icon" type="image/png" href="../assets/images/grum_logos/isotipo.png" />
  <link rel="stylesheet" href="../assets/styles/global.css" />
  <link rel="stylesheet" href="styles.css" />
  <link rel="stylesheet" href="../assets/styles/footer.css" />
  <noscript>
    <style>
      [data-reveal] {
        opacity: 1 !important;
        transform: none !important;
      }
    </style>
  </noscript>
  <link rel="stylesheet" href="../assets/styles/imagenes.css" />
</head>

<body>

  <!-- ===================== HEADER ===================== -->
  <header class="header" id="header">
    <div class="container header__bar">
      <a href="#top" class="brand">
        <img src="../assets/images/grum_logos/imagotipo_monocromatico.png" alt="GRUM" class="brand__icon" />
        <span class="brand__name">GRUM</span>
      </a>

      <nav class="nav" id="nav">
        <div class="nav__links">
          <a href="#servicios">Servicios</a>
          <a href="#como-funciona">Cómo funciona</a>
          <a href="#cobertura">Cobertura</a>
          <a href="#contacto">Contacto</a>
        </div>
        <a href="signin.php" class="btn btn--primary header__cta">Ingresar</a>
      </nav>

      <button class="nav__toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false">
        <span></span>
      </button>
    </div>
  </header>

  <main id="top">

    <!-- ===================== HERO ===================== -->
    <section class="hero">
      <div class="container">
        <div class="hero__content" data-reveal>
          <div class="eyebrow">Gestión de residuos urbanos · Montevideo</div>
          <h1 class="hero__title">Montevideo, más limpia<br><em>cuadra por cuadra.</em></h1>
          <p class="hero__lead">GRUM coordina la recolección, clasificación y disposición final de los residuos urbanos
            de Montevideo, con rutas puntuales por barrio y trazabilidad de punta a punta.</p>
          <div class="hero__actions">
            <a href="#servicios" class="btn btn--accent">Conocé los servicios</a>
            <a href="#contacto" class="btn btn--ghost">Hablar con GRUM</a>
          </div>
          <div class="hero__stats">
            <div>
              <div class="hero__stat-value" data-stat="contenedores">—</div>
              <div class="hero__stat-label">contenedores en funcionamiento</div>
            </div>
            <div>
              <div class="hero__stat-value" data-stat="dias">—</div>
              <div class="hero__stat-label">días de recolección por semana</div>
            </div>
            <div>
              <div class="hero__stat-value" data-stat="instalaciones">—</div>
              <div class="hero__stat-label">instalaciones de acopio y disposición</div>
            </div>
          </div>
        </div>

        <div class="hero__map" data-reveal aria-hidden="true">
          <svg viewBox="0 0 400 400" xmlns="http://www.w3.org/2000/svg">
            <!-- grilla de "cuadras" -->
            <g class="route-grid">
              <line x1="0" y1="90" x2="400" y2="90" stroke="currentColor" />
              <line x1="0" y1="190" x2="400" y2="190" stroke="currentColor" />
              <line x1="0" y1="290" x2="400" y2="290" stroke="currentColor" />
              <line x1="90" y1="0" x2="90" y2="400" stroke="currentColor" />
              <line x1="190" y1="0" x2="190" y2="400" stroke="currentColor" />
              <line x1="290" y1="0" x2="290" y2="400" stroke="currentColor" />
            </g>
            <!-- ruta punteada del camión -->
            <path class="route-path"
              d="M40,90 L40,190 L190,190 L190,40 L320,40 L320,190 L290,190 L290,340 L190,340 L190,290 L90,290 L90,360" />
            <!-- paradas -->
            <circle class="route-stop route-stop--active" cx="40" cy="90" r="8" />
            <circle class="route-stop" cx="190" cy="190" r="8" />
            <circle class="route-stop" cx="320" cy="40" r="8" />
            <circle class="route-stop" cx="290" cy="340" r="8" />
            <circle class="route-stop" cx="90" cy="360" r="8" />
            <!-- camión -->
            <g class="route-truck" transform="translate(160,178)">
              <rect x="0" y="0" width="30" height="20" rx="4" fill="var(--pine)" />
              <rect x="4" y="4" width="10" height="8" rx="1.5" fill="var(--paper)" />
              <circle cx="8" cy="22" r="4" fill="var(--pine)" />
              <circle cx="24" cy="22" r="4" fill="var(--pine)" />
            </g>
          </svg>
        </div>
      </div>
    </section>

    <!-- ===================== SERVICIOS ===================== -->
    <!-- Servicios de ejemplo — reemplazar con los servicios reales de GRUM -->
    <section class="section" id="servicios">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="eyebrow">Servicios</div>
          <h2>Todo lo que tu barrio necesita para gestionar sus residuos</h2>
          <p>Estos son servicios de ejemplo. Completalos con la oferta real de GRUM.</p>
        </div>

        <div class="services-grid">
          <div class="service-card" data-reveal>
            <div class="service-card__icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M2 17V7a1 1 0 0 1 1-1h11v11H3a1 1 0 0 1-1-1Z" />
                <path d="M14 10h5l3 3.5V17h-2" />
                <circle cx="7" cy="19" r="2" />
                <circle cx="18" cy="19" r="2" />
              </svg>
            </div>
            <h3>Recolección domiciliaria</h3>
            <p>Retiro regular de residuos comunes puerta a puerta, según el cronograma vigente en cada zona.</p>
          </div>

          <div class="service-card" data-reveal>
            <div class="service-card__icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M5 8h14l-1.2 12.1a2 2 0 0 1-2 1.9H8.2a2 2 0 0 1-2-1.9L5 8Z" />
                <path d="M9 8V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v3" />
                <path d="M10 12v6M14 12v6" />
              </svg>
            </div>
            <h3>Contenedores diferenciados</h3>
            <p>Puntos de disposición para separar reciclables, orgánicos y residuos comunes en la vía pública.</p>
          </div>

          <div class="service-card" data-reveal>
            <div class="service-card__icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M3 20V10l9-6 9 6v10" />
                <path d="M8 20v-6h8v6" />
              </svg>
            </div>
            <h3>Puntos limpios y voluminosos</h3>
            <p>Recepción de muebles, poda y objetos voluminosos que no entran en la recolección habitual.</p>
          </div>

          <div class="service-card" data-reveal>
            <div class="service-card__icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 12a8 8 0 0 1 13.5-5.7M20 12a8 8 0 0 1-13.5 5.7" />
                <path d="M17 3v4h-4M7 21v-4h4" />
              </svg>
            </div>
            <h3>Reciclaje y valorización</h3>
            <p>Clasificamos los materiales recuperables y los reintegramos a la cadena productiva.</p>
          </div>

          <div class="service-card" data-reveal>
            <div class="service-card__icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M4 21V9l8-5 8 5v12" />
                <path d="M9 21v-6h6v6M9 12h.01M15 12h.01M12 12h.01" />
              </svg>
            </div>
            <h3>Grandes generadores</h3>
            <p>Soluciones a medida para comercios, edificios y empresas con alto volumen de residuos.</p>
          </div>

          <div class="service-card" data-reveal>
            <div class="service-card__icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M12 2 3 6v6c0 5 4 8.5 9 10 5-1.5 9-5 9-10V6l-9-4Z" />
                <path d="M9 12l2 2 4-4" />
              </svg>
            </div>
            <h3>Educación ambiental</h3>
            <p>Programas de concientización barrial para mejorar la separación de residuos en origen.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== CÓMO FUNCIONA ===================== -->
    <section class="section section--paper" id="como-funciona">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="eyebrow">Cómo funciona</div>
          <h2>El recorrido de tu residuo, parada por parada</h2>
          <p>Un proceso simple, pensado para que cada cuadra sepa cuándo y cómo se recolectan sus residuos.</p>
        </div>

        <div class="route-steps">
          <div class="route-step" data-reveal>
            <div class="route-step__marker">1</div>
            <h3>Generás</h3>
            <p>En tu casa, comercio o edificio, según el tipo de residuo.</p>
          </div>
          <div class="route-step" data-reveal>
            <div class="route-step__marker">2</div>
            <h3>Recolectamos</h3>
            <p>Los camiones de GRUM pasan por tu zona según el cronograma vigente.</p>
          </div>
          <div class="route-step" data-reveal>
            <div class="route-step__marker">3</div>
            <h3>Clasificamos</h3>
            <p>Separamos los materiales reciclables de los residuos comunes.</p>
          </div>
          <div class="route-step" data-reveal>
            <div class="route-step__marker">4</div>
            <h3>Revalorizamos</h3>
            <p>Lo recuperable vuelve a la cadena productiva; el resto se dispone de forma responsable.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== IMPACTO ===================== -->
    <section class="section section--dark" id="impacto">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="eyebrow">Impacto</div>
          <h2>Números que se sienten en cada cuadra</h2>
          <p>Datos actuales del sistema GRUM, calculados en el momento.</p>
        </div>

        <div class="stats-grid">
          <div class="stat-card" data-reveal>
            <div class="stat-card__value" data-stat="contenedores">—</div>
            <div class="stat-card__label">contenedores en funcionamiento</div>
          </div>
          <div class="stat-card" data-reveal>
            <div class="stat-card__value" data-stat="dias">—</div>
            <div class="stat-card__label">días de recolección por semana</div>
          </div>
          <div class="stat-card" data-reveal>
            <div class="stat-card__value" data-stat="instalaciones">—</div>
            <div class="stat-card__label">instalaciones de acopio y disposición</div>
          </div>
          <div class="stat-card" data-reveal>
            <div class="stat-card__value" data-stat="resueltas">—</div>
            <div class="stat-card__label">de incidencias resueltas</div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== COBERTURA ===================== -->
    <section class="section" id="cobertura">
      <div class="container coverage-layout">
        <div data-reveal>
          <div class="eyebrow">Cobertura</div>
          <h2 style="margin-bottom: 1rem;">Presentes en toda Montevideo</h2>
          <p style="color: var(--moss); margin-bottom: 1.5rem;">Contenedores en funcionamiento según el tipo de
            residuo que reciben.</p>
          <div class="chips" id="chipsTipos"></div>
          <p class="coverage-note">¿Tenés una consulta sobre la recolección en tu zona? Escribinos y te contamos.</p>
        </div>

        <div class="coverage-aside" data-reveal>
          <h3>Cronograma de recolección</h3>
          <div id="cronograma"></div>
        </div>
      </div>
    </section>

    <!-- ===================== CONTACTO ===================== -->
    <section class="section section--paper" id="contacto">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="eyebrow">Contacto</div>
          <h2>¿Tenés una consulta sobre tu recolección?</h2>
          <p>Escribinos por el medio que prefieras. Los datos de abajo son de ejemplo.</p>
        </div>

        <div class="contact-layout">
          <div class="contact-info" data-reveal>
            <div class="contact-info__item">
              <div class="contact-info__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path
                    d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3.1-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.6 2.7a2 2 0 0 1-.4 2.1L8 9.9a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 2.1-.4c.9.3 1.8.5 2.7.6a2 2 0 0 1 1.8 2Z" />
                </svg>
              </div>
              <div>
                <h4>Teléfono / WhatsApp</h4>
                <p>0800 4786 · +598 99 000 000</p>
              </div>
            </div>

            <div class="contact-info__item">
              <div class="contact-info__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M4 4h16v16H4V4Z" />
                  <path d="m4 6 8 7 8-7" />
                </svg>
              </div>
              <div>
                <h4>Email</h4>
                <p>contacto@grum.uy</p>
              </div>
            </div>

            <div class="contact-info__item">
              <div class="contact-info__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <circle cx="12" cy="12" r="9" />
                  <path d="M12 7v5l3 3" />
                </svg>
              </div>
              <div>
                <h4>Horario de atención</h4>
                <p>Lunes a viernes, 8:00 a 18:00</p>
              </div>
            </div>

            <div class="contact-info__item">
              <div class="contact-info__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M12 21s7-6.3 7-11.5A7 7 0 0 0 5 9.5C5 14.7 12 21 12 21Z" />
                  <circle cx="12" cy="9.5" r="2.3" />
                </svg>
              </div>
              <div>
                <h4>Oficina</h4>
                <p>Montevideo, Uruguay</p>
              </div>
            </div>
          </div>

          <form class="contact-form" id="contactForm" data-reveal>
            <div class="form-row">
              <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" placeholder="Tu nombre" required />
              </div>
              <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="tu@email.com" required />
              </div>
            </div>
            <div class="field">
              <label for="neighborhood">Barrio</label>
              <input type="text" id="neighborhood" name="neighborhood" placeholder="¿Desde qué barrio escribís?" />
            </div>
            <div class="field">
              <label for="message">Mensaje</label>
              <textarea id="message" name="message" placeholder="Contanos tu consulta" required></textarea>
            </div>
            <button type="submit" class="btn btn--accent" style="width: 100%;">Enviar mensaje</button>
            <p class="form-note">Este formulario todavía no está conectado a un email o CRM: hay que integrarlo antes de
              publicar la página.</p>
            <div class="form-success" id="formSuccess">✓ Mensaje enviado. GRUM te responde a la brevedad.</div>
          </form>
        </div>
      </div>
    </section>

  </main>

  <?php include __DIR__ . '/../assets/modules/footer.php'; ?>

  <script src="script.js"></script>
</body>

</html>