<?php
$perfil = 'administrador';
$vista = 'administradores';
require __DIR__ . '/../../../assets/modules/panel.php';
?>
<!-- RF-ADM-02: alta de administradores -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Nuevo administrador</h2>
    <a href="../administradores.php" class="btn btn-ghost">Volver a administradores</a>
  </div>

  <?php if (!$esRaiz): ?>
    <p class="form-usuario-aviso">Solo el administrador raíz puede dar de alta administradores.</p>
  <?php else: ?>
    <!-- aparece al elegir un usuario de la tabla; todo administrador es también empleado, así que lleva CI y carné -->
    <form class="card-form form-usuario form-desplegable" id="formNuevoAdmin" hidden>
      <h3>Datos del nuevo administrador</h3>
      <p class="form-usuario-aviso" id="nuevoAdminUsuario"></p>
      <div class="form-row">
        <div class="field">
          <label for="nuevoAdminCi">CI</label>
          <input type="text" id="nuevoAdminCi" inputmode="numeric" maxlength="11" placeholder="Ej: 4.567.890-5" required />
        </div>
        <div class="field">
          <label for="nuevoAdminCarne">Vencimiento del carné de salud</label>
          <!-- no se acepta un carné vencido: si el guardado ya venció, hay que actualizarlo antes de asignar -->
          <input type="date" id="nuevoAdminCarne" min="<?= Usuario::hoy($bd) ?>" required />
        </div>
      </div>
      <div class="dialogo-acciones">
        <button type="button" class="btn btn-ghost" id="btnCancelarAdmin">Cancelar</button>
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
      require __DIR__ . '/../../../assets/modules/tabla.php';
      ?>
    </div>

    <script src="nuevo.js"></script>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../assets/modules/panel-pie.php'; ?>
