<?php
// la página define $tabla = ['id' => id del <tbody>, 'columnas' => [título => ancho en %, o ['ancho' => %, 'orden' => false] si no se ordena]]; arranca ordenada por ID
$columnasTabla = array_map(fn($columna) => is_array($columna) ? $columna + ['orden' => true] : ['ancho' => $columna, 'orden' => true], $tabla['columnas']);
?>
<div class="data-table-wrap">
  <table class="data-table tabla-fija">
    <colgroup>
      <?php foreach ($columnasTabla as $columna): ?>
        <col style="width: <?= $columna['ancho'] ?>%" />
      <?php endforeach; ?>
    </colgroup>
    <thead>
      <tr>
        <?php foreach ($columnasTabla as $titulo => $columna): ?>
          <?php if ($columna['orden']): ?>
            <th aria-sort="<?= $titulo === 'ID' ? 'ascending' : 'none' ?>"><button type="button" class="tabla-orden"><?= $titulo ?></button></th>
          <?php else: ?>
            <th><?= $titulo ?></th>
          <?php endif; ?>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody id="<?= $tabla['id'] ?>"></tbody>
  </table>
</div>
