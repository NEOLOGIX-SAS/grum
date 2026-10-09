<?php
$perfil = 'administrador';
$vista = 'contenedores';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<!-- contenedores (RF-CON-01) -->
<div class="view is-active">
  <div class="view-head">
    <h2>Alta de contenedor</h2>
    <p>Registrá un contenedor nuevo con su ubicación y estado.</p>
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
    <button type="submit" class="btn btn--accent">Dar de alta contenedor</button>
    <div class="form-success" id="contExito"></div>
  </form>

  <div class="view-head">
    <h2>Contenedores</h2>
    <p>Buscá por ID, tipo de residuo o estado operativo. Dejá los filtros vacíos para ver todos.</p>
  </div>

  <form class="card-form" id="formFiltroContenedor">
    <div class="form-row form-row--filtro">
      <div class="field">
        <label for="filtroContId">ID</label>
        <input type="number" id="filtroContId" min="1" />
      </div>
      <div class="field">
        <label for="filtroContTipo">Tipo de residuo</label>
        <select id="filtroContTipo">
          <option value="">Todos</option>
          <option value="Orgánico">Orgánico</option>
          <option value="Reciclable">Reciclable</option>
          <option value="Mezclado">Mezclado</option>
        </select>
      </div>
      <div class="field">
        <label for="filtroContEstado">Estado operativo</label>
        <select id="filtroContEstado">
          <option value="">Todos</option>
          <option value="Funcional">Funcional</option>
          <option value="Mantenimiento">Mantenimiento</option>
          <option value="Deshabilitado">Deshabilitado</option>
        </select>
      </div>
      <button type="submit" class="btn btn--accent">Buscar</button>
    </div>
  </form>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tipo</th>
          <th>Ubicación</th>
          <th>Estado</th>
          <th>Capacidad</th>
          <th>Uso</th>
          <th>Alta</th>
          <th>Última recogida</th>
        </tr>
      </thead>
      <tbody id="tablaContenedores"></tbody>
    </table>
  </div>
</div>

<script src="contenedores.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
