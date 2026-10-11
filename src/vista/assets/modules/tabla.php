<?php // la página define $tabla = ['id' => id del <tbody>, 'columnas' => [título => ancho en %]]; las filas las ponen cargarTabla() o llenarTabla() de panel.js ?>
<div class="data-table-wrap">
  <table class="data-table tabla-fija">
    <colgroup>
      <?php foreach ($tabla['columnas'] as $ancho): ?>
        <col style="width: <?= $ancho ?>%" />
      <?php endforeach; ?>
    </colgroup>
    <thead>
      <tr>
        <?php foreach (array_keys($tabla['columnas']) as $columna): ?>
          <th><?= $columna ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody id="<?= $tabla['id'] ?>"></tbody>
  </table>
</div>
