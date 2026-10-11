<?php
// por perfil: texto del rol, script propio opcional y opciones del menú (clave = $vista, ruta desde src/vista/, ícono = interior de un svg 24x24)
return [
  'administrador' => [
    'rol' => 'Administrador',
    'script' => 'administrador/panel-admin.js',
    'opciones' => [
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
      'empleados' => [
        'etiqueta' => 'Empleados',
        'ruta' => 'administrador/gestion/empleados.php',
        'icono' => '<rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="11" r="2.5" />'
          . '<path d="M5.5 17c.8-1.8 2-2.6 3.5-2.6s2.7.8 3.5 2.6" /><path d="M15 10h3M15 14h3" />',
      ],
      'administradores' => [
        'etiqueta' => 'Administradores',
        'ruta' => 'administrador/gestion/administradores.php',
        'icono' => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z" /><path d="m9 12 2 2 4-4" />',
      ],
      'contenedores' => [
        'etiqueta' => 'Contenedores',
        'ruta' => 'administrador/gestion/contenedores.php',
        'icono' => '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
      ],
      // los camiones todavía se gestionan en flota.php, hasta que tengan su propia página
      'camiones' => [
        'etiqueta' => 'Camiones',
        'ruta' => 'administrador/gestion/flota.php',
        'icono' => '<rect x="2" y="8" width="12" height="8" rx="1.2" /><path d="M14 11h4l3 3v2h-7z" />'
          . '<circle cx="7" cy="18" r="1.6" /><circle cx="17.5" cy="18" r="1.6" />',
      ],
      'instalaciones' => [
        'etiqueta' => 'Instalaciones',
        'ruta' => 'administrador/gestion/instalaciones.php',
        'icono' => '<path d="M3 21h18" /><path d="M5 21V10l7-5 7 5v11" /><path d="M9 21v-6h6v6" />',
      ],
      'rutas' => [
        'etiqueta' => 'Rutas',
        'ruta' => 'administrador/gestion/rutas.php',
        'icono' => '<circle cx="6" cy="19" r="2" /><circle cx="18" cy="5" r="2" />'
          . '<path d="M8 19h8.5a3.5 3.5 0 0 0 0-7h-9a3.5 3.5 0 0 1 0-7H16" />',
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
      'reportes' => [
        'etiqueta' => 'Reportes',
        'ruta' => 'administrador/gestion/reportes.php',
        'icono' => '<path d="M3 21h18" /><path d="M7 17v-6M12 17V7M17 17v-3" />',
      ],
    ],
  ],
];
