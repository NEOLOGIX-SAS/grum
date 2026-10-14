<?php
$perfil = 'administrador';
$vista = 'contenedores';
require __DIR__ . '/../../assets/modules/panel.php';
require_once __DIR__ . '/../../../controlador/scripts/modelos/Contenedor.php';
?>
<!-- contenedores (RF-CON-01, RF-CON-03, RF-CON-04) -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar contenedores</h2>
    <a href="contenedores/nuevo.php" class="btn btn-accent">Nuevo contenedor</a>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaContenedores',
      'buscador' => 'ID',
      'columnas' => [
        'ID' => ['ancho' => 8, 'clave' => 'id'],
        'Tipo' => ['ancho' => 8, 'clave' => 'tipo', 'opciones' => array_combine(Contenedor::TIPOS, Contenedor::TIPOS)],
        'Estado' => ['ancho' => 10, 'clave' => 'estado', 'opciones' => array_combine(Contenedor::ESTADOS, Contenedor::ESTADOS)],
        'Uso' => ['ancho' => 9, 'clave' => 'uso'],
        'Capacidad' => ['ancho' => 8, 'clave' => 'capacidad'],
        'Ubicación' => 13,
        'Rutas' => ['ancho' => 7, 'clave' => 'rutas'],
        'Alta' => ['ancho' => 9, 'clave' => 'alta'],
        'Última recogida' => ['ancho' => 12, 'clave' => 'recogida'],
        'Gestión' => 12,
      ],
    ];
    require __DIR__ . '/../../assets/modules/tabla.php';
    ?>
  </div>
</div>

<script src="contenedores.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
