<?php
// la página define $tabla = ['id' => id del <tbody>, 'buscador' => texto de ayuda si la tabla se busca, filtra y ordena en la base, 'columnas' => [título => ancho en % u opciones]]; arranca ordenada por la columna 'ordenInicial' (por defecto, ID), de menor a mayor o con 'sentidoInicial' => 'descending'
// opciones de una columna: 'ancho' en %, 'clave' con la que la api la ordena y filtra (con buscador, solo se ordenan las que la tienen), 'opciones' => [valor => texto] para sus checkbox, 'orden' => false si no se ordena
// con 'selector' => [clave, valor], las opciones van en un desplegable que aparece mientras está marcado ese checkbox de la barra; la opción '' es la que no filtra
// con 'selector' => true, la columna tiene una sola píldora con su título, que no filtra por sí misma: al marcarla aparece el desplegable con sus opciones
// con 'anchoPc' => ancho en rem que la tabla tiene en una notebook, en celular mide eso y se desliza de costado; sin él, mide lo de una tabla a todo el ancho (panel-control.css)
$columnasTabla = array_map(fn($columna) => (is_array($columna) ? $columna : ['ancho' => $columna]) + ['clave' => '', 'opciones' => [], 'selector' => null, 'orden' => !isset($tabla['buscador']) || isset($columna['clave'])], $tabla['columnas']);
?>
<?php if (isset($tabla['buscador'])): ?>
  <!-- Enter en el buscador también envía el formulario, igual que el botón -->
  <form class="form-row form-row-filtro barra-tabla" role="search" data-tabla="<?= $tabla['id'] ?>">
    <div class="field buscador">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-3.5-3.5" />
      </svg>
      <input type="search" placeholder="<?= $tabla['buscador'] ?>" aria-label="Buscar por <?= $tabla['buscador'] ?>" />
    </div>
    <?php foreach ($columnasTabla as $titulo => $columna): ?>
      <?php if ($columna['selector'] === true): ?>
        <!-- el valor vacío de la píldora no filtra: la api descarta los valores vacíos -->
        <fieldset class="filtro-tabla" data-clave="<?= $columna['clave'] ?>" aria-label="<?= $titulo ?>">
          <label><input type="checkbox" value="" /><?= $titulo ?></label>
        </fieldset>
      <?php endif; ?>
      <?php if ($columna['selector']): ?>
        <?php [$clavePildora, $valorPildora] = $columna['selector'] === true ? [$columna['clave'], ''] : $columna['selector']; ?>
        <select class="filtro-selector" data-clave="<?= $columna['clave'] ?>" data-depende="<?= $clavePildora ?>" data-valor="<?= $valorPildora ?>" aria-label="<?= $titulo ?>" hidden>
          <?php foreach ($columna['opciones'] as $valor => $texto): ?>
            <option value="<?= htmlspecialchars($valor) ?>"><?= htmlspecialchars($texto) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($columna['opciones']): ?>
        <fieldset class="filtro-tabla" data-clave="<?= $columna['clave'] ?>" aria-label="<?= $titulo ?>">
          <?php foreach ($columna['opciones'] as $valor => $texto): ?>
            <label><input type="checkbox" value="<?= htmlspecialchars($valor) ?>" /><?= htmlspecialchars($texto) ?></label>
          <?php endforeach; ?>
        </fieldset>
      <?php endif; ?>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-accent">Buscar</button>
  </form>
<?php endif; ?>
<div class="data-table-wrap">
  <table class="data-table tabla-fija"<?= isset($tabla['anchoPc']) ? " style=\"--ancho-pc: {$tabla['anchoPc']}rem\"" : '' ?>>
    <colgroup>
      <?php foreach ($columnasTabla as $columna): ?>
        <col style="width: <?= $columna['ancho'] ?>%" />
      <?php endforeach; ?>
    </colgroup>
    <thead>
      <tr>
        <?php foreach ($columnasTabla as $titulo => $columna): ?>
          <?php if ($columna['orden']): ?>
            <th aria-sort="<?= $titulo === ($tabla['ordenInicial'] ?? 'ID') ? ($tabla['sentidoInicial'] ?? 'ascending') : 'none' ?>" data-clave="<?= $columna['clave'] ?>"><button type="button" class="tabla-orden"><?= $titulo ?></button></th>
          <?php else: ?>
            <th><?= $titulo ?></th>
          <?php endif; ?>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody id="<?= $tabla['id'] ?>"></tbody>
    <?php if (isset($tabla['buscador'])): ?>
      <!-- aparece cuando en la base quedan más filas que las que llegaron -->
      <tfoot class="tabla-mas" hidden>
        <tr>
          <td colspan="<?= count($columnasTabla) ?>"><button type="button" class="btn btn-ghost">Cargar más...</button></td>
        </tr>
      </tfoot>
    <?php endif; ?>
  </table>
</div>
