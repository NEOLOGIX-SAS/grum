<?php
$perfil = 'administrador';
$vista = 'contenedores';
require __DIR__ . '/../../assets/modules/panel.php';
require_once __DIR__ . '/../../../controlador/scripts/modelos/Contenedor.php';
?>
<!-- contenedores (RF-CON-01, RF-CON-03, RF-CON-04) -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Alta</h2>
  </div>

  <form class="card-form" id="formContenedor">
    <div class="form-row">
      <div class="field">
        <label for="contTipo">Tipo de residuo</label>
        <select id="contTipo" required>
          <option value="Orgánico">Orgánico</option>
          <option value="Reciclable">Reciclable</option>
          <option value="Mezclado">Mezclado</option>
        </select>
      </div>
      <div class="field">
        <label for="contEstado">Estado operativo</label>
        <select id="contEstado" required>
          <option value="Funcional">Funcional</option>
          <option value="Mantenimiento">Mantenimiento</option>
          <option value="Deshabilitado">Deshabilitado</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="contLatitud">Latitud</label>
        <input type="number" id="contLatitud" step="any" min="-90" max="90" placeholder="Ej: -34.9011" required />
      </div>
      <div class="field">
        <label for="contLongitud">Longitud</label>
        <input type="number" id="contLongitud" step="any" min="-180" max="180" placeholder="Ej: -56.1645" required />
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="contCapacidad">Capacidad total</label>
        <input type="number" id="contCapacidad" step="0.01" min="0.01" required />
      </div>
      <div class="field">
        <label for="contRepuesto">
          <input type="checkbox" id="contRepuesto" />
          Es contenedor de repuesto
        </label>
      </div>
    </div>
    <button type="submit" class="btn btn-accent">Dar de alta contenedor</button>
    <div class="form-success" id="contExito"></div>
  </form>

  <div class="bloque-titulo">
    <h2>Buscar contenedores</h2>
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
