<?php
$perfil = 'cuadrillero';
$titulo = 'Rutas';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-RUT-02, RF-RUT-03, RF-INS-03: todas las rutas del cuadrillero, incluidas las que tienen frecuencia, de la próxima salida a la más lejana -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Mis rutas</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaRutas',
      'ordenInicial' => 'Próxima salida',
      'columnas' => [
        'ID' => 9,
        'Tipo' => 12,
        'Residuo' => 9,
        'Estado' => 15,
        'Próxima salida' => 12,
        'Frecuencia' => 13,
        'Camión' => 8,
        'Destino' => 12,
        'Coordinador' => 10,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
