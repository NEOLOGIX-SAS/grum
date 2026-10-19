<?php
$perfil = 'administrador';
$titulo = 'Nuevo administrador';
require __DIR__ . '/../../templates/panel.php';
?>
<!-- RF-ADM-02: alta de administradores -->
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Elegir nuevo administrador</h2>
    <a href="index.php" class="btn btn-ghost">Volver a administradores</a>
  </div>

  <?php if (!$esRaiz): ?>
    <p class="form-usuario-aviso">Solo el administrador raíz puede dar de alta administradores.</p>
  <?php else: ?>
    <?php
    $altaRol = ['titulo' => 'Datos del nuevo administrador', 'volver' => 'index.php', 'rol' => 'administrador'];
    require __DIR__ . '/../../templates/alta-rol.php';
    ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../templates/panel-pie.php'; ?>
