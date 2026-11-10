(function () {
  'use strict';

  const API_CAMIONES = '../../../controlador/operario/api/camiones.php?accion=listar';

  // los datos opcionales que no se cargaron quedan con una raya
  const formatearMedida = (valor, unidad) => (valor === null ? '-' : `${Number(valor).toLocaleString('es-UY')} ${unidad}`);

  // una función por columna, en el orden de los títulos de camiones/index.php; la matrícula no enlaza, porque el operario no tiene la ficha del camión
  const CELDAS = [
    (c) => c.matricula,
    (c) => escaparHtml(c.tipoCarga),
    (c) => `<span class="status-chip status-chip-${CHIP_ESTADO_CAMION[c.estado]}">${escaparHtml(c.estado)}</span>`,
    (c) => formatearMedida(c.capacidadCarga, 'kg'),
    (c) => `${c.capacidadTripulacion} personas`,
    (c) => formatearMedida(c.capacidadCombustible, 'litros'),
    generarCeldaVehiculo,
  ];

  document.addEventListener('DOMContentLoaded', () => {
    iniciarBusqueda('tablaCamiones', API_CAMIONES, CELDAS, 'No se encontraron camiones.');
  });
})();
