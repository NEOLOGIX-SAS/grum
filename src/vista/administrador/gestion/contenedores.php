<?php
$perfil = 'administrador';
$vista = 'contenedores';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../assets/modules/panel.php';
require_once __DIR__ . '/../../../controlador/scripts/modelos/Contenedor.php';
?>
<!-- contenedores (RF-CON-01, RF-CON-03, RF-CON-04) -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar contenedores</h2>
    <a href="contenedores/modificar.php" class="btn btn-accent">Nuevo contenedor</a>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaContenedores',
      'buscador' => 'ID',
      'columnas' => [
        'ID' => ['ancho' => 8, 'clave' => 'id'],
        'Tipo' => ['ancho' => 9, 'clave' => 'tipo', 'opciones' => array_combine(Contenedor::TIPOS, Contenedor::TIPOS)],
        'Estado' => ['ancho' => 12, 'clave' => 'estado', 'opciones' => array_combine(Contenedor::ESTADOS, Contenedor::ESTADOS)],
        'Uso' => ['ancho' => 10, 'clave' => 'uso'],
        'Capacidad' => ['ancho' => 9, 'clave' => 'capacidad'],
        'Ubicación' => 10,
        'Rutas' => ['ancho' => 8, 'clave' => 'rutas'],
        'Alta' => ['ancho' => 9, 'clave' => 'alta'],
        'Última recogida' => ['ancho' => 14, 'clave' => 'recogida'],
        'Gestión' => 11,
      ],
    ];
    require __DIR__ . '/../../assets/modules/tabla.php';
    ?>
  </div>

  <!-- ubicación de un contenedor de la tabla: la abre "Ver en mapa", con el mapa fijo en el contenedor -->
  <dialog class="dialogo dialogo-mapa" id="dlgUbicacion" aria-labelledby="dlgUbicacionTitulo">
    <form method="dialog" class="dialogo-encabezado">
      <h3 id="dlgUbicacionTitulo"></h3>
      <button type="submit" class="aviso-cerrar" aria-label="Cerrar" title="Cerrar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M6 6l12 12M18 6 6 18" />
        </svg>
      </button>
    </form>
    <div class="mapa" id="mapaUbicacion"></div>
    <p class="dialogo-coordenadas" id="dlgUbicacionCoordenadas"></p>
    <div class="dialogo-acciones">
      <a class="btn btn-ghost" id="dlgUbicacionMapa">Abrir en el mapa</a>
      <a class="btn btn-ghost" id="dlgUbicacionGoogle" target="_blank" rel="noopener">Ver en Google Maps</a>
    </div>
  </dialog>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="contenedores.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
