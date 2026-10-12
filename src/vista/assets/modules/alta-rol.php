<?php
// la página define $altaRol = ['titulo' => título del formulario, 'volver' => página a la que se vuelve al asignar, 'rol' => rol fijo ('' para elegir cuadrillero u operario), 'instalaciones' => [id => nombre] para el operario]
$altaRol += ['rol' => '', 'instalaciones' => []];
?>
<!-- aparece al elegir un usuario de la tabla; todo rol de gestión es de un empleado, así que lleva CI y carné -->
<form class="card-form form-usuario form-desplegable" id="formAltaRol" data-rol="<?= $altaRol['rol'] ?>" data-volver="<?= $altaRol['volver'] ?>" hidden>
  <h3><?= $altaRol['titulo'] ?></h3>
  <p class="form-usuario-aviso" id="altaRolUsuario"></p>
  <?php if ($altaRol['rol'] === ''): ?>
    <div class="form-row">
      <div class="field">
        <label for="altaRolGestion">Rol</label>
        <select id="altaRolGestion" required>
          <option value="">Elegí un rol</option>
          <option value="cuadrillero">Cuadrillero</option>
          <option value="operario">Operario</option>
        </select>
      </div>
      <!-- RF-OPE-01: solo el operario pertenece a una instalación -->
      <div class="field" id="campoAltaInstalacion" hidden>
        <label for="altaRolInstalacion">Instalación</label>
        <select id="altaRolInstalacion">
          <option value="">Elegí una instalación</option>
          <?php foreach ($altaRol['instalaciones'] as $id => $nombre): ?>
            <option value="<?= $id ?>"><?= htmlspecialchars($nombre) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  <?php endif; ?>
  <div class="form-row">
    <div class="field">
      <label for="altaRolCi">CI</label>
      <input type="text" id="altaRolCi" inputmode="numeric" maxlength="11" placeholder="Ej: 4.567.890-5" required />
    </div>
    <div class="field">
      <label for="altaRolCarne">Vencimiento del carné de salud</label>
      <!-- no se acepta un carné vencido: si el guardado ya venció, hay que actualizarlo antes de asignar -->
      <input type="date" id="altaRolCarne" min="<?= Usuario::hoy($bd) ?>" required />
    </div>
  </div>
  <div class="dialogo-acciones">
    <button type="button" class="btn btn-ghost" id="btnCancelarAlta">Cancelar</button>
    <button type="submit" class="btn btn-accent">Asignar rol</button>
  </div>
</form>

<!-- candidatos: usuarios activos y sin rol de gestión (RF-USR-05) -->
<div class="card-form tarjeta-consulta">
  <?php
  $tabla = [
    'id' => 'tablaCandidatos',
    'buscador' => 'ID, nombre o email',
    'columnas' => [
      'ID' => ['ancho' => 10, 'clave' => 'id'],
      'Nombre' => ['ancho' => 34, 'clave' => 'nombre'],
      'Email' => ['ancho' => 39, 'clave' => 'email'],
      'Gestión' => 17,
    ],
  ];
  require __DIR__ . '/tabla.php';
  ?>
</div>

<script src="<?= $raiz ?>assets/scripts/alta-rol.js"></script>
