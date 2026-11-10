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
require_once __DIR__ . '/../../../controlador/core/ubicacion.php';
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
          <label for="rutaTipo">Tipo de ruta
            <span class="status-chip status-chip-recibido" id="ayudaRecoleccion" title="Recorre de <?= Ruta::MIN_CONTENEDORES ?> a <?= Ruta::MAX_CONTENEDORES ?> contenedores del residuo elegido, en el orden que definas, y termina en la instalación de destino. Puede repetirse los días de la semana que marques en la frecuencia." aria-label="Recorre de <?= Ruta::MIN_CONTENEDORES ?> a <?= Ruta::MAX_CONTENEDORES ?> contenedores del residuo elegido, en el orden que definas, y termina en la instalación de destino. Puede repetirse los días de la semana que marques en la frecuencia.">i</span>
            <span class="status-chip status-chip-recibido" id="ayudaResolucion" title="Va al contenedor de una incidencia abierta para resolverla y termina en la instalación de destino." aria-label="Va al contenedor de una incidencia abierta para resolverla y termina en la instalación de destino." hidden>i</span>
          </label>
          <select id="rutaTipo" disabled>
            <?php foreach (Ruta::TIPOS as $tipo): ?>
              <option value="<?= $tipo ?>"><?= $tipo ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field parte-alternable">
          <label for="rutaResiduo">Tipo de residuo</label>
          <select id="rutaResiduo" disabled>
            <?php foreach (Contenedor::TIPOS as $residuo): ?>
              <option value="<?= $residuo ?>"><?= $residuo ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <!-- RF-RUT-01: la recolección con días marcados sale el próximo de ellos a su hora, como un despertador; sin días, y en la resolución, en la fecha elegida -->
      <div class="fila-inicio">
        <fieldset class="field campo-grupo parte-alternable" id="campoFrecuencia">
          <legend>Frecuencia (opcional)
            <span class="status-chip status-chip-recibido" title="La ruta se repite los días marcados y sale el próximo de ellos a la hora de inicio. Sin días, sale una sola vez en la fecha que elijas." aria-label="La ruta se repite los días marcados y sale el próximo de ellos a la hora de inicio. Sin días, sale una sola vez en la fecha que elijas.">i</span>
          </legend>
          <div class="filtro-tabla">
            <?php foreach (Ruta::DIAS as $dia): ?>
              <label><input type="checkbox" name="rutaDia" value="<?= $dia ?>" /><?= $dia ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <div class="field campo-fecha parte-alternable" id="campoFecha">
          <label for="rutaFecha">Fecha de inicio</label>
          <input type="date" id="rutaFecha" required />
        </div>
        <div class="field campo-fecha parte-alternable">
          <label for="rutaHora">Hora de inicio</label>
          <input type="time" id="rutaHora" required />
        </div>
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
            'anchoPc' => 32,
            'buscador' => 'ID o nombre',
            'ordenInicial' => 'Nombre',
            'columnas' => [
              'Nombre' => ['ancho' => 40, 'clave' => 'nombre'],
              'Residuos tolerados' => ['ancho' => 35, 'clave' => 'residuo'],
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
          <span class="status-chip status-chip-recibido" title="Solo aparecen los camiones sin otra ruta en ese horario: la recolección ocupa el camión el día entero y la resolución, <?= Ruta::HORAS_RESOLUCION_CAMION ?> horas desde su inicio. Su estado se controla al iniciar la ruta. Si cambiás los días, la fecha o la hora, se vuelve a elegir." aria-label="Solo aparecen los camiones sin otra ruta en ese horario: la recolección ocupa el camión el día entero y la resolución, <?= Ruta::HORAS_RESOLUCION_CAMION ?> horas desde su inicio. Su estado se controla al iniciar la ruta. Si cambiás los días, la fecha o la hora, se vuelve a elegir.">i</span>
        </div>
        <div class="card-form tabla-seleccion">
          <?php
          $tabla = [
            'id' => 'tablaCamiones',
            'anchoPc' => 32,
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
      <span class="status-chip status-chip-recibido" title="Elegí de <?= Ruta::MIN_CUADRILLEROS ?> a <?= Ruta::MAX_CUADRILLEROS ?> cuadrilleros y marcá al coordinador. Solo aparecen los que no tienen otra ruta en ese horario (la recolección ocupa a la cuadrilla el día entero y la resolución, <?= Ruta::HORAS_RESOLUCION_CUADRILLA ?> horas desde su inicio) y, salvo los de esta ruta, están activos y tienen el carné vigente. Si cambiás los días, la fecha o la hora, se vuelve a elegir." aria-label="Elegí de <?= Ruta::MIN_CUADRILLEROS ?> a <?= Ruta::MAX_CUADRILLEROS ?> cuadrilleros y marcá al coordinador. Solo aparecen los que no tienen otra ruta en ese horario (la recolección ocupa a la cuadrilla el día entero y la resolución, <?= Ruta::HORAS_RESOLUCION_CUADRILLA ?> horas desde su inicio) y, salvo los de esta ruta, están activos y tienen el carné vigente. Si cambiás los días, la fecha o la hora, se vuelve a elegir.">i</span>
    </div>
    <div class="card-form tabla-seleccion">
      <?php
      $tabla = [
        'id' => 'tablaCuadrilleros',
        // en celular mide menos que en PC, así la columna del coordinador queda cerca sin recortar el CI ni el botón
        'anchoPc' => 42,
        'buscador' => 'ID, nombre o CI',
        'ordenInicial' => 'Nombre',
        'columnas' => [
          'ID' => ['ancho' => 10, 'clave' => 'id'],
          'Nombre' => ['ancho' => 26, 'clave' => 'nombre'],
          'CI' => ['ancho' => 17, 'clave' => 'ci'],
          'Coordinador' => 19,
          'Gestión' => 28,
        ],
      ];
      require __DIR__ . '/../../templates/tabla.php';
      ?>
      <p class="mapa-ruta-resumen" id="rutaCuadrillaElegida"></p>
    </div>

    <!-- paradas: a la izquierda la tabla en orden de visita y, a la derecha, el mapa para elegirlas con sus acciones -->
    <div class="tablas-seleccion paradas-ruta">
      <div>
        <div class="bloque-titulo">
          <h2>Paradas</h2>
          <span class="status-chip status-chip-recibido" id="ayudaParadas" title="Hacé clic en un contenedor del mapa para agregarlo al final del recorrido o para quitarlo, o tocá &quot;Elegir zona&quot; y dibujá un rectángulo en el mapa para agregar los que quedan adentro. Solo aparecen los funcionales en la calle del residuo de la ruta; los de centro blanco ya están en otra ruta." aria-label="Hacé clic en un contenedor del mapa para agregarlo al final del recorrido o para quitarlo, o tocá &quot;Elegir zona&quot; y dibujá un rectángulo en el mapa para agregar los que quedan adentro. Solo aparecen los funcionales en la calle del residuo de la ruta; los de centro blanco ya están en otra ruta.">i</span>
        </div>
        <div class="card-form tabla-seleccion">
          <!-- recolección: los contenedores elegidos, en orden de visita -->
          <div class="parte-alternable" id="panelParadas">
            <?php
            $tabla = [
              'id' => 'tablaParadas',
              'anchoPc' => 19,
              'columnas' => [
                'Orden' => ['ancho' => 22, 'orden' => false],
                'Contenedor' => ['ancho' => 33, 'orden' => false],
                'Gestión' => ['ancho' => 45, 'orden' => false],
              ],
            ];
            require __DIR__ . '/../../templates/tabla.php';
            ?>
          </div>
          <!-- RF-INC-03, CU-07: resolución: la incidencia que resuelve la ruta, cambiable por otra del mismo residuo antes de la hora de inicio -->
          <div class="parte-alternable" id="panelIncidencias" hidden>
            <?php
            $tabla = [
              'id' => 'tablaIncidencias',
              'anchoPc' => 38.5,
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
          <div class="mapa" id="mapaParadas" data-limites="<?= htmlspecialchars(json_encode(LIMITES_MONTEVIDEO)) ?>"></div>
          <div class="parte-alternable" id="accionesParadas">
            <div class="mapa-ruta-acciones">
              <button type="button" class="btn btn-ghost" id="btnElegirZona" aria-pressed="false">Elegir zona</button>
              <button type="button" class="btn btn-ghost" id="btnOrdenar">Ordenar por cercanía</button>
              <button type="button" class="btn btn-ghost" id="btnQuitarTodas">Quitar contenedores</button>
            </div>
          </div>
          <!-- resolución: la instalación de destino se elige sola, también cuando otra incidencia cambia el residuo -->
          <div class="parte-alternable" id="accionesIncidencias" hidden>
            <div class="mapa-ruta-acciones">
              <button type="button" class="btn btn-ghost btn-recortado" id="btnDestinoAutomatico" aria-pressed="false"><span>Elegir instalación automática</span></button>
            </div>
          </div>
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
