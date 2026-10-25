<?php
$perfil = 'administrador';
$titulo = 'Incidencias';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Incidencia.php';
?>
<!-- incidencias (RF-INC-02, RF-INC-04): de la más nueva a la más vieja -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar incidencias</h2>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaIncidencias',
      'buscador' => 'ID o contenedor',
      'sentidoInicial' => 'descending',
      'columnas' => [
        'ID' => ['ancho' => 11, 'clave' => 'id'],
        'Motivo' => ['ancho' => 15, 'clave' => 'motivo', 'opciones' => array_combine(Incidencia::MOTIVOS, Incidencia::MOTIVOS), 'selector' => true],
        'Estado' => ['ancho' => 12, 'clave' => 'estado', 'opciones' => array_combine(Incidencia::ESTADOS, Incidencia::ESTADOS)],
        'Contenedor' => ['ancho' => 11, 'clave' => 'contenedor'],
        'Creación' => ['ancho' => 14, 'clave' => 'creacion'],
        'Resolución' => ['ancho' => 14, 'clave' => 'resolucion'],
        'Tiempo' => 12,
        'Ruta' => 11,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
