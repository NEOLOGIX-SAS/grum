<?php
$perfil = 'operario';
$titulo = 'Rutas';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-RUT-02, RF-RUT-04, RF-INS-04, CU-10 paso 1: el operario identifica la ruta del camión que llega por su matrícula y consulta las rutas hacia su instalación -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Recibir un camión</h2>
  </div>
  <div class="card-form">
    <!-- con una ruta en curso de ese camión hacia la instalación, lleva a su consulta, donde se registra la recepción -->
    <form class="form-row form-row-filtro" id="formRecibir" role="search" novalidate>
      <div class="field buscador">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="7" />
          <path d="m20 20-3.5-3.5" />
        </svg>
        <input type="search" id="inputMatricula" maxlength="8" placeholder="Matrícula del camión, por ejemplo SIM0001" aria-label="Matrícula del camión" autocomplete="off" required />
      </div>
      <button type="submit" class="btn btn-accent">Buscar</button>
    </form>
    <p class="form-usuario-aviso" id="recibirAviso" role="status"></p>
  </div>

  <div class="bloque-titulo">
    <h2>Rutas hacia tu instalación</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaRutas',
      'ordenInicial' => 'Salida',
      'columnas' => [
        'ID' => 9,
        'Tipo' => 16,
        'Residuo' => 10,
        'Estado' => 13,
        'Camión' => 9,
        'Salida' => 14,
        'Paradas' => 14,
        'Coordinador' => 15,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
