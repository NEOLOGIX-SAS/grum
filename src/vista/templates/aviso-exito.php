<?php // cartel de éxito que va entre el título y el contenido de la página: lo muestra mostrarAvisoExito() de panel.js y se cierra con su cruz ?>
<div class="form-success aviso-cerrable" id="avisoExito" role="status">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
    <circle cx="12" cy="12" r="9" />
    <path d="m8 12.5 2.8 2.8L16 10" />
  </svg>
  <span id="avisoExitoTexto"></span>
  <button type="button" class="aviso-cerrar" aria-label="Cerrar aviso" title="Cerrar aviso">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
      <path d="M6 6l12 12M18 6 6 18" />
    </svg>
  </button>
</div>
