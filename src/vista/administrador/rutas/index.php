<?php
$perfil = 'administrador';
$vista = 'rutas';
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Ruta.php';
require_once __DIR__ . '/../../../controlador/modelos/Contenedor.php';
?>
<!-- rutas (RF-RUT-02, RF-RUT-03, RF-INS-03) -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar rutas</h2>
    <a href="modificar.php" class="btn btn-accent">Nueva ruta</a>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaRutas',
      'buscador' => 'ID, matrícula o destino',
      'columnas' => [
        'ID' => ['ancho' => 9, 'clave' => 'id'],
        'Tipo' => ['ancho' => 13, 'clave' => 'tipo', 'opciones' => array_combine(Ruta::TIPOS, Ruta::TIPOS), 'selector' => true],
        'Residuo' => ['ancho' => 8, 'clave' => 'residuo', 'opciones' => array_combine(Contenedor::TIPOS, Contenedor::TIPOS), 'selector' => true],
        'Estado' => ['ancho' => 12, 'clave' => 'estado', 'opciones' => array_combine(Ruta::ESTADOS, Ruta::ESTADOS)],
        'Camión' => ['ancho' => 8, 'clave' => 'camion'],
        'Destino' => ['ancho' => 12, 'clave' => 'destino'],
        'Inicio' => ['ancho' => 12, 'clave' => 'inicio'],
        'Paradas' => ['ancho' => 11, 'clave' => 'paradas'],
        'Gestión' => 8,
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
