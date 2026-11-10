<?php // las rutas son relativas a las páginas de src/vista/<perfil>/, que están todas a la misma profundidad ?>
<footer class="grum-footer">
  <div class="grum-footer-inner">
    <div class="grum-footer-top">
      <div class="grum-footer-brand">
        <div class="grum-footer-logo">
          <img src="../assets/images/grum_logos/isotipo_monocromatico_invertido.png" alt="GRUM" class="grum-footer-icon" />
          <a class="grum-footer-name" href="../inicio/index.php">GRUM</a>
        </div>
        <p class="grum-footer-desc">Gestión de Residuos Urbanos de Montevideo. Recolección, clasificación y disposición
          con impacto positivo en la ciudad.</p>
      </div>
      
      <div class="grum-footer-col">
        <h4>Sobre el sistema</h4>
        <a href="../inicio/index.php#como-funciona">Cómo funciona</a>
        <a href="../inicio/index.php#cobertura">Cobertura</a>
        <a href="../inicio/index.php#impacto">Impacto</a>
        <a href="../inicio/index.php#contacto">Contacto</a>
      </div>

      <div class="grum-footer-col">
        <h4>Servicios</h4>
        <a href="../inicio/index.php#servicios">Recolección domiciliaria</a>
        <a href="../inicio/index.php#servicios">Contenedores diferenciados</a>
        <a href="../inicio/index.php#servicios">Reciclaje y valorización</a>
        <a href="../inicio/index.php#servicios">Grandes generadores</a>
      </div>

      <div class="grum-footer-col">
        <h4>Contacto</h4>
        <a href="mailto:neologixsas@gmail.com">neologixsas@gmail.com</a>
        <!-- número representativo: 4786 son las letras de GRUM en el teclado del teléfono (G=4, R=7, U=8, M=6) -->
        <a href="tel:08004786">0800 4786</a>
        <!-- link de contacto de whatsapp. el numero es en base a la cantidad de toques de números por cada letra de GRUM -->
        <a href="https://wa.me/59894777886" target="_blank">+598 94 777 886</a>
      </div>
    </div>

    <div class="grum-footer-bottom">
      <span>© 2026 Neologix</span>
      <a href="<?= $raiz ?>inicio/privacidad.php">Política de privacidad</a>
      <span>GRUM v<?= VERSION_GRUM ?></span>
    </div>
  </div>
</footer>
