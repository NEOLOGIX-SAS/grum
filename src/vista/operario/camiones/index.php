<?php
$perfil = 'operario';
$titulo = 'Camiones';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-CAM-02: el operario consulta la información de un camión por su matrícula -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Consultar un camión</h2>
  </div>
  <div class="card-form">
    <form class="form-row form-row-filtro" id="formCamion" role="search" novalidate>
      <div class="field buscador">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="7" />
          <path d="m20 20-3.5-3.5" />
        </svg>
        <input type="search" id="inputMatricula" maxlength="8" placeholder="Matrícula del camión, por ejemplo SIM0001" aria-label="Matrícula del camión" autocomplete="off" required />
      </div>
      <button type="submit" class="btn btn-accent">Buscar</button>
    </form>
    <p class="form-usuario-aviso" id="camionAviso" role="status"></p>
  </div>

  <!-- aparece con el camión encontrado -->
  <section id="fichaCamion" hidden>
    <div class="bloque-titulo">
      <h2 id="tituloCamion"></h2>
    </div>
    <div class="card-form">
      <dl class="datos" id="datosCamion"></dl>
    </div>
  </section>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
