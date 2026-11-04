<!DOCTYPE html>
<html lang="es-UY">

<?php
$titulo = 'Política de privacidad';
$descripcion = 'Qué datos personales guarda GRUM, para qué los usa, con quién los comparte y cómo ejercer tus derechos.';
$estilos = ['assets/styles/global.css', 'assets/styles/pie.css'];
require __DIR__ . '/../templates/cabecera.php';
?>

<body>

  <main class="container documento">
    <a href="index.php" class="btn btn-ghost">Volver al inicio</a>

    <header class="documento-encabezado">
      <p class="eyebrow">GRUM</p>
      <h1>Política de privacidad</h1>
      <p class="documento-fecha">Última actualización: 3 de noviembre de 2026</p>
    </header>

    <p>
      Esta política explica qué datos personales guarda GRUM, el sistema de gestión de residuos urbanos de Montevideo, para qué los usa, con
      quién los comparte y cómo podés consultarlos, corregirlos o pedir que se eliminen. Vale para este sitio y para todos los paneles del
      sistema: el de los vecinos y el de los cuadrilleros, operarios y administradores.
    </p>

    <section class="documento-recuadro" aria-labelledby="resumen">
      <h2 id="resumen">En pocas palabras</h2>
      <ul>
        <li>Pedimos lo necesario para usar el sistema: tu nombre, tu email y una contraseña. A los empleados, además, su cédula y el vencimiento de su carné de salud.</li>
        <li>No vendemos tus datos, no los usamos para publicidad y no usamos herramientas de analítica.</li>
        <li>Cuando reportás un problema, el sistema guarda la ubicación del contenedor, no la tuya.</li>
        <li>Podés ver y corregir tus datos, cambiar tu contraseña y dar de baja tu cuenta desde "Mi perfil".</li>
        <li>Si tenés dudas, escribinos a <a href="mailto:neologixsas@gmail.com">neologixsas@gmail.com</a>.</li>
      </ul>
    </section>

    <nav class="documento-recuadro" aria-labelledby="contenido">
      <h2 id="contenido">Contenido</h2>
      <ol>
        <li><a href="#responsable">Quién es responsable de tus datos</a></li>
        <li><a href="#datos">Qué datos guardamos</a></li>
        <li><a href="#origen">Cómo los obtenemos</a></li>
        <li><a href="#usos">Para qué los usamos</a></li>
        <li><a href="#base-legal">Por qué podemos usarlos</a></li>
        <li><a href="#compartir">Con quién los compartimos</a></li>
        <li><a href="#conservacion">Cuánto tiempo los guardamos</a></li>
        <li><a href="#derechos">Tus derechos</a></li>
        <li><a href="#cookies">Cookies y almacenamiento en el navegador</a></li>
        <li><a href="#seguridad">Cómo cuidamos tus datos</a></li>
        <li><a href="#menores">Menores de edad</a></li>
        <li><a href="#cambios">Cambios en esta política</a></li>
        <li><a href="#contacto">Ley aplicable y contacto</a></li>
      </ol>
    </nav>

    <!-- revisión legal: confirmar el responsable de la base de datos, su domicilio y la inscripción de la base ante la URCDP (Ley 18.331, art. 28) -->
    <h2 id="responsable">1. Quién es responsable de tus datos</h2>
    <p>
      GRUM es desarrollado y administrado por Neologix, que es responsable de la base de datos del sistema. Podés comunicarte con nosotros por
      cualquier tema de privacidad escribiendo a <a href="mailto:neologixsas@gmail.com">neologixsas@gmail.com</a> o llamando al
      <a href="tel:08004786">0800 4786</a>.
    </p>

    <h2 id="datos">2. Qué datos guardamos</h2>

    <h3>Si tenés una cuenta</h3>
    <ul>
      <li><strong>Tu nombre y tu email</strong>, con los que te registrás e iniciás sesión.</li>
      <li><strong>Tu contraseña</strong>, pero nunca tal como la escribís: guardamos un resumen cifrado que no se puede revertir, combinado con un valor aleatorio propio de tu cuenta. Ni nosotros podemos ver tu contraseña.</li>
      <li><strong>Datos de la cuenta</strong> que genera el sistema: la fecha en que te registraste, la de tu último ingreso, si la cuenta está activa, suspendida o dada de baja, y la fecha de la baja.</li>
    </ul>

    <h3>Si reportás un problema con un contenedor</h3>
    <ul>
      <li><strong>El motivo y la descripción</strong> que escribís.</li>
      <li><strong>Una foto</strong>, si decidís agregarla. El sistema la achica y la vuelve a guardar, así que se pierden los datos ocultos que traen los archivos de imagen, como la ubicación GPS de la cámara.</li>
      <li><strong>El contenedor</strong> que reportás. La ubicación que queda guardada es la del contenedor, no la tuya.</li>
      <li><strong>Quién hizo el reporte</strong>, la fecha y hora en que lo hiciste y en qué estado está.</li>
    </ul>
    <p>Te pedimos que no incluyas en la foto ni en la descripción datos personales tuyos o de otras personas, como caras, nombres o matrículas que no tengan que ver con el problema.</p>

    <!-- revisión legal: el vencimiento del carné de salud puede considerarse un dato relativo a la salud, es decir, un dato sensible (Ley 18.331, art. 18) -->
    <h3>Si trabajás en el sistema (cuadrilleros, operarios y administradores)</h3>
    <ul>
      <li><strong>Tu cédula de identidad.</strong></li>
      <li><strong>La fecha de vencimiento de tu carné de salud.</strong> Guardamos solo la fecha, no el carné ni su contenido.</li>
      <li><strong>Tu rol</strong> y las fechas en que se te asignó y se te quitó. Si sos operario, la instalación en la que trabajás. Si sos cuadrillero, si estás trabajando en una ruta y las rutas a las que te asignaron.</li>
      <li><strong>Un registro de lo que hacés en el sistema:</strong> quién y cuándo hizo cada cambio, por ejemplo iniciar o finalizar una ruta, registrar la recogida de un contenedor, resolver una incidencia o modificar datos.</li>
    </ul>

    <h3>Lo que no guardamos</h3>
    <ul>
      <li>La ubicación de tu teléfono o tu computadora.</li>
      <li>Datos de pago: GRUM no cobra nada.</li>
      <li>Tu actividad de navegación con fines publicitarios o de analítica.</li>
    </ul>

    <h2 id="origen">3. Cómo los obtenemos</h2>
    <ul>
      <li><strong>De vos</strong>, cuando te registrás, editás tus datos o reportás un problema.</li>
      <li><strong>De un administrador</strong>, cuando da de alta a un empleado y carga su cédula y el vencimiento de su carné de salud.</li>
      <li><strong>Del propio sistema</strong>, que registra fechas, estados y quién hizo cada cambio.</li>
      <li><strong>De tu navegador</strong>, a través de las cookies que se explican en la <a href="#cookies">sección 9</a>.</li>
    </ul>

    <h2 id="usos">4. Para qué los usamos</h2>
    <ul>
      <li><strong>Para tu cuenta:</strong> crearla, dejarte iniciar sesión y mostrarte la información que te corresponde.</li>
      <li><strong>Para resolver tus reportes:</strong> recibirlos, planificar la ruta que los resuelve y mostrarte su estado y cuánto tiempo pasó desde que los hiciste.</li>
      <li><strong>Para organizar el trabajo:</strong> asignar empleados a rutas e instalaciones y controlar que su carné de salud esté vigente. Te avisamos cuando está por vencer y, si vence, el sistema suspende tu cuenta al iniciar sesión, hasta que un administrador cargue la fecha nueva.</li>
      <li><strong>Para la seguridad y la trazabilidad:</strong> saber quién hizo cada cambio, evitar usos indebidos y suspender cuentas cuando corresponde.</li>
      <li><strong>Para los reportes internos de los administradores:</strong> estadísticas sobre incidencias, rutas, camiones e instalaciones, que muestran cantidades y no identifican a las personas que reportaron.</li>
    </ul>
    <!-- revisión legal: la suspensión por carné vencido es una decisión automatizada; confirmar el derecho a impugnarla (Ley 18.331, art. 16) -->
    <p>
      No usamos tus datos para publicidad ni para enviarte promociones. La única decisión que el sistema toma por su cuenta es la suspensión
      por carné de salud vencido, que se levanta cuando un administrador actualiza la fecha.
    </p>

    <!-- revisión legal: confirmar las bases de la Ley 18.331 (art. 9) para vecinos y empleados, y si el control del carné de salud necesita una base específica -->
    <h2 id="base-legal">5. Por qué podemos usarlos</h2>
    <ul>
      <li><strong>Si sos vecino</strong>, porque nos das tu consentimiento al registrarte, cuando marcás que leíste y aceptás esta política.</li>
      <li><strong>Si sos empleado</strong>, porque tus datos son necesarios para la relación de trabajo y para organizar el servicio.</li>
      <li><strong>En cualquier caso</strong>, cuando una ley nos obligue a guardarlos o a entregarlos.</li>
    </ul>
    <p>Podés retirar tu consentimiento cuando quieras dando de baja tu cuenta (ver la <a href="#derechos">sección 8</a>).</p>

    <h2 id="compartir">6. Con quién los compartimos</h2>
    <p><strong>No vendemos ni alquilamos tus datos.</strong> Dentro de GRUM, cada perfil ve solo lo que necesita para su trabajo:</p>
    <ul>
      <li>Los <strong>administradores</strong> ven los datos de las cuentas, los empleados y las incidencias, incluido quién hizo cada reporte.</li>
      <li>Los <strong>cuadrilleros</strong> ven las incidencias de sus rutas, con su descripción y su foto, pero no quién las reportó.</li>
      <li>Los <strong>operarios</strong> ven las rutas que llegan a su instalación, con los nombres de la cuadrilla.</li>
      <li>Como <strong>vecino</strong>, ves solo tus propios reportes.</li>
    </ul>
    <p>Fuera de GRUM, solo entregaríamos datos a una autoridad que los pida conforme a la ley.</p>

    <!-- revisión legal: estos servicios tienen servidores fuera de Uruguay; confirmar el régimen de transferencias internacionales (Ley 18.331, art. 23) -->
    <h3>Servicios externos que usa el sitio</h3>
    <p>
      Para mostrar algunas partes de la página, tu navegador se conecta con servicios de otras empresas, que reciben datos técnicos como tu
      dirección IP y el tipo de navegador. Cada uno los trata según su propia política de privacidad, y algunos tienen sus servidores fuera
      de Uruguay.
    </p>
    <ul>
      <li><strong>Google Fonts</strong>, que entrega las tipografías del sitio.</li>
      <li><strong>jsDelivr y unpkg</strong>, que entregan los íconos y la biblioteca de los mapas.</li>
      <li><strong>OpenStreetMap</strong>, que entrega las imágenes de los mapas.</li>
      <li><strong>OSRM</strong>, que calcula por dónde va cada ruta. Recibe solo las coordenadas de los contenedores y las instalaciones, no tus datos.</li>
      <li><strong>El Servicio de Direcciones de la IDE Uruguay</strong>, que ubica una esquina o la calle de un contenedor. Recibe solo nombres de calles o coordenadas, no tus datos.</li>
      <li><strong>Google Maps</strong>, solo si tocás "Ver en Google Maps".</li>
    </ul>

    <!-- revisión legal: la ley pide eliminar los datos cuando dejan de ser necesarios (Ley 18.331, art. 8); definir plazos concretos para las cuentas dadas de baja -->
    <h2 id="conservacion">7. Cuánto tiempo los guardamos</h2>
    <ul>
      <li><strong>Mientras tu cuenta esté activa</strong>, guardamos tus datos para que puedas usar el sistema.</li>
      <li><strong>Si das de baja tu cuenta</strong>, ya no podés ingresar y tus datos dejan de usarse, pero los conservamos junto con tus reportes para mantener el historial de las incidencias y saber quién hizo cada cambio. Podés pedirnos que los eliminemos, y lo resolveremos según la ley (ver la <a href="#derechos">sección 8</a>).</li>
      <li><strong>Si dejás de trabajar en el sistema</strong>, perdés tu rol, pero queda registrado cuándo lo tuviste y lo que hiciste con él.</li>
      <li><strong>Tu sesión</strong> se cierra sola a las 2 horas de haber iniciado sesión, o a los 30 minutos si sos administrador.</li>
    </ul>

    <!-- revisión legal: confirmar los derechos y plazos de la Ley 18.331 (arts. 14 a 16 y 37 a 45) y el procedimiento para pedirlos -->
    <h2 id="derechos">8. Tus derechos</h2>
    <p>La Ley de Protección de Datos Personales (Ley N.º 18.331) te da derecho a:</p>
    <ul>
      <li><strong>Acceder</strong> a los datos que guardamos sobre vos, sin costo.</li>
      <li><strong>Corregirlos o actualizarlos</strong> si están mal o desactualizados.</li>
      <li><strong>Pedir que se agreguen</strong> datos que falten.</li>
      <li><strong>Pedir que se eliminen</strong> cuando ya no sean necesarios o cuando su uso no corresponda.</li>
      <li><strong>Retirar tu consentimiento.</strong></li>
    </ul>
    <p>
      Muchas cosas las podés hacer vos mismo desde <strong>"Mi perfil"</strong>: ver y editar tus datos, cambiar tu contraseña y dar de baja
      tu cuenta. Para lo demás, escribinos a <a href="mailto:neologixsas@gmail.com">neologixsas@gmail.com</a> desde el email de tu cuenta, y
      te responderemos dentro de los plazos que fija la ley.
    </p>
    <p>
      Si no estás conforme con nuestra respuesta, podés iniciar una acción de <em>habeas data</em> o presentar una denuncia ante la Unidad
      Reguladora y de Control de Datos Personales (URCDP), que es la autoridad que controla el cumplimiento de la ley en Uruguay.
    </p>

    <h2 id="cookies">9. Cookies y almacenamiento en el navegador</h2>
    <p>
      Una cookie es un pequeño archivo que el sitio guarda en tu navegador. GRUM usa solo las cookies necesarias para que funcione y para
      recordar cómo preferís ver el panel. <strong>No usa cookies de publicidad ni de analítica.</strong>
    </p>
    <div class="documento-tabla">
      <table>
        <thead>
          <tr>
            <th scope="col">Nombre</th>
            <th scope="col">Para qué sirve</th>
            <th scope="col">Cuánto dura</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><code>PHPSESSID</code></td>
            <td>Mantener tu sesión iniciada. Sin ella no podés ingresar al sistema.</td>
            <td>Hasta que cerrás sesión, o hasta que la sesión vence.</td>
          </tr>
          <tr>
            <td><code>darkMode</code></td>
            <td>Recordar si elegiste el modo oscuro del panel.</td>
            <td>1 año</td>
          </tr>
          <tr>
            <td><code>sidebarCollapsed</code></td>
            <td>Recordar si achicaste el menú lateral del panel.</td>
            <td>1 año</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p>
      Las dos preferencias también se guardan en el almacenamiento local de tu navegador. Podés borrar las cookies y el almacenamiento local
      desde la configuración de tu navegador: las preferencias vuelven a sus valores por defecto y tenés que iniciar sesión de nuevo.
    </p>

    <!-- revisión legal: la Ley 19.670 (art. 38) obliga a comunicar las vulneraciones de seguridad a la URCDP y a los titulares; confirmar el procedimiento -->
    <h2 id="seguridad">10. Cómo cuidamos tus datos</h2>
    <ul>
      <li>Guardamos las contraseñas como un resumen cifrado que no se puede revertir.</li>
      <li>La sesión vence sola, y el código que corre en la página no puede leer su cookie.</li>
      <li>Cada perfil accede solo a la información que necesita, y las cuentas suspendidas o dadas de baja no pueden ingresar.</li>
      <li>Las fotos se revisan antes de guardarse: solo se aceptan imágenes JPG o PNG de hasta 10 MB.</li>
    </ul>
    <p>
      Ningún sistema es completamente seguro. Si ocurre un incidente que afecte tus datos, lo comunicaremos a las personas afectadas y a la
      autoridad, como establece la ley.
    </p>

    <!-- revisión legal: el registro no verifica la edad; confirmar si hace falta un control o el consentimiento de un adulto responsable -->
    <h2 id="menores">11. Menores de edad</h2>
    <p>
      GRUM está pensado para personas mayores de 18 años. Si sos menor, pedile a un adulto responsable que haga el reporte por vos. Si
      sabemos que un menor se registró sin la autorización de un adulto, eliminaremos su cuenta.
    </p>

    <h2 id="cambios">12. Cambios en esta política</h2>
    <p>
      Si cambiamos esta política, publicaremos la versión nueva en esta página con su fecha de actualización. Si el cambio afecta la forma en
      que usamos tus datos, te pediremos de nuevo tu consentimiento cuando la ley lo exija.
    </p>

    <h2 id="contacto">13. Ley aplicable y contacto</h2>
    <p>
      Esta política se rige por las leyes de la República Oriental del Uruguay, en particular la Ley N.º 18.331 de Protección de Datos
      Personales y Acción de Habeas Data, su Decreto reglamentario N.º 414/009 y los artículos 37 a 40 de la Ley N.º 19.670.
    </p>
    <p>
      Por cualquier consulta sobre tus datos, escribinos a <a href="mailto:neologixsas@gmail.com">neologixsas@gmail.com</a> o llamá al
      <a href="tel:08004786">0800 4786</a>.
    </p>
  </main>

  <?php include __DIR__ . '/../templates/footer.php'; ?>

</body>

</html>
