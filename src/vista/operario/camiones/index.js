(function () {
  'use strict';

  const API_CAMIONES = '../../../controlador/operario/api/camiones.php';
  const inputMatricula = document.getElementById('inputMatricula');
  const camionAviso = document.getElementById('camionAviso');
  const fichaCamion = document.getElementById('fichaCamion');

  // los datos opcionales que no se cargaron quedan "Sin datos"
  const formatearMedida = (valor, unidad) => (valor === null ? null : `${Number(valor).toLocaleString('es-UY')} ${unidad}`);

  // RF-CAM-01: los datos necesarios, el estado y los opcionales, en el orden del alta
  function mostrarCamion(c) {
    document.getElementById('tituloCamion').textContent = `Camión ${c.matricula}`;
    llenarDatos('datosCamion', [
      ['Matrícula', c.matricula],
      ['Estado', `<span class="status-chip status-chip-${CHIP_ESTADO_CAMION[c.estado]}">${escaparHtml(c.estado)}</span>`],
      ['Tipo de carga', escaparHtml(c.tipoCarga)],
      ['Capacidad de carga', formatearMedida(c.capacidadCarga, 'kg')],
      ['Capacidad de tripulación', `${c.capacidadTripulacion} personas`],
      ['Capacidad de combustible', formatearMedida(c.capacidadCombustible, 'litros')],
      ['Marca', c.marca && escaparHtml(c.marca)],
      ['Modelo', c.modelo && escaparHtml(c.modelo)],
      ['Año', c.anio],
    ]);
    fichaCamion.hidden = false;
  }

  // RF-CAM-02: la matrícula que no corresponde a ningún camión se avisa debajo del buscador
  async function buscarCamion(evento) {
    evento.preventDefault();
    camionAviso.textContent = '';
    fichaCamion.hidden = true;
    const matricula = validarMatricula(inputMatricula);
    if (!matricula) return;
    try {
      mostrarCamion(await llamarApi(`${API_CAMIONES}?matricula=${encodeURIComponent(matricula)}`));
    } catch (error) {
      camionAviso.textContent = error.message;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formCamion').addEventListener('submit', buscarCamion);
    inputMatricula.addEventListener('input', () => inputMatricula.setCustomValidity(''));
  });
})();
