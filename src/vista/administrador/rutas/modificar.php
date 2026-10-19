<?php
// sin id es el alta de una ruta nueva; con id, la modificación de esa ruta
$idRuta = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$perfil = 'administrador';
$vista = 'rutas';
$estilos = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require __DIR__ . '/../../templates/panel.php';
require_once __DIR__ . '/../../../controlador/modelos/Ruta.php';
require_once __DIR__ . '/../../../controlador/modelos/Contenedor.php';
// RF-RUT-02: en la modificación, el tipo de ruta y el residuo se muestran pero no se cambian
$bloqueado = $idRuta ? 'disabled' : 'required';
?>
<!-- RF-RUT-01: alta de rutas; RF-RUT-02: modificación; RF-RUT-03: cuadrilla -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2><?= $idRuta ? 'Modificar ruta ' . Ruta::codigo($idRuta) : 'Nueva ruta' ?></h2>
    <a href="<?= $idRuta ? "ver.php?id=$idRuta" : 'index.php' ?>" class="btn btn-ghost"><?= $idRuta ? 'Volver a la ruta' : 'Volver a rutas' ?></a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>
  <p class="form-usuario-aviso" id="rutaAviso"></p>

  <!-- los límites de las paradas y de la cuadrilla son los mismos que valida el servidor -->
  <form class="card-form form-usuario" id="formRuta" data-id="<?= $idRuta ?? '' ?>"
    data-min-contenedores="<?= Ruta::MIN_CONTENEDORES ?>" data-max-contenedores="<?= Ruta::MAX_CONTENEDORES ?>"
    data-max-cuadrilleros="<?= Ruta::MAX_CUADRILLEROS ?>">
    <h3>Ruta</h3>
    <div class="form-row">
      <div class="field">
        <label for="rutaTipo">Tipo de ruta</label>
        <select id="rutaTipo" <?= $bloqueado ?>>
          <?php foreach (Ruta::TIPOS as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="rutaResiduo">Tipo de residuo</label>
        <select id="rutaResiduo" <?= $bloqueado ?>>
          <?php foreach (Contenedor::TIPOS as $residuo): ?>
            <option value="<?= $residuo ?>"><?= $residuo ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="rutaInicio">Fecha y hora de inicio</label>
        <input type="datetime-local" id="rutaInicio" required />
      </div>
    </div>
    <fieldset class="field campo-grupo">
      <legend>Frecuencia (opcional)</legend>
      <div class="mapa-capas">
        <?php foreach (Ruta::DIAS as $dia): ?>
          <label class="campo-casilla"><input type="checkbox" name="rutaDia" value="<?= $dia ?>" /> <?= $dia ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <h3>Destino y camión</h3>
    <div class="form-row">
      <div class="field">
        <label for="rutaDestino">Instalación de destino</label>
        <select id="rutaDestino" required></select>
      </div>
      <div class="field">
        <label for="rutaCamion">Camión</label>
        <select id="rutaCamion" required></select>
      </div>
    </div>
    <p class="form-usuario-aviso" id="rutaNotaDestino"></p>

    <h3>Cuadrilla</h3>
    <p class="mapa-ruta-ayuda">
      Elegí de <?= Ruta::MIN_CUADRILLEROS ?> a <?= Ruta::MAX_CUADRILLEROS ?> cuadrilleros y marcá al coordinador.
      Solo aparecen los que están activos, tienen el carné vigente y no tienen otra ruta programada o en curso.
    </p>
    <?php
    $tabla = [
      'id' => 'tablaCuadrilleros',
      'columnas' => [
        'Nombre' => 45,
        'CI' => 20,
        'Coordinador' => ['ancho' => 15, 'orden' => false],
        'Gestión' => ['ancho' => 20, 'orden' => false],
      ],
    ];
    require __DIR__ . '/../../templates/tabla.php';
    ?>

    <h3>Paradas</h3>
    <!-- RF-INC-03: la ruta de resolución tiene una sola parada, el contenedor de la incidencia -->
    <div class="form-row" id="campoIncidencia" hidden>
      <div class="field">
        <label for="rutaIncidencia">Incidencia</label>
        <select id="rutaIncidencia"></select>
      </div>
    </div>
    <div id="accionesParadas">
      <p class="mapa-ruta-ayuda">
        Hacé clic en un contenedor del mapa para agregarlo al final del recorrido o para quitarlo. Solo aparecen los funcionales en la calle del residuo de la ruta.
      </p>
      <div class="mapa-ruta-acciones">
        <button type="button" class="btn btn-ghost" id="btnOrdenar">Ordenar por cercanía</button>
        <button type="button" class="btn btn-ghost" id="btnAgregarTodos">Agregar todos los del residuo</button>
        <button type="button" class="btn btn-ghost" id="btnQuitarTodas">Quitar todas</button>
      </div>
    </div>
    <p class="mapa-ruta-resumen" id="rutaResumen"></p>
    <div class="paradas-ruta">
      <div class="mapa" id="mapaParadas"></div>
      <div class="paradas-ruta-lista">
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
    </div>

    <button type="submit" class="btn btn-accent"><?= $idRuta ? 'Guardar cambios' : 'Dar de alta ruta' ?></button>
  </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="modificar.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
