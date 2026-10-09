<?php
// por perfil: texto del rol, script propio opcional e ítems del menú (clave = $vista, ruta desde src/vista/, ícono = interior de un svg 24x24)
return [
  'administrador' => [
    'rol' => 'Administrador',
    'script' => 'administrador/panel-admin.js',
    'items' => [
      'dashboard' => [
        'etiqueta' => 'Dashboard',
        'ruta' => 'administrador/dashboard.php',
        'icono' => '<rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" />'
          . '<rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" />',
      ],
      'usuarios' => [
        'etiqueta' => 'Usuarios',
        'ruta' => 'administrador/gestion/usuarios.php',
        'icono' => '<circle cx="9" cy="8" r="3.2" /><path d="M3 20c1.2-3.2 3.6-4.8 6-4.8s4.8 1.6 6 4.8" />'
          . '<circle cx="17.5" cy="8.5" r="2.3" /><path d="M15.8 15.4c1.9.3 3.5 1.7 4.4 4.2" />',
      ],
      'contenedores' => [
        'etiqueta' => 'Contenedores',
        'ruta' => 'administrador/gestion/contenedores.php',
        'icono' => '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
      ],
      'instalaciones' => [
        'etiqueta' => 'Instalaciones',
        'ruta' => 'administrador/gestion/instalaciones.php',
        'icono' => '<path d="M3 21h18" /><path d="M5 21V10l7-5 7 5v11" /><path d="M9 21v-6h6v6" />',
      ],
      'flota' => [
        'etiqueta' => 'Rutas y flota',
        'ruta' => 'administrador/gestion/flota.php',
        'icono' => '<rect x="2" y="8" width="12" height="8" rx="1.2" /><path d="M14 11h4l3 3v2h-7z" />'
          . '<circle cx="7" cy="18" r="1.6" /><circle cx="17.5" cy="18" r="1.6" />',
      ],
      'incidencias' => [
        'etiqueta' => 'Incidencias',
        'ruta' => 'administrador/gestion/incidencias.php',
        'icono' => '<path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" />',
      ],
      'mapa' => [
        'etiqueta' => 'Mapa',
        'ruta' => 'administrador/gestion/mapa.php',
        'icono' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" />',
      ],
    ],
  ],
];
