<?php
$perfil = 'administrador';
$vista = 'instalaciones';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<!-- instalaciones (RF-INS-01, RF-INS-02) -->
<div class="view is-active">
  <div class="view-head">
    <h2>Alta de instalación</h2>
    <p>Registrá un vertedero o centro de acopio. Arranca con 0 unidades de cada tipo de maquinaria.</p>
  </div>

  <form class="card-form" id="formInstalacion">
    <div class="form-row">
      <div class="field">
        <label for="insTipo">Tipo de instalación</label>
        <select id="insTipo" required>
          <option value="Vertedero">Vertedero</option>
          <option value="Centro de acopio">Centro de acopio</option>
        </select>
      </div>
      <div class="field">
        <label for="insNombre">Nombre</label>
        <input type="text" id="insNombre" maxlength="100" required />
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="insLatitud">Latitud</label>
        <input type="number" id="insLatitud" step="any" min="-90" max="90" placeholder="Ej: -34.8127" required />
      </div>
      <div class="field">
        <label for="insLongitud">Longitud</label>
        <input type="number" id="insLongitud" step="any" min="-180" max="180" placeholder="Ej: -56.2305" required />
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="insCapTotal">Capacidad total</label>
        <input type="number" id="insCapTotal" step="0.01" min="0.01" required />
      </div>
      <div class="field">
        <label for="insCapOcupada">Capacidad ocupada</label>
        <input type="number" id="insCapOcupada" step="0.01" min="0" value="0" required />
      </div>
      <div class="field">
        <label for="insTolerancia">Tolerancia de capacidad</label>
        <input type="number" id="insTolerancia" step="0.01" min="0" required />
      </div>
    </div>
    <div class="field">
      <label>Tipos de residuo que acepta</label>
      <label><input type="checkbox" name="insResiduo" value="Orgánico" /> Orgánico</label>
      <label><input type="checkbox" name="insResiduo" value="Reciclable" /> Reciclable</label>
      <label><input type="checkbox" name="insResiduo" value="Mezclado" /> Mezclado</label>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="insRazon">Razón social (opcional)</label>
        <input type="text" id="insRazon" maxlength="150" />
      </div>
      <div class="field">
        <label for="insRut">RUT (opcional)</label>
        <input type="text" id="insRut" inputmode="numeric" maxlength="15" placeholder="12 dígitos" />
      </div>
    </div>
    <button type="submit" class="btn btn--accent">Dar de alta instalación</button>
    <div class="form-success" id="insExito"></div>
  </form>

  <div class="view-head">
    <h2>Instalaciones</h2>
    <p>Filtrá por ID, nombre, tipo, estado o tipo de residuo. Dejá los filtros vacíos para ver todas.</p>
  </div>

  <form class="card-form" id="formFiltroInstalacion">
    <div class="form-row form-row--filtro">
      <div class="field">
        <label for="filtroInsId">ID</label>
        <input type="number" id="filtroInsId" min="1" />
      </div>
      <div class="field">
        <label for="filtroInsNombre">Nombre</label>
        <input type="text" id="filtroInsNombre" />
      </div>
      <div class="field">
        <label for="filtroInsTipo">Tipo</label>
        <select id="filtroInsTipo">
          <option value="">Todos</option>
          <option value="Vertedero">Vertedero</option>
          <option value="Centro de acopio">Centro de acopio</option>
        </select>
      </div>
      <div class="field">
        <label for="filtroInsEstado">Estado operativo</label>
        <select id="filtroInsEstado">
          <option value="">Todos</option>
          <option value="Activa">Activa</option>
          <option value="Cerrado por capacidad">Cerrado por capacidad</option>
          <option value="Fuera de servicio">Fuera de servicio</option>
        </select>
      </div>
      <div class="field">
        <label for="filtroInsResiduo">Tipo de residuo</label>
        <select id="filtroInsResiduo">
          <option value="">Todos</option>
          <option value="Orgánico">Orgánico</option>
          <option value="Reciclable">Reciclable</option>
          <option value="Mezclado">Mezclado</option>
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
          <th>Nombre</th>
          <th>Tipo</th>
          <th>Estado</th>
          <th>Ubicación</th>
          <th>Ocupación</th>
          <th>Tolerancia</th>
          <th>Residuos</th>
          <th>Maquinaria</th>
          <th>RUT</th>
        </tr>
      </thead>
      <tbody id="tablaInstalaciones"></tbody>
    </table>
  </div>
</div>

<script src="instalaciones.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
