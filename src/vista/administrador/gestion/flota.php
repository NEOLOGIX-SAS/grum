<?php
$perfil = 'administrador';
$vista = 'camiones';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="view-head">
    <h2>Rutas y flota</h2>
    <p>Alta y baja de cuadrillas, camiones y rutas de recolección.</p>
  </div>

  <div class="subtabs" id="fleetSubtabs">
    <button type="button" class="subtab is-active" data-subview="cuadrillas">Cuadrillas</button>
    <button type="button" class="subtab" data-subview="camiones">Camiones</button>
    <button type="button" class="subtab" data-subview="rutas">Rutas</button>
  </div>

  <!-- cuadrillas -->
  <div class="subview is-active" data-subview="cuadrillas">
    <form class="card-form" id="crewForm">
      <div class="form-row">
        <div class="field">
          <label for="c-name">Nombre de la cuadrilla</label>
          <input type="text" id="c-name" name="name" placeholder="Ej: Cuadrilla Centro 1" required />
        </div>
        <div class="field">
          <label for="c-members">Cantidad de integrantes</label>
          <input type="number" id="c-members" name="members" min="1" value="3" required />
        </div>
      </div>
      <button type="submit" class="btn btn--accent">Dar de alta cuadrilla</button>
      <div class="form-success" id="crewSuccess">✓ Cuadrilla dada de alta.</div>
    </form>
    <div class="entity-list" id="crewList"></div>
  </div>

  <!-- camiones -->
  <div class="subview" data-subview="camiones">
    <form class="card-form" id="truckForm">
      <div class="form-row">
        <div class="field">
          <label for="t-plate">Matrícula</label>
          <input type="text" id="t-plate" placeholder="Ej: SBA1234" maxlength="8" required />
        </div>
        <div class="field">
          <label for="t-tipo">Tipo de carga</label>
          <select id="t-tipo" required>
            <option value="Lateral">Lateral</option>
            <option value="Trasera">Trasera</option>
            <option value="Frontal">Frontal</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field">
          <label for="t-capacity">Capacidad de carga</label>
          <input type="number" id="t-capacity" step="0.01" min="0.01" required />
        </div>
        <div class="field">
          <label for="t-tripulacion">Capacidad de tripulación</label>
          <input type="number" id="t-tripulacion" min="1" max="255" required />
        </div>
      </div>
      <div class="form-row">
        <div class="field">
          <label for="t-marca">Marca (opcional)</label>
          <input type="text" id="t-marca" maxlength="50" />
        </div>
        <div class="field">
          <label for="t-modelo">Modelo (opcional)</label>
          <input type="text" id="t-modelo" maxlength="50" />
        </div>
      </div>
      <div class="form-row">
        <div class="field">
          <label for="t-anio">Año (opcional)</label>
          <input type="number" id="t-anio" min="1" />
        </div>
        <div class="field">
          <label for="t-combustible">Capacidad de combustible (opcional)</label>
          <input type="number" id="t-combustible" step="0.01" min="0.01" />
        </div>
      </div>
      <button type="submit" class="btn btn--accent">Dar de alta camión</button>
      <div class="form-success" id="truckSuccess"></div>
    </form>
    <div class="entity-list" id="truckList"></div>
  </div>

  <!-- rutas -->
  <div class="subview" data-subview="rutas">
    <form class="card-form" id="routeForm">
      <div class="form-row">
        <div class="field">
          <label for="r-name">Nombre de la ruta</label>
          <input type="text" id="r-name" name="name" placeholder="Ej: Ruta Pocitos Norte" required />
        </div>
        <div class="field">
          <label for="r-barrio">Barrio</label>
          <select id="r-barrio" name="barrio">
            <option>Ciudad Vieja</option>
            <option>Centro</option>
            <option>Cordón</option>
            <option selected>Pocitos</option>
            <option>Punta Carretas</option>
            <option>Parque Rodó</option>
            <option>Tres Cruces</option>
            <option>Malvín</option>
            <option>Buceo</option>
            <option>Carrasco</option>
            <option>Unión</option>
            <option>Cerro</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field">
          <label for="r-crew">Cuadrilla asignada</label>
          <select id="r-crew" name="crew"></select>
        </div>
        <div class="field">
          <label for="r-truck">Camión asignado</label>
          <select id="r-truck" name="truck"></select>
        </div>
      </div>
      <div class="field">
        <label for="r-days">Días de recolección</label>
        <input type="text" id="r-days" name="days" placeholder="Ej: Lunes, Miércoles, Viernes" required />
      </div>
      <button type="submit" class="btn btn--accent">Crear ruta</button>
      <p style="font-size:0.82rem; color:var(--moss); margin-top:0.5rem;">
        Necesitás al menos una cuadrilla y un camión activos para crear una ruta.
      </p>
      <div class="form-success" id="routeSuccess">✓ Ruta creada correctamente.</div>
    </form>
    <div class="entity-list" id="routeList"></div>
  </div>
</div>

<script src="flota.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
