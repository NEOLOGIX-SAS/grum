<?php
require_once __DIR__ . '/raiz.php';
// la página define $titulo y, si los necesita, $descripcion y $estilos (rutas desde src/vista/ o direcciones https:// completas)
?>

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $titulo ?> - GRUM</title>
  <meta name="description" content="<?= $descripcion ?? 'GRUM: Gestión de Residuos Urbanos de Montevideo.' ?>" />
  <link rel="icon" href="<?= $raiz ?>assets/images/favicons/favicon.ico" sizes="any" />
  <link rel="icon" type="image/png" href="<?= $raiz ?>assets/images/favicons/logo-256x256.png" />
  <link rel="apple-touch-icon" href="<?= $raiz ?>assets/images/favicons/apple-touch-icon.png" />
  <?php // los tokens van primero y en todas las páginas, así cualquier hoja de estilos puede usarlos ?>
  <link rel="stylesheet" href="<?= $raiz ?>assets/styles/root.css" />
  <?php foreach ($estilos ?? [] as $estilo): ?>
    <link rel="stylesheet" href="<?= str_starts_with($estilo, 'https://') ? $estilo : $raiz . $estilo ?>" />
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= $raiz ?>assets/styles/imagenes.css" />
</head>