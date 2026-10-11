<?php
$perfil = 'administrador';
$vista = 'administradores';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <?php if ($esRaiz): ?>
    <!-- RF-ADM-02: solo el administrador raíz da de alta administradores -->
    <div class="bloque-titulo">
      <h2>Alta</h2>
    </div>

    <form class="card-form" id="formAltaAdmin">
      <div class="form-row form-row-filtro">
        <div class="field">
          <label for="altaUsuario">Usuario activo y sin rol de gestión</label>
          <select id="altaUsuario" required></select>
        </div>
        <button type="submit" class="btn btn-accent">Continuar</button>
      </div>
    </form>
  <?php endif; ?>

  <div class="bloque-titulo">
    <h2>Búsqueda</h2>
  </div>

  <form class="card-form" id="formFiltroAdmins">
    <div class="form-row form-row-filtro">
      <div class="field">
        <label for="filtroTexto">ID, nombre o email</label>
        <input type="text" id="filtroTexto" placeholder="Ej: 5, Lucía o lucia@correo.uy" />
      </div>
      <button type="submit" class="btn btn-accent">Buscar</button>
    </div>
  </form>

  <div class="bloque-titulo">
    <h2>Consulta</h2>
  </div>
  <?php
  $tabla = ['id' => 'tablaAdmins', 'columnas' => ['ID' => 6, 'Nombre' => 20, 'Email' => 22, 'CI' => 11, 'Administrador desde' => 15, 'Estado' => 11, 'Gestión' => ['ancho' => 15, 'orden' => false]]];
  require __DIR__ . '/../../assets/modules/tabla.php';
  ?>
</div>

<script src="administradores.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
