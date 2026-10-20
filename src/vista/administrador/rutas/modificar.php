<?php
$idRuta = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
// el alta de una ruta nueva es otra página
if (!$idRuta) {
  header('Location: nuevo.php');
  exit;
}

$perfil = 'administrador';
require_once __DIR__ . '/../../../controlador/modelos/Ruta.php';
$titulo = 'Modificar ruta #' . Ruta::codigo($idRuta);
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Contenedor.php';
?>
<!-- RF-RUT-02: modificación de rutas; RF-RUT-03: cuadrilla -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Modificar ruta</h2>
    <a href="ver.php?id=<?= $idRuta ?>" class="btn btn-ghost">Volver a la ruta</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="rutaAviso"></p>

  <div id="contenidoRuta">
    <!-- los límites de las paradas y de la cuadrilla son los mismos que valida el servidor; el destino, el camión, la cuadrilla y las paradas van fuera del formulario porque sus tablas tienen su propio buscador -->
    <form class="card-form form-usuario" id="formRuta" data-id="<?= $idRuta ?>"
      data-min-contenedores="<?= Ruta::MIN_CONTENEDORES ?>" data-max-contenedores="<?= Ruta::MAX_CONTENEDORES ?>"
      data-max-cuadrilleros="<?= Ruta::MAX_CUADRILLEROS ?>">
      <!-- RF-RUT-02: el tipo de ruta y el residuo se muestran pero no se cambian -->
      <div class="form-row">
        <div class="field">
          <label for="rutaTipo">Tipo de ruta</label>
          <select id="rutaTipo" disabled>
            <?php foreach (Ruta::TIPOS as $tipo): ?>
              <option value="<?= $tipo ?>"><?= $tipo ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="rutaResiduo">Tipo de residuo</label>
          <select id="rutaResiduo" disabled>
            <?php foreach (Contenedor::TIPOS as $residuo): ?>
              <option value="<?= $residuo ?>"><?= $residuo ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="fila-inicio">
        <div class="field campo-fecha">
          <label for="rutaInicio">Fecha y hora de inicio</label>
          <input type="datetime-local" id="rutaInicio" required />
        </div>
        <fieldset class="field campo-grupo">
          <legend>Frecuencia (opcional)</legend>
          <div class="filtro-tabla">
            <?php foreach (Ruta::DIAS as $dia): ?>
              <label><input type="checkbox" name="rutaDia" value="<?= $dia ?>" /><?= $dia ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
      </div>
    </form>

    <!-- destino y camión, cada uno con su tabla, que muestra solo lo que se puede elegir; lo elegido se muestra debajo porque una búsqueda puede sacarlo de la tabla -->
    <div class="tablas-seleccion">
      <div>
        <div class="bloque-titulo">
          <h2>Instalación de destino</h2>
          <span class="status-chip status-chip-recibido" title="Solo aparecen las instalaciones activas que reciben el residuo de la ruta." aria-label="Solo aparecen las instalaciones activas que reciben el residuo de la ruta.">i</span>
        </div>
        <p class="form-usuario-aviso" id="rutaNotaDestino"></p>
        <div class="card-form tabla-seleccion">
          <?php
          $tabla = [
            'id' => 'tablaDestinos',
            'buscador' => 'ID o nombre',
            'ordenInicial' => 'Nombre',
            'columnas' => [
              'Nombre' => ['ancho' => 45, 'clave' => 'nombre'],
              'Estado' => ['ancho' => 30, 'clave' => 'estado'],
              'Gestión' => 25,
            ],
          ];
          require __DIR__ . '/../../templates/tabla.php';
          ?>
          <p class="mapa-ruta-resumen" id="rutaDestinoElegido"></p>
        </div>
      </div>
      <div>
        <div class="bloque-titulo">
          <h2>Camión</h2>
          <span class="status-chip status-chip-recibido" title="Solo aparecen el camión de esta ruta y los disponibles que no tienen otra ruta programada o en curso." aria-label="Solo aparecen el camión de esta ruta y los disponibles que no tienen otra ruta programada o en curso.">i</span>
        </div>
        <div class="card-form tabla-seleccion">
          <?php
          $tabla = [
            'id' => 'tablaCamiones',
            'buscador' => 'Matrícula',
            'ordenInicial' => 'Matrícula',
            'columnas' => [
              'Matrícula' => ['ancho' => 40, 'clave' => 'matricula'],
              'Estado' => ['ancho' => 35, 'clave' => 'estado'],
              'Gestión' => 25,
            ],
          ];
          require __DIR__ . '/../../templates/tabla.php';
          ?>
          <p class="mapa-ruta-resumen" id="rutaCamionElegido"></p>
        </div>
      </div>
    </div>

    <div class="bloque-titulo">
      <h2>Cuadrilla</h2>
      <span class="status-chip status-chip-recibido" title="Elegí de <?= Ruta::MIN_CUADRILLEROS ?> a <?= Ruta::MAX_CUADRILLEROS ?> cuadrilleros y marcá al coordinador. Solo aparecen los de esta ruta y los que están activos, tienen el carné vigente y no tienen otra ruta programada o en curso." aria-label="Elegí de <?= Ruta::MIN_CUADRILLEROS ?> a <?= Ruta::MAX_CUADRILLEROS ?> cuadrilleros y marcá al coordinador. Solo aparecen los de esta ruta y los que están activos, tienen el carné vigente y no tienen otra ruta programada o en curso.">i</span>
    </div>
    <div class="card-form tabla-seleccion">
      <?php
      $tabla = [
        'id' => 'tablaCuadrilleros',
        'buscador' => 'ID, nombre o CI',
        'ordenInicial' => 'Nombre',
        'columnas' => [
          'ID' => ['ancho' => 10, 'clave' => 'id'],
          'Nombre' => ['ancho' => 38, 'clave' => 'nombre'],
          'CI' => ['ancho' => 17, 'clave' => 'ci'],
          'Coordinador' => 15,
          'Gestión' => 20,
        ],
      ];
      require __DIR__ . '/../../templates/tabla.php';
      ?>
      <p class="mapa-ruta-resumen" id="rutaCuadrillaElegida"></p>
    </div>

    <!-- paradas: a la izquierda la tabla en orden de visita con sus acciones y, a la derecha, el mapa para elegirlas -->
    <div class="tablas-seleccion">
      <div>
        <div class="bloque-titulo">
          <h2>Paradas</h2>
        </div>
        <div class="card-form tabla-seleccion">
          <div id="accionesParadas">
            <p class="mapa-ruta-ayuda">
              Hacé clic en un contenedor del mapa para agregarlo al final del recorrido o para quitarlo, o tocá "Elegir zona" y arrastrá un rectángulo para agregar los que quedan adentro. Solo aparecen los funcionales en la calle del residuo de la ruta; los de centro blanco ya están en otra ruta.
            </p>
            <div class="mapa-ruta-acciones">
              <button type="button" class="btn btn-ghost" id="btnElegirZona" aria-pressed="false">Elegir zona</button>
              <button type="button" class="btn btn-ghost" id="btnOrdenar">Ordenar por cercanía</button>
              <button type="button" class="btn btn-ghost" id="btnQuitarTodas">Quitar todas</button>
            </div>
          </div>
          <!-- recolección: los contenedores elegidos, en orden de visita -->
          <div id="panelParadas">
            <?php
            $tabla = [
              'id' => 'tablaParadas',
              'columnas' => [
                'Orden' => ['ancho' => 22, 'orden' => false],
                'Contenedor' => ['ancho' => 38, 'orden' => false],
                'Gestión' => ['ancho' => 40, 'orden' => false],
              ],
            ];
            require __DIR__ . '/../../templates/tabla.php';
            ?>
          </div>
          <!-- RF-INC-03, CU-07: resolución: la incidencia que resuelve la ruta, cambiable por otra del mismo residuo antes de la hora de inicio -->
          <div id="panelIncidencias" hidden>
            <?php
            $tabla = [
              'id' => 'tablaIncidencias',
              'buscador' => 'ID, motivo o contenedor',
              'columnas' => [
                'ID' => ['ancho' => 14, 'clave' => 'id'],
                'Motivo' => ['ancho' => 30, 'clave' => 'motivo'],
                'Residuo' => ['ancho' => 24, 'clave' => 'residuo'],
                'Gestión' => 32,
              ],
            ];
            require __DIR__ . '/../../templates/tabla.php';
            ?>
          </div>
          <p class="mapa-ruta-resumen" id="rutaResumen"></p>
        </div>
      </div>
      <div class="columna-mapa">
        <div class="bloque-titulo">
          <h2>Mapa</h2>
        </div>
        <div class="card-form">
          <div class="mapa" id="mapaParadas"></div>
        </div>
      </div>
    </div>

    <button type="submit" form="formRuta" class="btn btn-accent">Guardar cambios</button>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="formulario-ruta.js"></script>
<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
