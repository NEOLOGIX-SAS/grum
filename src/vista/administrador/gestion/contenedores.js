(function () {
  'use strict';

  const API_CONTENEDORES = `${URL_APIS}contenedores.php`;

  // RF-CON-04: el contenedor en funcionamiento que lleva más de 72 horas sin recoger lleva un aviso
  function generarCeldaRecogida(c) {
    const fecha = c.ultimaRecogida ? escaparHtml(c.ultimaRecogida) : 'Sin recoger';
    return c.sinRecoger ? `${fecha} <span class="status-chip status-chip-revision">+72 h</span>` : fecha;
  }

  function generarBotonesGestion(c) {
    return `<div class="acciones-tabla">
      <a href="contenedores/modificar.php?id=${c.id}" class="icon-btn is-edit" title="Modificar" aria-label="Modificar">${generarIconoAccion('modificar')}</a>
      ${generarBotonAccion('eliminar', c.id, 'Eliminar')}
    </div>`;
  }

  // una función por columna, en el orden de los títulos de contenedores.php
  const CELDAS = [
    (c) => `<a href="contenedores/contenedor.php?id=${c.id}" class="enlace-detalle"><strong>${c.id}</strong></a>`,
    (c) => escaparHtml(c.tipo),
    (c) => `<span class="status-chip status-chip-${CHIP_ESTADO_CONTENEDOR[c.estado]}">${escaparHtml(c.estado)}</span>`,
    (c) => (c.esRepuesto ? 'Repuesto' : 'Desplegado'),
    (c) => `${Number(c.capacidad).toLocaleString('es-UY')} litros`,
    (c) => `<div class="acciones-tabla acciones-izquierda"><button type="button" class="btn btn-ghost" data-ubicacion="${c.id}">Ver mapa</button></div>`,
    (c) => `${c.rutas} ${c.rutas == 1 ? 'ruta' : 'rutas'}`,
    (c) => escaparHtml(c.fechaAlta),
    generarCeldaRecogida,
    generarBotonesGestion,
  ];

  async function eliminarContenedor(c) {
    const confirmacion = { titulo: 'Eliminar contenedor', boton: 'Eliminar', peligro: true };
    const mensaje = `El contenedor ${c.id} pasa a estado Eliminado y deja de mostrarse en el sistema.`;
    if (!(await confirmar(confirmacion, mensaje))) return;
    try {
      await enviarJson(`${API_CONTENEDORES}?accion=eliminar`, 'POST', { idContenedor: c.id });
      recargarTabla('tablaContenedores');
    } catch (error) {
      alert('No se pudo eliminar el contenedor: ' + error.message);
    }
  }

  // el mapa se muestra con el pop-up ya abierto, para que Leaflet tome su tamaño, que es fijo
  function mostrarUbicacion(c) {
    document.getElementById('dlgUbicacionTitulo').textContent = `Contenedor ${c.id} (${c.tipo})`;
    document.getElementById('dlgUbicacionCoordenadas').textContent = `Coordenadas: ${c.latitud}, ${c.longitud}`;
    document.getElementById('dlgUbicacionMapa').href = `mapa.php?contenedor=${c.id}`;
    document.getElementById('dlgUbicacionGoogle').href = `${URL_GOOGLE_MAPS}${c.latitud},${c.longitud}`;
    document.getElementById('dlgUbicacion').showModal();

    mostrarUbicacionContenedor('mapaUbicacion', c);
  }

  document.addEventListener('DOMContentLoaded', () => {
    const tabla = iniciarBusqueda('tablaContenedores', `${API_CONTENEDORES}?accion=listar`, CELDAS, 'No se encontraron contenedores.');

    document.getElementById('tablaContenedores').addEventListener('click', (evento) => {
      const btnUbicacion = evento.target.closest('[data-ubicacion]');
      const btnEliminar = evento.target.closest('[data-accion="eliminar"]');
      const obtenerFila = (id) => tabla.filas.find((c) => String(c.id) === id);
      if (btnUbicacion) mostrarUbicacion(obtenerFila(btnUbicacion.dataset.ubicacion));
      if (btnEliminar) eliminarContenedor(obtenerFila(btnEliminar.dataset.id));
    });
  });
})();
