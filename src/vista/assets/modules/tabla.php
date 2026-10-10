<?php // la página define $tabla = ['id' => id del <tbody>, 'columnas' => títulos]; las filas las carga cargarTabla() de panel.js ?>
<div class="data-table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <?php foreach ($tabla['columnas'] as $columna): ?>
          <th><?= $columna ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody id="<?= $tabla['id'] ?>"></tbody>
  </table>
</div>
