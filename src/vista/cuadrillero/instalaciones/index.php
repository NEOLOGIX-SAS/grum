<?php
$perfil = 'cuadrillero';
$titulo = 'Instalaciones';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-INS-02: el cuadrillero consulta la ubicación, los tipos de residuo, las capacidades y la tolerancia de las instalaciones -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Instalaciones</h2>
  </div>
  <div class="card-form">
    <?php
    $tabla = [
      'id' => 'tablaInstalaciones',
      'columnas' => [
        'ID' => 6,
        'Nombre' => 21,
        'Tipo' => 13,
        'Residuos' => 16,
        'Capacidad total' => 13,
        'Ocupada' => 11,
        'Tolerancia' => 10,
        'Ubicación' => ['ancho' => 10, 'orden' => false],
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>
  </div>

  <!-- ubicación de una instalación de la tabla: la abre "Ver mapa", con el mapa fijo en la instalación -->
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
    <div class="dialogo-acciones">
      <a class="btn btn-ghost" id="dlgUbicacionGoogle" target="_blank" rel="noopener">Ver en Google Maps</a>
    </div>
  </dialog>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
