<?php
$perfil = 'administrador';
$vista = 'usuarios';
require __DIR__ . '/../../assets/modules/panel.php';
?>
<div class="view is-active">
  <div class="bloque-titulo">
    <h2>Buscar usuarios</h2>
  </div>

  <div class="card-form tarjeta-consulta">
    <form id="formFiltroUsuarios">
      <div class="form-row form-row-filtro">
        <div class="field buscador">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          <input type="search" id="filtroTexto" placeholder="ID, nombre o email" aria-label="Buscar por ID, nombre o email" />
        </div>
        <!-- el número de cada botón es cuántos usuarios de la búsqueda tienen ese rol -->
        <div class="segmentos" id="filtroRol" role="group" aria-label="Filtrar por rol">
          <button type="button" class="segmentos-opcion" data-rol="" aria-pressed="true">Todos <span class="segmentos-cuenta"></span></button>
          <button type="button" class="segmentos-opcion" data-rol="vecino" aria-pressed="false">Vecino <span class="segmentos-cuenta"></span></button>
          <button type="button" class="segmentos-opcion" data-rol="administrador" aria-pressed="false">Administrador <span class="segmentos-cuenta"></span></button>
          <button type="button" class="segmentos-opcion" data-rol="cuadrillero" aria-pressed="false">Cuadrillero <span class="segmentos-cuenta"></span></button>
          <button type="button" class="segmentos-opcion" data-rol="operario" aria-pressed="false">Operario <span class="segmentos-cuenta"></span></button>
        </div>
        <button type="submit" class="btn btn-accent">Buscar</button>
      </div>
    </form>
    <?php
    $tabla = ['id' => 'tablaUsuarios', 'columnas' => ['ID' => 8, 'Nombre' => 15, 'Email' => 17, 'Rol' => 13, 'Estado' => 10, 'Alta' => 9, 'Baja' => 9, 'Gestión' => ['ancho' => 19, 'orden' => false]]];
    require __DIR__ . '/../../assets/modules/tabla.php';
    ?>
  </div>
</div>

<script src="usuarios.js"></script>
<?php require __DIR__ . '/../../assets/modules/panel-pie.php'; ?>
