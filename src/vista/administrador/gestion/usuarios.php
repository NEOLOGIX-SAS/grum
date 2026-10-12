<?php
$perfil = 'administrador';
$vista = 'usuarios';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar usuarios</h2>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaUsuarios',
      'buscador' => 'ID, nombre o email',
      'columnas' => [
        'ID' => ['ancho' => 8, 'clave' => 'id'],
        'Nombre' => ['ancho' => 15, 'clave' => 'nombre'],
        'Email' => ['ancho' => 21, 'clave' => 'email'],
        'Rol' => [
          'ancho' => 13,
          'clave' => 'rol',
          'opciones' => ['administrador' => 'Administrador', 'cuadrillero' => 'Cuadrillero', 'operario' => 'Operario', 'vecino' => 'Vecino'],
        ],
        'Estado' => ['ancho' => 11, 'clave' => 'estado'],
        'Alta' => ['ancho' => 9, 'clave' => 'alta'],
        'Baja' => ['ancho' => 9, 'clave' => 'baja'],
        'Gestión' => 14,
      ],
    ];
    require __DIR__ . '/../../assets/modules/tabla.php';
    ?>
  </div>
</div>

<script src="usuarios.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
