<?php
$perfil = 'administrador';
$vista = 'administradores';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar administradores</h2>
    <?php if ($esRaiz): ?>
      <!-- RF-ADM-02: solo el administrador raíz da de alta administradores -->
      <button type="button" class="btn btn-accent" id="btnNuevoAdmin">Nuevo administrador</button>
    <?php endif; ?>
  </div>

  <div class="card-form tarjeta-consulta">
    <?php
    $tabla = [
      'id' => 'tablaAdmins',
      'buscador' => 'ID, nombre o email',
      'columnas' => [
        'ID' => ['ancho' => 8, 'clave' => 'id'],
        'Nombre' => ['ancho' => 22, 'clave' => 'nombre'],
        'Email' => ['ancho' => 22, 'clave' => 'email'],
        'CI' => ['ancho' => 10, 'clave' => 'ci'],
        'Administrador desde' => ['ancho' => 16, 'clave' => 'alta'],
        'Estado' => ['ancho' => 12, 'clave' => 'estado'],
        'Gestión' => 10,
      ],
    ];
    require __DIR__ . '/../../assets/modules/tabla.php';
    ?>
  </div>
</div>

<script src="administradores.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
