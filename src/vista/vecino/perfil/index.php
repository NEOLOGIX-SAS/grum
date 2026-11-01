<?php
$perfil = 'vecino';
$titulo = 'Mi perfil';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-USR-04: los datos personales y, si es empleado, los de empleado; se cambian, junto con la contraseña, en modificar.php -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Mis datos</h2>
    <a href="modificar.php" class="btn btn-accent">Editar datos</a>
  </div>

  <?php require __DIR__ . '/../../templates/aviso-exito.php'; ?>

  <div class="card-form">
    <dl class="datos">
      <div><dt>Nombre</dt><dd><?= $nombreUsuario ?></dd></div>
      <div><dt>Email</dt><dd><?= htmlspecialchars($usuarioPanel['email']) ?></dd></div>
      <?php if ($usuarioPanel['esEmpleado']): ?>
        <div><dt>Cédula de identidad</dt><dd><?= $usuarioPanel['ci'] ?></dd></div>
        <div><dt>Vencimiento del carné de salud</dt><dd><?= $usuarioPanel['vencimientoCarne'] ?></dd></div>
      <?php endif; ?>
    </dl>
  </div>
</div>

<script src="index.js"></script>
<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
