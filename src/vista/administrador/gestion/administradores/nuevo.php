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
    <?php
    $altaRol = ['titulo' => 'Datos del nuevo administrador', 'volver' => '../administradores.php', 'rol' => 'administrador'];
    require __DIR__ . '/../../../assets/modules/alta-rol.php';
    ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../assets/modules/panel-pie.php'; ?>
