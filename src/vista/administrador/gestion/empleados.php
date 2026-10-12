<?php
$perfil = 'administrador';
$vista = 'empleados';
require __DIR__ . '/../../assets/modules/panel.php';
require_once __DIR__ . '/../../../controlador/administrador/instalaciones.php';

// RF-OPE-02: una opción por instalación para filtrar a los operarios
$opcionesInstalacion = ['' => 'Instalación...'] + array_column(buscarInstalaciones($bd, $usuarioPanel['id_usuario'], []), 'nombre', 'id');
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar empleados</h2>
    <a href="usuarios/modificar.php" class="btn btn-accent">Nuevo empleado</a>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaEmpleados',
      'buscador' => 'ID, nombre o CI',
      'columnas' => [
        'ID' => ['ancho' => 8, 'clave' => 'id'],
        'Nombre' => ['ancho' => 13, 'clave' => 'nombre'],
        'CI' => ['ancho' => 8, 'clave' => 'ci'],
        'Rol' => ['ancho' => 8, 'clave' => 'rol', 'opciones' => ['cuadrillero' => 'Cuadrillero', 'operario' => 'Operario']],
        'Trabajando' => [
          'ancho' => 9,
          'clave' => 'trabajando',
          'opciones' => ['' => 'Todos', '1' => 'Está trabajando', '0' => 'No está trabajando'],
          'selector' => ['rol', 'cuadrillero'],
        ],
        'Instalación' => ['ancho' => 15, 'clave' => 'instalacion', 'opciones' => $opcionesInstalacion, 'selector' => ['rol', 'operario']],
        'Carné vence' => ['ancho' => 18, 'clave' => 'carne'],
        'Estado' => ['ancho' => 10, 'clave' => 'estado'],
        'Gestión' => 11,
      ],
    ];
    require __DIR__ . '/../../assets/modules/tabla.php';
    ?>
  </div>
</div>

<script src="empleados.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
